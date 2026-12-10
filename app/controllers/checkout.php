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
    $customer = Customer::current();
    $redemption = $customer ? Points::applicable((int)$customer['id'], $items, $subtotal) : null;
    view('checkout', [
        'redemption'   => $redemption,
        'customer'     => $customer,
        'addresses'    => $customer ? Customer::addresses((int)$customer['id']) : [],
        'title'        => 'إتمام الطلب | ' . setting('shop_name'),
        'items'        => $items,
        'subtotal'     => $subtotal,
        'offers'       => Cart::offers(),
        'discount'     => Cart::discount($subtotal),
        'coupon'       => Cart::coupon(),
        'governorates' => GOVERNORATES,
        'marketingOptIn' => $customer ? Consent::canSendMarketing((int)$customer['id']) : false,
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

    $customer = Customer::current();
    $addressId = (int)($_POST['address_id'] ?? 0);
    $saved = ($customer && $addressId > 0) ? Customer::address($addressId, (int)$customer['id']) : null;
    if ($saved) {
        $data = [
            'customer_name' => (string)$saved['receiver'],
            'phone'         => (string)$saved['phone'],
            'phone_alt'     => '',
            'governorate'   => (string)$saved['governorate'],
            'city'          => (string)$saved['city'],
            'address'       => (string)$saved['address'],
            'notes'         => (string)$saved['notes'],
            'coupon_code'   => (string)($_SESSION['coupon'] ?? ''),
        ];
    } else {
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
    }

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

    // خصومات العروض التلقائية بتتحسب هنا تاني قبل الحفظ (مش بنثق في الفورم)
    $autoOffers = Offers::forCart($items, array_sum(array_column($items, 'total')), $customer, null);
    if ($autoOffers['total'] > 0) {
        $data['auto_discount'] = (float)$autoOffers['total'];
        $data['auto_titles'] = implode(' + ', array_map(fn($l) => $l['title'], $autoOffers['lines']));
    }

    if ($customer) {
        $redemption = Points::applicable((int)$customer['id'], $items, array_sum(array_column($items, 'total')));
        if ($redemption) {
            $data['reward_discount'] = (float)$redemption['amount'];
            $data['reward_title'] = (string)$redemption['title'];
            $data['redemption_id'] = (int)$redemption['redemption_id'];
        }
        $data['customer_id'] = (int)$customer['id'];
        $data['address_id'] = $saved ? (int)$saved['id'] : null;
        $data['address_label'] = $saved ? (string)($saved['label'] ?: '') : '';
    }
    $order = db_create_order($data, $items);
    if ($customer) {
        $cid = (int)$customer['id'];
        $want = !empty($_POST['marketing_optin']);
        $now = Consent::canSendMarketing($cid);
        if ($want && !$now) {
            Consent::grant($cid, $data['phone'], 'checkout', 1);
            Consent::token($cid);
        } elseif (!$want && $now) {
            Consent::grant($cid, $data['phone'], 'checkout', 0);
        } elseif ($want && $now) {
            Consent::grant($cid, $data['phone'], 'checkout', 1);
        }
    }
    if (!empty($data['redemption_id'])) {
        Points::markUsed((int)$data['redemption_id'], (int)$order['id']);
    }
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
