<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (BASE_URL !== '' && str_starts_with($path, BASE_URL)) {
    $path = substr($path, strlen(BASE_URL));
}
if (isset($_GET['r'])) {              // بديل لو الاستضافة مفيهاش rewrite
    $path = '/' . ltrim((string)$_GET['r'], '/');
}
$path = '/' . trim(rawurldecode($path), '/');

require BASE_PATH . '/app/controllers/store.php';
require BASE_PATH . '/app/controllers/cart.php';
require BASE_PATH . '/app/controllers/checkout.php';
require BASE_PATH . '/app/controllers/account.php';
require BASE_PATH . '/app/controllers/admin.php';

$routes = [
    // المتجر
    ['GET',  '#^/$#',                          'store_home'],
    ['GET',  '#^/shop$#',                      'store_shop'],
    ['GET',  '#^/product/([a-z0-9\-]+)$#',     'store_product'],
    ['GET',  '#^/about$#',                     'store_page_about'],
    ['GET',  '#^/contact$#',                   'store_page_contact'],
    ['POST', '#^/contact$#',                   'store_contact_submit'],
    ['GET',  '#^/policy$#',                    'store_page_policy'],
    ['GET',  '#^/faq$#',                       'store_page_faq'],
    ['GET',  '#^/track$#',                     'store_track_form'],
    ['POST', '#^/track$#',                     'store_track_submit'],

    // السلة والدفع
    ['GET',  '#^/cart$#',                      'cart_show'],
    ['POST', '#^/cart/add$#',                  'cart_add'],
    ['POST', '#^/cart/update$#',               'cart_update'],
    ['POST', '#^/cart/remove$#',               'cart_remove'],
    ['POST', '#^/cart/coupon$#',               'cart_coupon'],
    ['GET',  '#^/checkout$#',                  'checkout_show'],
    ['POST', '#^/checkout$#',                  'checkout_place'],
    ['GET',  '#^/order/([A-Za-z0-9\-]+)$#',    'order_success'],

    // حساب العميل
    ['GET',  '#^/account$#',                   'account_home'],
    ['GET',  '#^/account/register$#',          'account_register_form'],
    ['POST', '#^/account/register$#',          'account_register_submit'],
    ['GET',  '#^/account/verify$#',            'account_verify_form'],
    ['POST', '#^/account/verify$#',            'account_verify_submit'],
    ['GET',  '#^/account/login$#',             'account_login_form'],
    ['POST', '#^/account/login$#',             'account_login_submit'],
    ['POST', '#^/account/logout$#',            'account_logout'],
    ['GET',  '#^/account/forgot$#',            'account_forgot_form'],
    ['POST', '#^/account/forgot$#',            'account_forgot_submit'],
    ['GET',  '#^/account/reset$#',             'account_reset_form'],
    ['POST', '#^/account/reset$#',             'account_reset_submit'],
    ['GET',  '#^/account/orders$#',            'account_orders'],
    ['GET',  '#^/account/orders/(\d+)$#',      'account_order_show'],
    ['POST', '#^/account/orders/(\d+)/reorder$#', 'account_reorder'],
    ['POST', '#^/account/marketing$#',         'account_marketing'],
    ['GET',  '#^/unsubscribe$#',               'unsubscribe'],
    ['GET',  '#^/account/rewards$#',           'account_rewards'],
    ['POST', '#^/account/rewards/redeem$#',    'account_redeem'],
    ['GET',  '#^/account/addresses$#',         'account_addresses'],
    ['POST', '#^/account/addresses/save$#',    'account_address_save'],
    ['POST', '#^/account/addresses/delete$#',  'account_address_delete'],
    ['POST', '#^/account/addresses/default$#', 'account_address_default'],

    // لوحة التحكم
    ['GET',  '#^/admin/login$#',               'admin_login_form'],
    ['POST', '#^/admin/login$#',               'admin_login_submit'],
    ['POST', '#^/admin/logout$#',              'admin_logout'],
    ['GET',  '#^/admin$#',                     'admin_dashboard'],
    ['GET',  '#^/admin/orders$#',              'admin_orders'],
    ['GET',  '#^/admin/orders/(\d+)$#',        'admin_order_show'],
    ['POST', '#^/admin/orders/(\d+)/status$#', 'admin_order_status'],
    ['GET',  '#^/admin/orders/(\d+)/invoice$#','admin_order_invoice'],
    ['GET',  '#^/admin/products$#',            'admin_products'],
    ['GET',  '#^/admin/products/new$#',        'admin_product_new'],
    ['GET',  '#^/admin/products/(\d+)/edit$#', 'admin_product_edit'],
    ['POST', '#^/admin/products/save$#',       'admin_product_save'],
    ['POST', '#^/admin/products/(\d+)/delete$#','admin_product_delete'],
    ['GET',  '#^/admin/inventory/(\d+)$#',     'admin_inventory'],
    ['POST', '#^/admin/inventory/adjust$#',     'admin_inventory_adjust'],
    ['GET',  '#^/admin/categories$#',          'admin_categories'],
    ['POST', '#^/admin/categories/save$#',     'admin_category_save'],
    ['POST', '#^/admin/categories/(\d+)/delete$#','admin_category_delete'],
    ['GET',  '#^/admin/coupons$#',             'admin_coupons'],
    ['POST', '#^/admin/coupons/save$#',        'admin_coupon_save'],
    ['POST', '#^/admin/coupons/(\d+)/delete$#','admin_coupon_delete'],
    ['GET',  '#^/admin/customers$#',           'admin_customers'],
    ['GET',  '#^/admin/customers/(\d+)$#',     'admin_customer_show'],
    ['GET',  '#^/admin/rewards$#',             'admin_rewards'],
    ['POST', '#^/admin/rewards/save$#',        'admin_reward_save'],
    ['POST', '#^/admin/rewards/(\d+)/delete$#','admin_reward_delete'],
    ['GET',  '#^/admin/suggestions$#',         'admin_suggestions'],
    ['POST', '#^/admin/suggestions/save$#',    'admin_suggestion_save'],
    ['POST', '#^/admin/suggestions/(\d+)/delete$#','admin_suggestion_delete'],
    ['GET',  '#^/admin/offers$#',              'admin_offers'],
    ['POST', '#^/admin/offers/save$#',         'admin_offer_save'],
    ['POST', '#^/admin/offers/(\d+)/delete$#', 'admin_offer_delete'],
    ['GET',  '#^/admin/banners$#',             'admin_banners'],
    ['POST', '#^/admin/banners/save$#',        'admin_banner_save'],
    ['POST', '#^/admin/banners/(\d+)/delete$#','admin_banner_delete'],
    ['GET',  '#^/admin/homepage$#',            'admin_homepage'],
    ['POST', '#^/admin/homepage/save$#',       'admin_homepage_save'],
    ['POST', '#^/admin/homepage/(\d+)/move$#', 'admin_homepage_move'],
    ['GET',  '#^/admin/messages$#',            'admin_messages'],
    ['POST', '#^/admin/messages/template$#',   'admin_message_template_save'],
    ['POST', '#^/admin/messages/(\d+)/sent$#', 'admin_message_sent'],
    ['POST', '#^/admin/messages/marketing$#',  'admin_marketing_send'],
    ['GET',  '#^/admin/reports$#',             'admin_reports'],
    ['GET',  '#^/admin/users$#',               'admin_users'],
    ['POST', '#^/admin/users/save$#',          'admin_user_save'],
    ['POST', '#^/admin/users/(\d+)/delete$#',  'admin_user_delete'],
    ['GET',  '#^/admin/otp$#',                 'admin_otp_queue'],
    ['POST', '#^/admin/otp/(\d+)/resend$#',    'admin_otp_resend'],
    ['POST', '#^/admin/otp/(\d+)/regenerate$#','admin_otp_regenerate'],
    ['GET',  '#^/admin/settings$#',            'admin_settings'],
    ['POST', '#^/admin/settings$#',            'admin_settings_save'],
    ['POST', '#^/admin/password$#',            'admin_password_save'],
];

foreach ($routes as [$m, $pattern, $handler]) {
    if ($m !== $method) {
        continue;
    }
    if (preg_match($pattern, $path, $mch)) {
        if (str_starts_with($path, '/admin') && !in_array($path, ['/admin/login', '/admin/logout'], true)) {
            if ($method === 'POST' && !Auth::canManage()) {
                flash('error', 'حسابك للعرض بس، مش مسموح تعدّل.');
                redirect('/admin');
            }
            if (preg_match('#^/admin/(users|settings)#', $path) && !Auth::isOwner()) {
                flash('error', 'الشاشة دي للمالك بس.');
                redirect('/admin');
            }
        }
        $handler(...array_slice($mch, 1));
        return;
    }
}

http_response_code(404);
require BASE_PATH . '/app/controllers/store.php';
store_not_found();
