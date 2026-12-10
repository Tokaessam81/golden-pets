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
    view('cart', [
        'title'    => 'سلة الطلبات | ' . setting('shop_name'),
        'items'    => $items,
        'subtotal' => $subtotal,
        'discount' => Cart::discount($subtotal),
        'coupon'   => Cart::coupon(),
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
    $stock = (int)$product['stock'];
    if ($vid > 0) {
        foreach (db_variants($pid) as $v) {
            if ((int)$v['id'] === $vid) {
                $stock = (int)$v['stock'];
            }
        }
    }
    if ($stock <= 0) {
        if (cart_is_ajax()) {
            cart_json(['ok' => false, 'message' => 'المنتج خلص من المخزن.'], 422);
        }
        flash('error', 'المنتج خلص من المخزن.');
        redirect('/product/' . $product['slug']);
    }
    Cart::add($pid, $vid ?: null, $qty);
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
