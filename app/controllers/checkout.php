<?php
declare(strict_types=1);

function checkout_show(): void
{
    Inventory::expireReservations(Database::pdo());
    $items = Cart::items();
    if (!$items) {
        flash('error', 'السلة فاضية. اختار حاجة الأول.');
        redirect('/shop');
    }
    $subtotal = 0.0;
    foreach ($items as $it) {
        $subtotal += $it['total'];
    }
    view('checkout', [
        'title'        => 'إتمام الطلب | ' . setting('shop_name'),
        'items'        => $items,
        'subtotal'     => $subtotal,
        'discount'     => Cart::discount($subtotal),
        'coupon'       => Cart::coupon(),
        'governorates' => GOVERNORATES,
    ]);
}

function checkout_place(): void
{
    csrf_check();
    $items = Cart::items();
    if (!$items) {
        flash('error', 'السلة فاضية.');
        redirect('/shop');
    }

    $data = [
        'customer_name' => trim((string)($_POST['customer_name'] ?? '')),
        'phone'         => normalize_phone((string)($_POST['phone'] ?? '')),
        'phone_alt'     => normalize_phone((string)($_POST['phone_alt'] ?? '')),
        'governorate'   => trim((string)($_POST['governorate'] ?? '')),
        'city'          => trim((string)($_POST['city'] ?? '')),
        'address'       => trim((string)($_POST['address'] ?? '')),
        'notes'         => trim((string)($_POST['notes'] ?? '')),
        'coupon_code'   => (string)($_SESSION['coupon'] ?? ''),
    ];

    $errors = [];
    if (mb_strlen($data['customer_name']) < 3) {
        $errors[] = 'اكتب اسمك بالكامل.';
    }
    if (!valid_eg_phone($data['phone'])) {
        $errors[] = 'رقم الموبايل لازم يكون ١١ رقم ويبدأ بـ 010 أو 011 أو 012 أو 015.';
    }
    if ($data['phone_alt'] !== '' && !valid_eg_phone($data['phone_alt'])) {
        $errors[] = 'رقم الموبايل البديل مش صحيح.';
    }
    if (!in_array($data['governorate'], GOVERNORATES, true)) {
        $errors[] = 'اختار المحافظة.';
    }
    if (mb_strlen($data['city']) < 2) {
        $errors[] = 'اكتب المدينة أو المركز.';
    }
    if (mb_strlen($data['address']) < 10) {
        $errors[] = 'اكتب العنوان بالتفصيل (الشارع، رقم العمارة، علامة مميزة).';
    }
    if (!empty($_POST['company'])) {  // فخ للبوتات
        $errors[] = 'حصلت مشكلة في الفورم، جرب تاني.';
    }
    if ($errors) {
        remember_old($data);
        flash('error', implode(' ', $errors));
        redirect('/checkout');
    }

    $stockError = cart_stock_error($items);
    if ($stockError !== null) {
        remember_old($data);
        flash('error', $stockError);
        redirect('/cart');
    }

    $order = db_create_order($data, $items);
    $_SESSION['last_order'] = $order['code'];
    Cart::clear();
    clear_old();
    redirect('/order/' . $order['code']);
}

function order_success(string $code): void
{
    $order = db_order_by_code($code);
    if (!$order) {
        store_not_found();
        return;
    }
    $allowed = ($_SESSION['last_order'] ?? '') === $order['code'] || Auth::check();
    if (!$allowed) {
        flash('error', 'تقدر تشوف الطلب من صفحة تتبع الطلب.');
        redirect('/track');
    }
    view('order', [
        'title' => 'طلبك اتسجل | ' . setting('shop_name'),
        'order' => $order,
        'items' => db_order_items((int)$order['id']),
    ]);
}
