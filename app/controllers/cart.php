<?php
declare(strict_types=1);

function cart_is_ajax(): bool
{
    return strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
}

function cart_json(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function cart_show(): void
{
    $items = Cart::items();
    $subtotal = 0.0;
    foreach ($items as $it) {
        $subtotal += $it['total'];
    }
    $customer = Customer::current();
    view('cart', [
        'title'    => 'سلة الطلبات | ' . setting('shop_name'),
        'items'    => $items,
        'subtotal' => $subtotal,
        'offers'   => Cart::offers(),
        'discount' => Cart::discount($subtotal),
        'coupon'   => Cart::coupon(),
        'reward'   => $customer ? Points::applicable((int)$customer['id'], $items, $subtotal) : null,
        'suggestions' => db_cart_suggestions(array_column($items, 'id')),
    ]);
}

function cart_add(): void
{
    csrf_check();
    $pid = (int)($_POST['product_id'] ?? 0);
    $vid = (int)($_POST['variant_id'] ?? 0);
    $qty = (int)($_POST['qty'] ?? 1);
    $product = db_product_by_id($pid);
    if (!$product || (int)$product['active'] !== 1) {
        if (cart_is_ajax()) {
            cart_json(['ok' => false, 'message' => 'المنتج مش متاح.'], 422);
        }
        flash('error', 'المنتج مش متاح.');
        redirect('/shop');
    }
    $mode = ($_POST['sell_mode'] ?? 'sealed') === 'loose' ? 'loose' : 'sealed';
    $inv = Inventory::row(Database::pdo(), $pid, $vid ?: null);
    if ($mode === 'loose') {
        $grams = weight_to_grams($_POST['weight_kg'] ?? '');
        $min = (int)$product['min_weight_grams'];
        $step = (int)$product['weight_step_grams'];
        $ppk = (float)$product['price_per_kg'];
        if ($vid > 0) {
            foreach (db_variants($pid) as $v) {
                if ((int)$v['id'] === $vid) {
                    if ((int)$v['min_weight_grams'] > 0) { $min = (int)$v['min_weight_grams']; }
                    if ((int)$v['weight_step_grams'] > 0) { $step = (int)$v['weight_step_grams']; }
                    if ((float)$v['price_per_kg'] > 0) { $ppk = (float)$v['price_per_kg']; }
                }
            }
        }
        if ($grams <= 0) {
            $msg = 'اكتب الوزن اللي عايزه.';
            if (cart_is_ajax()) { cart_json(['ok' => false, 'message' => $msg], 422); }
            flash('error', $msg);
            redirect('/product/' . $product['slug']);
        }
        if ($min > 0 && $grams < $min) {
            $msg = 'أقل وزن للطلب ' . format_grams($min) . '.';
            if (cart_is_ajax()) { cart_json(['ok' => false, 'message' => $msg], 422); }
            flash('error', $msg);
            redirect('/product/' . $product['slug']);
        }
        if ($grams > Inventory::looseAvailable($inv)) {
            $msg = 'الوزن المطلوب مش متاح. المتاح ' . format_grams(Inventory::looseAvailable($inv)) . ' بس.';
            if (cart_is_ajax()) { cart_json(['ok' => false, 'message' => $msg], 422); }
            flash('error', $msg);
            redirect('/product/' . $product['slug']);
        }
        Cart::add($pid, $vid ?: null, 1, 'loose', $grams);
    } else {
        if (Inventory::sealedAvailable($inv) <= 0) {
            $msg = 'المنتج مقفول خلص من المخزن.';
            if (cart_is_ajax()) { cart_json(['ok' => false, 'message' => $msg], 422); }
            flash('error', $msg);
            redirect('/product/' . $product['slug']);
        }
        Cart::add($pid, $vid ?: null, $qty);
    }
    if (cart_is_ajax()) {
        cart_json(['ok' => true, 'count' => Cart::count(), 'message' => 'اتضاف للسلة']);
    }
    flash('success', 'اتضاف للسلة.');
    $back = (string)($_POST['back'] ?? '/cart');
    redirect(str_starts_with($back, '/') ? $back : '/cart');
}

function cart_update(): void
{
    csrf_check();
    $key = (string)($_POST['key'] ?? '');
    $qty = (int)($_POST['qty'] ?? 0);
    Cart::setQty($key, $qty);
    redirect('/cart');
}

function cart_remove(): void
{
    csrf_check();
    Cart::remove((string)($_POST['key'] ?? ''));
    flash('success', 'اتشال من السلة.');
    redirect('/cart');
}

function cart_coupon(): void
{
    csrf_check();
    $code = strtoupper(trim((string)($_POST['code'] ?? '')));
    if ($code === '') {
        unset($_SESSION['coupon']);
        flash('success', 'الكوبون اتشال.');
        redirect('/cart');
    }
    $coupon = db_coupon($code);
    $subtotal = Cart::subtotal();
    if (!$coupon) {
        flash('error', 'الكوبون مش صحيح أو منتهي.');
        redirect('/cart');
    }
    if ($subtotal < (float)$coupon['min_total']) {
        flash('error', 'الكوبون ده بيتفعل بعد ' . money($coupon['min_total']) . '.');
        redirect('/cart');
    }
    $_SESSION['coupon'] = $coupon['code'];
    flash('success', 'الكوبون اتفعّل.');
    redirect('/cart');
}
