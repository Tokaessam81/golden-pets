<?php
declare(strict_types=1);

function account_require(): array
{
    $c = Customer::current();
    if (!$c) {
        flash('error', 'سجّل دخولك الأول.');
        redirect('/account/login');
    }
    return $c;
}

function account_register_form(): void
{
    if (Customer::current()) {
        redirect('/account');
    }
    view('account/register', ['title' => 'حساب جديد | ' . setting('shop_name'), 'old' => take_old()]);
}

function account_register_submit(): void
{
    csrf_check();
    $name = trim((string)($_POST['name'] ?? ''));
    $phone = normalize_phone((string)($_POST['phone'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    $pass2 = (string)($_POST['password_confirm'] ?? '');
    $errors = [];
    if (mb_strlen($name) < 3) {
        $errors[] = 'اكتب اسمك.';
    }
    if (!valid_eg_phone($phone)) {
        $errors[] = 'رقم الموبايل لازم ١١ رقم ويبدأ بـ 010/011/012/015.';
    }
    if (strlen($pass) < 8) {
        $errors[] = 'كلمة السر ٨ حروف على الأقل.';
    }
    if ($pass !== $pass2) {
        $errors[] = 'كلمتين السر مش زي بعض.';
    }
    if (Customer::byPhone($phone)) {
        $errors[] = 'الرقم ده متسجل قبل كده. سجّل دخولك.';
    }
    if ($errors) {
        remember_old(['name' => $name, 'phone' => $phone]);
        flash('error', implode(' ', $errors));
        redirect('/account/register');
    }
    $id = Customer::create($phone, $name, $pass);
    $res = Otp::request($phone, 'register');
    if (!$res['ok']) {
        flash('error', $res['error']);
        redirect('/account/verify?phone=' . urlencode($phone) . '&p=register');
    }
    $_SESSION['otp_phone'] = $phone;
    $_SESSION['otp_purpose'] = 'register';
    flash('success', 'بعتنالك كود تحقق على رقمك.');
    redirect('/account/verify');
}

function account_verify_form(): void
{
    $phone = (string)($_SESSION['otp_phone'] ?? $_GET['phone'] ?? '');
    $purpose = (string)($_SESSION['otp_purpose'] ?? $_GET['p'] ?? 'register');
    if ($phone === '') {
        redirect('/account/login');
    }
    view('account/verify', [
        'title'   => 'تأكيد الرقم | ' . setting('shop_name'),
        'phone'   => $phone,
        'purpose' => $purpose,
        'old'     => take_old(),
    ]);
}

function account_verify_submit(): void
{
    csrf_check();
    $phone = normalize_phone((string)($_POST['phone'] ?? ''));
    $purpose = (string)($_POST['purpose'] ?? 'register');
    $code = (string)($_POST['code'] ?? '');
    $res = Otp::verify($phone, $purpose, $code);
    if (!$res['ok']) {
        remember_old(['code' => '']);
        flash('error', $res['error']);
        redirect('/account/verify?phone=' . urlencode($phone) . '&p=' . urlencode($purpose));
    }
    $c = Customer::byPhone($phone);
    if (!$c) {
        flash('error', 'مفيش حساب بالرقم ده.');
        redirect('/account/register');
    }
    if ($purpose === 'register' && empty($c['verified_at'])) {
        Customer::markVerified((int)$c['id']);
    }
    if ($purpose === 'reset') {
        $_SESSION['reset_ok'] = $phone;
        redirect('/account/reset');
    }
    Customer::login($c);
    unset($_SESSION['otp_phone'], $_SESSION['otp_purpose']);
    flash('success', 'رقمك اتأكد وحسابك جاهز.');
    redirect('/account');
}

function account_login_form(): void
{
    if (Customer::current()) {
        redirect('/account');
    }
    view('account/login', ['title' => 'دخول | ' . setting('shop_name'), 'old' => take_old()]);
}

function account_login_submit(): void
{
    csrf_check();
    $phone = normalize_phone((string)($_POST['phone'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    $c = Customer::byPhone($phone);
    if (!$c || !password_verify($pass, (string)$c['password_hash'])) {
        remember_old(['phone' => $phone]);
        flash('error', 'الرقم أو كلمة السر غلط.');
        redirect('/account/login');
    }
    if (empty($c['verified_at'])) {
        Otp::request($phone, 'register');
        $_SESSION['otp_phone'] = $phone;
        $_SESSION['otp_purpose'] = 'register';
        flash('error', 'لازم تأكد رقمك الأول. بعتنالك كود.');
        redirect('/account/verify');
    }
    Customer::login($c);
    flash('success', 'أهلًا بيك تاني.');
    redirect('/account');
}

function account_logout(): void
{
    csrf_check();
    Customer::logout();
    flash('success', 'خرجت من حسابك.');
    redirect('/');
}

function account_forgot_form(): void
{
    view('account/forgot', ['title' => 'نسيت كلمة السر | ' . setting('shop_name'), 'old' => take_old()]);
}

function account_forgot_submit(): void
{
    csrf_check();
    $phone = normalize_phone((string)($_POST['phone'] ?? ''));
    if (!valid_eg_phone($phone) || !Customer::byPhone($phone)) {
        flash('error', 'مفيش حساب بالرقم ده.');
        redirect('/account/forgot');
    }
    $res = Otp::request($phone, 'reset');
    if (!$res['ok']) {
        flash('error', $res['error']);
        redirect('/account/forgot');
    }
    $_SESSION['otp_phone'] = $phone;
    $_SESSION['otp_purpose'] = 'reset';
    flash('success', 'بعتنالك كود على رقمك.');
    redirect('/account/verify?p=reset');
}

function account_reset_form(): void
{
    $phone = (string)($_SESSION['reset_ok'] ?? '');
    if ($phone === '') {
        redirect('/account/forgot');
    }
    view('account/reset', ['title' => 'كلمة سر جديدة | ' . setting('shop_name'), 'phone' => $phone]);
}

function account_reset_submit(): void
{
    csrf_check();
    $phone = (string)($_SESSION['reset_ok'] ?? '');
    $pass = (string)($_POST['password'] ?? '');
    $pass2 = (string)($_POST['password_confirm'] ?? '');
    if ($phone === '') {
        redirect('/account/forgot');
    }
    if (strlen($pass) < 8 || $pass !== $pass2) {
        flash('error', 'كلمة السر ٨ حروف على الأقل ومتطابقة.');
        redirect('/account/reset');
    }
    $c = Customer::byPhone($phone);
    if (!$c) {
        redirect('/account/register');
    }
    Customer::setPassword((int)$c['id'], $pass);
    unset($_SESSION['reset_ok'], $_SESSION['otp_phone'], $_SESSION['otp_purpose']);
    Customer::login($c);
    flash('success', 'كلمة السر اتغيرت. أهلًا بيك.');
    redirect('/account');
}

function account_home(): void
{
    $c = account_require();
    $orders = Customer::orders((int)$c['id'], 10);
    view('account/home', [
        'title'    => 'حسابي | ' . setting('shop_name'),
        'customer' => $c,
        'orders'   => $orders,
        'addresses'=> Customer::addresses((int)$c['id']),
        'marketingOptIn' => Consent::canSendMarketing((int)$c['id']),
        'optOutLink' => url('/unsubscribe?t=' . Consent::token((int)$c['id'])),
    ]);
}

function account_orders(): void
{
    $c = account_require();
    view('account/orders', [
        'title'    => 'طلباتي | ' . setting('shop_name'),
        'customer' => $c,
        'orders'   => Customer::orders((int)$c['id'], 50),
    ]);
}

function account_order_show(string $id): void
{
    $c = account_require();
    $order = Customer::order((int)$id, (int)$c['id']);
    if (!$order) {
        store_not_found();
        return;
    }
    view('account/order', [
        'title'    => 'طلب ' . $order['code'] . ' | ' . setting('shop_name'),
        'customer' => $c,
        'order'    => $order,
        'items'    => db_order_items((int)$order['id']),
        'history'  => db_order_history((int)$order['id']),
    ]);
}

function account_reorder(string $id): void
{
    csrf_check();
    $c = account_require();
    $order = Customer::order((int)$id, (int)$c['id']);
    if (!$order) {
        store_not_found();
        return;
    }
    $lines = db_reorder_lines((int)$order['id']);
    if (!$lines) {
        flash('error', 'مفيش حاجة من الطلب ده متاحة دلوقتي.');
        redirect('/account/orders/' . (int)$order['id']);
    }
    Cart::clear();
    foreach ($lines as $l) {
        Cart::add((int)$l['product_id'], $l['variant_id'] ? (int)$l['variant_id'] : null, (int)$l['qty'], $l['mode'], (int)$l['weight_grams']);
    }
    $reduced = count(array_filter($lines, fn($l) => !empty($l['reduced'])));
    flash($reduced ? 'error' : 'success', $reduced
        ? 'حطينا المتاح في السلة — بعض الكميات اتقلت عشان المخزون. راجعها قبل ما تكمل.'
        : 'حطينا كل حاجة في السلة. راجع الكميات وكمّل.');
    redirect('/cart');
}

function account_rewards(): void
{
    $c = account_require();
    $balance = Points::balance((int)$c['id']);
    $rewards = Points::rewards(true);
    $affordable = [];
    $short = [];
    foreach ($rewards as $r) {
        if ((int)$r['points_cost'] <= $balance) {
            $affordable[] = $r;
        } else {
            $short[] = $r;
        }
    }
    view('account/rewards', [
        'title'       => 'مكافآتي | ' . setting('shop_name'),
        'customer'    => $c,
        'balance'     => $balance,
        'affordable'  => $affordable,
        'short'       => $short,
        'ledger'      => Points::ledger((int)$c['id'], 20),
        'redemptions' => Points::redemptions((int)$c['id']),
        'perEgp'      => Points::perEgp(),
    ]);
}

function account_redeem(): void
{
    csrf_check();
    $c = account_require();
    $res = Points::redeem((int)$c['id'], (int)($_POST['reward_id'] ?? 0));
    flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'المكافأة اتسجلت! هتتخصم أوتوماتيك عند الدفع.' : $res['error']);
    redirect('/account/rewards');
}

function account_marketing(): void
{
    csrf_check();
    $c = Customer::current();
    if (!$c) {
        redirect('/account/login');
    }
    $want = !empty($_POST['marketing_optin']);
    Consent::grant((int)$c['id'], (string)$c['phone'], 'account', $want ? 1 : 0);
    flash('success', $want ? 'اتسجلت موافقتك على الرسائل والعروض.' : 'اتلغت الرسائل الترويجية.');
    redirect('/account');
}

function unsubscribe(): void
{
    $token = trim((string)($_GET['t'] ?? ''));
    $c = Consent::byToken($token);
    if (!$c) {
        http_response_code(404);
        view('unsubscribed', ['title' => 'الرابط مش صحيح', 'ok' => false, 'customer' => null]);
        return;
    }
    Consent::grant((int)$c['id'], (string)$c['phone'], 'unsubscribe', 0);
    view('unsubscribed', ['title' => 'تم إلغاء الرسائل', 'ok' => true, 'customer' => $c]);
}

function account_addresses(): void
{
    $c = account_require();
    view('account/addresses', [
        'title'     => 'عناويني | ' . setting('shop_name'),
        'customer'  => $c,
        'addresses' => Customer::addresses((int)$c['id']),
        'governorates' => GOVERNORATES,
        'edit'      => isset($_GET['edit']) ? Customer::address((int)$_GET['edit'], (int)$c['id']) : null,
        'old'       => take_old(),
    ]);
}

function account_address_save(): void
{
    csrf_check();
    $c = account_require();
    $id = (int)($_POST['id'] ?? 0);
    $data = [
        'label' => (string)($_POST['label'] ?? ''),
        'receiver' => (string)($_POST['receiver'] ?? ''),
        'phone' => (string)($_POST['phone'] ?? ''),
        'governorate' => (string)($_POST['governorate'] ?? ''),
        'city' => (string)($_POST['city'] ?? ''),
        'address' => (string)($_POST['address'] ?? ''),
        'notes' => (string)($_POST['notes'] ?? ''),
    ];
    $errors = [];
    if (!valid_eg_phone($data['phone'])) {
        $errors[] = 'رقم الموبايل للعنوان مش صحيح.';
    }
    if (!in_array($data['governorate'], GOVERNORATES, true)) {
        $errors[] = 'اختار المحافظة.';
    }
    if (mb_strlen($data['city']) < 2 || mb_strlen($data['address']) < 10) {
        $errors[] = 'اكتب المدينة والعنوان بالتفصيل.';
    }
    if ($errors) {
        remember_old($data);
        flash('error', implode(' ', $errors));
        redirect('/account/addresses' . ($id ? '?edit=' . $id : ''));
    }
    Customer::saveAddress((int)$c['id'], $data, $id);
    flash('success', 'العنوان اتحفظ.');
    redirect('/account/addresses');
}

function account_address_delete(): void
{
    csrf_check();
    $c = account_require();
    Customer::deleteAddress((int)($_POST['id'] ?? 0), (int)$c['id']);
    flash('success', 'العنوان اتشال.');
    redirect('/account/addresses');
}

function account_address_default(): void
{
    csrf_check();
    $c = account_require();
    Customer::setDefaultAddress((int)($_POST['id'] ?? 0), (int)$c['id']);
    flash('success', 'العنوان الأساسي اتغير.');
    redirect('/account/addresses');
}
