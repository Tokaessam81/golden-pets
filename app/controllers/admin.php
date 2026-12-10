<?php
declare(strict_types=1);

function admin_login_form(): void
{
    if (Auth::check()) {
        redirect('/admin');
    }
    view('admin/login', ['title' => 'دخول الإدارة | ' . setting('shop_name')], 'admin_blank');
}

function admin_login_submit(): void
{
    csrf_check();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    if ($username === '' || $password === '') {
        flash('error', 'اكتب اسم المستخدم وكلمة السر.');
        redirect('/admin/login');
    }
    if (Auth::tooManyAttempts()) {
        flash('error', 'محاولات كتير غلط. استنى ربع ساعة وجرب تاني.');
        redirect('/admin/login');
    }
    if (!Auth::attempt($username, $password)) {
        flash('error', 'بيانات الدخول مش صح.');
        redirect('/admin/login');
    }
    $intended = $_SESSION['_intended'] ?? '/admin';
    unset($_SESSION['_intended']);
    flash('success', 'أهلًا بيك.');
    redirect(str_starts_with($intended, '/admin') ? $intended : '/admin');
}

function admin_logout(): void
{
    csrf_check();
    Auth::logout();
    flash('success', 'خرجت من لوحة التحكم.');
    redirect('/admin/login');
}

function admin_dashboard(): void
{
    Auth::require();
    $orders = db_orders(['per' => 6]);
    view('admin/dashboard', [
        'title'  => 'لوحة التحكم | ' . setting('shop_name'),
        'stats'  => db_stats(),
        'orders' => $orders['items'],
        'top'    => db_top_products(5),
        'low'    => db_products(['per' => 5, 'sort' => 'price_asc'])['items'],
    ], 'admin');
}

function admin_orders(): void
{
    Auth::require();
    $status = (string)($_GET['status'] ?? '');
    $q = trim((string)($_GET['q'] ?? ''));
    $page = max(1, (int)($_GET['page'] ?? 1));
    $result = db_orders(['status' => $status, 'q' => $q, 'page' => $page, 'per' => 20]);
    view('admin/orders', [
        'title'  => 'الطلبات | ' . setting('shop_name'),
        'result' => $result,
        'status' => $status,
        'q'      => $q,
    ], 'admin');
}

function admin_order_show(string $id): void
{
    Auth::require();
    $order = db_order((int)$id);
    if (!$order) {
        flash('error', 'الطلب مش موجود.');
        redirect('/admin/orders');
    }
    view('admin/order', [
        'title'   => 'طلب ' . $order['code'] . ' | ' . setting('shop_name'),
        'order'   => $order,
        'items'   => db_order_items((int)$order['id']),
        'history' => db_order_history((int)$order['id']),
    ], 'admin');
}

function admin_order_status(string $id): void
{
    Auth::require();
    csrf_check();
    $order = db_order((int)$id);
    if (!$order) {
        redirect('/admin/orders');
    }
    $status = (string)($_POST['status'] ?? '');
    if (isset(statuses()[$status]) && $status !== $order['status']) {
        db_set_status((int)$order['id'], $status, (string)($_POST['note'] ?? ''));
        flash('success', 'حالة الطلب اتحدثت لـ ' . status_label($status) . '.');
    }
    redirect('/admin/orders/' . $order['id']);
}

function admin_order_invoice(string $id): void
{
    Auth::require();
    $order = db_order((int)$id);
    if (!$order) {
        redirect('/admin/orders');
    }
    view('admin/invoice', ['order' => $order, 'items' => db_order_items((int)$order['id'])], 'print');
}

function admin_products(): void
{
    Auth::require();
    $q = trim((string)($_GET['q'] ?? ''));
    $page = max(1, (int)($_GET['page'] ?? 1));
    $pdo = Database::pdo();
    $where = '1=1';
    $args = [];
    if ($q !== '') {
        $where = '(p.name LIKE ? OR p.sku LIKE ?)';
        $args = ['%' . $q . '%', '%' . $q . '%'];
    }
    $per = 20;
    $offset = ($page - 1) * $per;
    $st = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE $where");
    $st->execute($args);
    $total = (int)$st->fetchColumn();
    $st = $pdo->prepare("SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id WHERE $where ORDER BY p.id DESC LIMIT $per OFFSET $offset");
    $st->execute($args);
    view('admin/products', [
        'title'    => 'المنتجات | ' . setting('shop_name'),
        'items'    => $st->fetchAll(),
        'total'    => $total,
        'page'     => $page,
        'pages'    => max(1, (int)ceil($total / $per)),
        'q'        => $q,
    ], 'admin');
}

function admin_product_new(): void
{
    Auth::require();
    view('admin/product_form', [
        'title'    => 'منتج جديد | ' . setting('shop_name'),
        'product'  => null,
        'variants' => [],
        'cats'     => db_categories(false),
    ], 'admin');
}

function admin_product_edit(string $id): void
{
    Auth::require();
    $product = db_product_by_id((int)$id);
    if (!$product) {
        flash('error', 'المنتج مش موجود.');
        redirect('/admin/products');
    }
    view('admin/product_form', [
        'title'    => 'تعديل ' . $product['name'],
        'product'  => $product,
        'variants' => db_variants((int)$product['id']),
        'cats'     => db_categories(false),
    ], 'admin');
}

function admin_upload_image(string $field): ?string
{
    if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('الصورة مش اترفعت صح.');
    }
    if ($f['size'] > 3 * 1024 * 1024) {
        throw new RuntimeException('حجم الصورة أكبر من ٣ ميجا.');
    }
    $info = @getimagesize($f['tmp_name']);
    if (!$info) {
        throw new RuntimeException('الملف ده مش صورة.');
    }
    $allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!isset($allowed[$info[2]])) {
        throw new RuntimeException('مسموح JPG أو PNG أو WEBP بس.');
    }
    $name = 'up-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $allowed[$info[2]];
    // المسار اللي بيتقدّم فعليًا: محليًا public/assets، وعلى الاستضافة assets
    $dir = is_dir(BASE_PATH . '/public/assets/img') ? BASE_PATH . '/public/assets/img/uploads' : BASE_PATH . '/assets/img/uploads';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('ما قدرناش نحفظ الصورة.');
    }
    return 'uploads/' . $name;
}

function admin_product_save(): void
{
    Auth::require();
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $name = trim((string)($_POST['name'] ?? ''));
    $catId = (int)($_POST['category_id'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    $oldPrice = trim((string)($_POST['old_price'] ?? '')) === '' ? null : (float)$_POST['old_price'];
    $stock = (int)($_POST['stock'] ?? 0);
    $errors = [];
    if (mb_strlen($name) < 3) {
        $errors[] = 'اسم المنتج قصير.';
    }
    if ($catId <= 0) {
        $errors[] = 'اختار القسم.';
    }
    if ($price <= 0) {
        $errors[] = 'السعر لازم يكون أكبر من صفر.';
    }
    if ($oldPrice !== null && $oldPrice <= $price) {
        $errors[] = 'السعر قبل الخصم لازم يكون أكبر من السعر الحالي.';
    }
    if ($errors) {
        flash('error', implode(' ', $errors));
        redirect($id ? '/admin/products/' . $id . '/edit' : '/admin/products/new');
    }
    $pdo = Database::pdo();
    $slug = trim((string)($_POST['slug'] ?? ''));
    if ($slug === '' || !preg_match('/^[a-z0-9\-]+$/', $slug)) {
        $slug = 'item-' . strtolower(bin2hex(random_bytes(4)));
    }
    $image = (string)($_POST['existing_image'] ?? '');
    try {
        $up = admin_upload_image('image');
        if ($up !== null) {
            $image = $up;
        }
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
        redirect($id ? '/admin/products/' . $id . '/edit' : '/admin/products/new');
    }

    $fields = [
        'name' => $name,
        'slug' => $slug,
        'category_id' => $catId,
        'price' => $price,
        'old_price' => $oldPrice,
        'stock' => $stock,
        'sku' => trim((string)($_POST['sku'] ?? '')),
        'short_desc' => trim((string)($_POST['short_desc'] ?? '')),
        'description' => trim((string)($_POST['description'] ?? '')),
        'image' => $image,
        'badge' => trim((string)($_POST['badge'] ?? '')),
        'featured' => isset($_POST['featured']) ? 1 : 0,
        'active' => isset($_POST['active']) ? 1 : 0,
        'rating' => min(5, max(0, (float)($_POST['rating'] ?? 5))),
        'reviews_count' => max(0, (int)($_POST['reviews_count'] ?? 0)),
        'sale_mode' => in_array(($_POST['sale_mode'] ?? 'sealed'), ['sealed', 'loose', 'both'], true) ? (string)$_POST['sale_mode'] : 'sealed',
        'unit_weight_grams' => max(0, (int)($_POST['unit_weight_grams'] ?? 0)),
        'price_per_kg' => max(0, (float)($_POST['price_per_kg'] ?? 0)),
        'min_weight_grams' => max(0, (int)($_POST['min_weight_grams'] ?? 0)),
        'weight_step_grams' => max(0, (int)($_POST['weight_step_grams'] ?? 0)),
        'preset_weights' => implode(',', preset_weight_list($_POST['preset_weights'] ?? '')),
        'points_per_product' => max(0, (int)($_POST['points_per_product'] ?? 0)),
        'low_stock_threshold' => max(0, (int)($_POST['low_stock_threshold'] ?? 5)),
    ];

    if ($id > 0) {
        $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($fields)));
        $stmt = $pdo->prepare("UPDATE products SET $set WHERE id = ?");
        $stmt->execute([...array_values($fields), $id]);
    } else {
        $fields['created_at'] = date('Y-m-d H:i:s');
        $cols = implode(', ', array_keys($fields));
        $ph = implode(', ', array_fill(0, count($fields), '?'));
        $stmt = $pdo->prepare("INSERT INTO products ($cols) VALUES ($ph)");
        $stmt->execute(array_values($fields));
        $id = (int)$pdo->lastInsertId();
    }

    // المتغيرات
    $pdo->prepare('DELETE FROM product_variants WHERE product_id = ?')->execute([$id]);
    $labels = (array)($_POST['v_label'] ?? []);
    $prices = (array)($_POST['v_price'] ?? []);
    $stocks = (array)($_POST['v_stock'] ?? []);
    $vins = $pdo->prepare('INSERT INTO product_variants (product_id, label, price, stock, sort, unit_weight_grams, price_per_kg, min_weight_grams, weight_step_grams, preset_weights) VALUES (?,?,?,?,?,?,?,?,?,?)');
    $vWeights = (array)($_POST['v_weight'] ?? []);
    $vKg = (array)($_POST['v_kg'] ?? []);
    $sort = 0;
    foreach ($labels as $i => $label) {
        $label = trim((string)$label);
        $vprice = (float)($prices[$i] ?? 0);
        if ($label === '' || $vprice <= 0) {
            continue;
        }
        $vins->execute([
            $id, $label, $vprice, max(0, (int)($stocks[$i] ?? 0)), $sort++,
            max(0, (int)($vWeights[$i] ?? 0)), max(0, (float)($vKg[$i] ?? 0)), 0, 0, '',
        ]);
    }

    // صفوف المخزون: نزامن الوزن والوحدات مع الجدول الجديد
    $chk = $pdo->prepare('SELECT COUNT(*) FROM inventory WHERE product_id = ? AND variant_id = 0');
    $chk->execute([$id]);
    if ((int)$chk->fetchColumn() === 0) {
        $pdo->prepare('INSERT INTO inventory (product_id, variant_id, sealed_units, unit_weight_grams, loose_grams, reserved_grams, updated_at) VALUES (?,0,?,?,0,0,?)')
            ->execute([$id, max(0, $stock), max(0, (int)$fields['unit_weight_grams']), date('Y-m-d H:i:s')]);
    }
    $pdo->prepare('UPDATE inventory SET sealed_units = ?, unit_weight_grams = ? WHERE product_id = ? AND variant_id = 0')
        ->execute([max(0, $stock), max(0, (int)$fields['unit_weight_grams']), $id]);
    $vrows = $pdo->prepare('SELECT id, stock, unit_weight_grams FROM product_variants WHERE product_id = ?');
    $vrows->execute([$id]);
    foreach ($vrows->fetchAll() as $vr) {
        $vc = $pdo->prepare('SELECT COUNT(*) FROM inventory WHERE product_id = ? AND variant_id = ?');
        $vc->execute([$id, (int)$vr['id']]);
        if ((int)$vc->fetchColumn() === 0) {
            $pdo->prepare('INSERT INTO inventory (product_id, variant_id, sealed_units, unit_weight_grams, loose_grams, reserved_grams, updated_at) VALUES (?,?,?,?,0,0,?)')
                ->execute([$id, (int)$vr['id'], (int)$vr['stock'], (int)$vr['unit_weight_grams'], date('Y-m-d H:i:s')]);
        }
        $pdo->prepare('UPDATE inventory SET sealed_units = ?, unit_weight_grams = ? WHERE product_id = ? AND variant_id = ?')
            ->execute([(int)$vr['stock'], (int)$vr['unit_weight_grams'], $id, (int)$vr['id']]);
    }

    flash('success', 'المنتج اتحفظ.');
    redirect('/admin/products');
}

function admin_product_delete(string $id): void
{
    Auth::require();
    csrf_check();
    Database::pdo()->prepare('UPDATE products SET active = 0 WHERE id = ?')->execute([(int)$id]);
    flash('success', 'المنتج اتشال من المتجر.');
    redirect('/admin/products');
}

function admin_categories(): void
{
    Auth::require();
    view('admin/categories', [
        'title' => 'الأقسام | ' . setting('shop_name'),
        'items' => db_categories(false),
    ], 'admin');
}

function admin_category_save(): void
{
    Auth::require();
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $name = trim((string)($_POST['name'] ?? ''));
    $slug = strtolower(trim((string)($_POST['slug'] ?? '')));
    if (!preg_match('/^[a-z0-9\-]+$/', $slug)) {
        $slug = 'cat-' . strtolower(bin2hex(random_bytes(3)));
    }
    if (mb_strlen($name) < 2) {
        flash('error', 'اسم القسم قصير.');
        redirect('/admin/categories');
    }
    $pdo = Database::pdo();
    $data = [$name, $slug, trim((string)($_POST['icon'] ?? 'icon-paw')), trim((string)($_POST['tagline'] ?? '')), (int)($_POST['sort'] ?? 0), isset($_POST['active']) ? 1 : 0];
    if ($id > 0) {
        $pdo->prepare('UPDATE categories SET name = ?, slug = ?, icon = ?, tagline = ?, sort = ?, active = ? WHERE id = ?')
            ->execute([...$data, $id]);
    } else {
        $pdo->prepare('INSERT INTO categories (name, slug, icon, tagline, sort, active) VALUES (?,?,?,?,?,?)')
            ->execute($data);
    }
    flash('success', 'القسم اتحفظ.');
    redirect('/admin/categories');
}

function admin_category_delete(string $id): void
{
    Auth::require();
    csrf_check();
    $pdo = Database::pdo();
    $st = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
    $st->execute([(int)$id]);
    if ((int)$st->fetchColumn() > 0) {
        flash('error', 'القسم فيه منتجات. انقلها لقسم تاني الأول.');
        redirect('/admin/categories');
    }
    $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([(int)$id]);
    flash('success', 'القسم اتشال.');
    redirect('/admin/categories');
}

function admin_coupons(): void
{
    Auth::require();
    view('admin/coupons', [
        'title' => 'الكوبونات | ' . setting('shop_name'),
        'items' => Database::pdo()->query("SELECT * FROM discounts WHERE coupon_code IS NOT NULL AND coupon_code <> '' ORDER BY id DESC")->fetchAll(),
    ], 'admin');
}

function admin_coupon_save(): void
{
    Auth::require();
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $code = strtoupper(trim((string)($_POST['code'] ?? '')));
    $type = (string)($_POST['type'] ?? 'percent');
    $value = (float)($_POST['value'] ?? 0);
    if (!preg_match('/^[A-Z0-9\-]{3,40}$/', $code) || $value <= 0 || !in_array($type, ['percent', 'fixed'], true)) {
        flash('error', 'بيانات الكوبون مش صح.');
        redirect('/admin/coupons');
    }
    $res = Offers::save([
        'id'          => $id,
        'title'       => 'كوبون ' . $code,
        'type'        => 'cart_total',
        'value_type'  => $type,
        'value'       => $value,
        'min_total'   => (float)($_POST['min_total'] ?? 0),
        'max_uses'    => (int)($_POST['max_uses'] ?? 0),
        'ends_at'     => trim((string)($_POST['expires_at'] ?? '')) ?: null,
        'active'      => isset($_POST['active']) ? 1 : 0,
        'coupon_code' => $code,
    ]);
    flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'الكوبون اتحفظ.' : $res['error']);
    redirect('/admin/coupons');
}

function admin_coupon_delete(string $id): void
{
    Auth::require();
    csrf_check();
    Offers::delete((int)$id);
    flash('success', 'الكوبون اتشال.');
    redirect('/admin/coupons');
}

function admin_customers(): void
{
    Auth::require();
    $pdo = Database::pdo();
    $accounts = $pdo->query('SELECT c.*,
        (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id) AS orders_count,
        (SELECT COUNT(*) FROM customer_addresses a WHERE a.customer_id = c.id) AS addresses_count
        FROM customers c ORDER BY c.id DESC LIMIT 200')->fetchAll();
    $otpPending = (int)$pdo->query("SELECT COUNT(*) FROM otp_outbox WHERE status = 'pending'")->fetchColumn();
    view('admin/customers', [
        'title'     => 'العملاء | ' . setting('shop_name'),
        'items'     => db_customers(200),
        'accounts'  => $accounts,
        'otpPending'=> $otpPending,
    ], 'admin');
}

function admin_customer_show(string $id): void
{
    Auth::require();
    $c = Customer::byId((int)$id);
    if (!$c) {
        flash('error', 'العميل مش موجود.');
        redirect('/admin/customers');
    }
    view('admin/customer', [
        'title'     => 'العميل ' . $c['name'] . ' | ' . setting('shop_name'),
        'customer'  => $c,
        'orders'    => Customer::orders((int)$c['id'], 50),
        'addresses' => Customer::addresses((int)$c['id']),
        'points'    => Points::balance((int)$c['id']),
        'ledger'    => Points::ledger((int)$c['id'], 30),
        'redemptions' => Points::redemptions((int)$c['id']),
    ], 'admin');
}

function admin_rewards(): void
{
    Auth::require();
    $pdo = Database::pdo();
    view('admin/rewards', [
        'title'   => 'المكافآت | ' . setting('shop_name'),
        'rewards' => Points::rewards(false),
        'products'=> db_products(['per' => 200])['items'],
        'edit'    => isset($_GET['edit']) ? Points::reward((int)$_GET['edit']) : null,
        'perEgp'  => Points::perEgp(),
        'expiry'  => Points::expiryMonths(),
    ], 'admin');
}

function admin_reward_save(): void
{
    Auth::require();
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $title = trim((string)($_POST['title'] ?? ''));
    $type = in_array(($_POST['type'] ?? 'fixed'), ['percent', 'fixed', 'free_product'], true) ? (string)$_POST['type'] : 'fixed';
    $value = max(0, (float)($_POST['value'] ?? 0));
    $productId = (int)($_POST['product_id'] ?? 0);
    $cost = max(0, (int)($_POST['points_cost'] ?? 0));
    $active = isset($_POST['active']) ? 1 : 0;
    $sort = (int)($_POST['sort'] ?? 0);
    if ($title === '' || $cost <= 0) {
        flash('error', 'اكتب اسم المكافأة وتكلفتها بالنقاط.');
        redirect('/admin/rewards');
    }
    if ($type === 'free_product' && $productId <= 0) {
        flash('error', 'اختار المنتج المجاني.');
        redirect('/admin/rewards');
    }
    if ($type === 'percent' && ($value <= 0 || $value > 100)) {
        flash('error', 'نسبة الخصم بين ١ و١٠٠.');
        redirect('/admin/rewards');
    }
    $pdo = Database::pdo();
    if ($id > 0) {
        $pdo->prepare('UPDATE rewards SET title = ?, type = ?, value = ?, product_id = ?, points_cost = ?, active = ?, sort = ? WHERE id = ?')
            ->execute([$title, $type, $value, $productId ?: null, $cost, $active, $sort, $id]);
    } else {
        $pdo->prepare('INSERT INTO rewards (title, type, value, product_id, points_cost, active, sort, created_at) VALUES (?,?,?,?,?,?,?,?)')
            ->execute([$title, $type, $value, $productId ?: null, $cost, $active, $sort, date('Y-m-d H:i:s')]);
    }
    flash('success', 'المكافأة اتحفظت.');
    redirect('/admin/rewards');
}

function admin_reward_delete(string $id): void
{
    Auth::require();
    csrf_check();
    Database::pdo()->prepare('DELETE FROM rewards WHERE id = ?')->execute([(int)$id]);
    flash('success', 'المكافأة اتشالت.');
    redirect('/admin/rewards');
}

function admin_suggestions(): void
{
    Auth::require();
    $pdo = Database::pdo();
    $rows = $pdo->query('SELECT s.*, p.name, p.price, p.image FROM cart_suggestions s LEFT JOIN products p ON p.id = s.product_id ORDER BY s.sort ASC, s.id DESC')->fetchAll();
    view('admin/suggestions', [
        'title'    => 'أبسيل السلة | ' . setting('shop_name'),
        'rows'     => $rows,
        'products' => db_products(['per' => 200])['items'],
    ], 'admin');
}

function admin_suggestion_save(): void
{
    Auth::require();
    csrf_check();
    $pid = (int)($_POST['product_id'] ?? 0);
    if ($pid <= 0) {
        flash('error', 'اختار منتج.');
        redirect('/admin/suggestions');
    }
    $pdo = Database::pdo();
    $chk = $pdo->prepare('SELECT COUNT(*) FROM cart_suggestions WHERE product_id = ?');
    $chk->execute([$pid]);
    if ((int)$chk->fetchColumn() === 0) {
        $pdo->prepare('INSERT INTO cart_suggestions (product_id, sort, active, created_at) VALUES (?,?,1,?)')
            ->execute([$pid, (int)($_POST['sort'] ?? 0), date('Y-m-d H:i:s')]);
    }
    flash('success', 'المنتج اتضاف للأبسيل.');
    redirect('/admin/suggestions');
}

function admin_suggestion_delete(string $id): void
{
    Auth::require();
    csrf_check();
    Database::pdo()->prepare('DELETE FROM cart_suggestions WHERE id = ?')->execute([(int)$id]);
    flash('success', 'المنتج اتشال من الأبسيل.');
    redirect('/admin/suggestions');
}

function admin_offers(): void
{
    Auth::require();
    view('admin/offers', [
        'title'    => 'العروض والخصومات | ' . setting('shop_name'),
        'offers'   => Offers::all(false),
        'products' => db_products(['per' => 200])['items'],
        'cats'     => db_categories(),
        'edit'     => isset($_GET['edit']) ? Offers::find((int)$_GET['edit']) : null,
        'types'    => Offers::TYPES,
    ], 'admin');
}

function admin_offer_save(): void
{
    Auth::require();
    csrf_check();
    $res = Offers::save([
        'id'          => (int)($_POST['id'] ?? 0),
        'title'       => (string)($_POST['title'] ?? ''),
        'type'        => (string)($_POST['type'] ?? 'cart_total'),
        'value_type'  => (string)($_POST['value_type'] ?? 'percent'),
        'value'       => (float)($_POST['value'] ?? 0),
        'min_total'   => (float)($_POST['min_total'] ?? 0),
        'starts_at'   => trim((string)($_POST['starts_at'] ?? '')) ? str_replace('T', ' ', (string)$_POST['starts_at']) . ':00' : '',
        'ends_at'     => trim((string)($_POST['ends_at'] ?? '')) ? str_replace('T', ' ', (string)$_POST['ends_at']) . ':00' : '',
        'active'      => isset($_POST['active']) ? 1 : 0,
        'stackable'   => isset($_POST['stackable']) ? 1 : 0,
        'priority'    => (int)($_POST['priority'] ?? 0),
        'targets'     => ($_POST['type'] ?? '') === 'product'
            ? (array)($_POST['targets_p'] ?? [])
            : (($_POST['type'] ?? '') === 'category' ? (array)($_POST['targets_c'] ?? []) : []),
    ]);
    flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'العرض اتحفظ.' : $res['error']);
    redirect('/admin/offers');
}

function admin_offer_delete(string $id): void
{
    Auth::require();
    csrf_check();
    Offers::delete((int)$id);
    flash('success', 'العرض اتشال.');
    redirect('/admin/offers');
}

function admin_banners(): void
{
    Auth::require();
    view('admin/banners', [
        'title'   => 'بانرات الرئيسية | ' . setting('shop_name'),
        'banners' => db_banners(false),
        'edit'    => isset($_GET['edit']) ? db_banner((int)$_GET['edit']) : null,
    ], 'admin');
}

function admin_banner_save(): void
{
    Auth::require();
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $title = trim((string)($_POST['title'] ?? ''));
    if ($title === '') {
        flash('error', 'اكتب عنوان البانر.');
        redirect('/admin/banners');
    }
    $image = (string)($_POST['existing_image'] ?? '');
    try {
        $up = admin_upload_image('image');
        if ($up !== null) {
            $image = $up;
        }
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
        redirect('/admin/banners');
    }
    if ($image === '') {
        flash('error', 'ارفع صورة للبانر.');
        redirect('/admin/banners');
    }
    $fields = [
        'title' => $title,
        'subtitle' => trim((string)($_POST['subtitle'] ?? '')),
        'image' => $image,
        'link' => trim((string)($_POST['link'] ?? '')),
        'cta' => trim((string)($_POST['cta'] ?? '')),
        'active' => isset($_POST['active']) ? 1 : 0,
        'sort' => (int)($_POST['sort'] ?? 0),
    ];
    $pdo = Database::pdo();
    if ($id > 0) {
        $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($fields)));
        $pdo->prepare("UPDATE banners SET $set WHERE id = ?")->execute([...array_values($fields), $id]);
    } else {
        $fields['created_at'] = date('Y-m-d H:i:s');
        $cols = implode(', ', array_keys($fields));
        $ph = implode(', ', array_fill(0, count($fields), '?'));
        $pdo->prepare("INSERT INTO banners ($cols) VALUES ($ph)")->execute(array_values($fields));
    }
    flash('success', 'البانر اتحفظ.');
    redirect('/admin/banners');
}

function admin_banner_delete(string $id): void
{
    Auth::require();
    csrf_check();
    Database::pdo()->prepare('DELETE FROM banners WHERE id = ?')->execute([(int)$id]);
    flash('success', 'البانر اتشال.');
    redirect('/admin/banners');
}

function admin_homepage(): void
{
    Auth::require();
    view('admin/homepage', [
        'title'    => 'الصفحة الرئيسية | ' . setting('shop_name'),
        'sections' => db_home_sections(false),
        'labels'   => [
            'hero' => 'الهيدر الرئيسي', 'categories' => 'الأقسام', 'featured' => 'منتجات مميزة',
            'deals' => 'شريط العروض', 'trust' => 'ليه جولدن بيتس', 'gallery' => 'معرض الصور',
            'faq' => 'الأسئلة', 'cta' => 'دعوة واتساب',
        ],
    ], 'admin');
}

function admin_homepage_save(): void
{
    Auth::require();
    csrf_check();
    $pdo = Database::pdo();
    $titles = (array)($_POST['title'] ?? []);
    $subs = (array)($_POST['subtitle'] ?? []);
    $active = (array)($_POST['active'] ?? []);
    $upd = $pdo->prepare('UPDATE homepage_sections SET title = ?, subtitle = ?, active = ? WHERE id = ?');
    foreach (db_home_sections(false) as $sec) {
        $id = (int)$sec['id'];
        if (!isset($titles[$id])) {
            continue; // القسم مش في الفورم — ما نلمسوش
        }
        $upd->execute([
            mb_substr(trim((string)($titles[$id] ?? $sec['title'])), 0, 160),
            mb_substr(trim((string)($subs[$id] ?? $sec['subtitle'])), 0, 300),
            isset($active[$id]) ? 1 : 0,
            $id,
        ]);
    }
    flash('success', 'الصفحة الرئيسية اتحدثت.');
    redirect('/admin/homepage');
}

function admin_homepage_move(string $id): void
{
    Auth::require();
    csrf_check();
    db_section_move((int)$id, ($_POST['dir'] ?? 'up') === 'down' ? 'down' : 'up');
    redirect('/admin/homepage');
}

function admin_messages(): void
{
    Auth::require();
    view('admin/messages', [
        'title'     => 'الرسائل | ' . setting('shop_name'),
        'templates' => Messaging::templates(false),
        'pending'   => Messaging::log(50, 'pending'),
        'sent'      => Messaging::log(30, 'sent'),
        'optedIn'   => (int)Database::pdo()->query("SELECT COUNT(*) FROM customers c WHERE (SELECT granted FROM consents s WHERE s.customer_id = c.id ORDER BY s.id DESC LIMIT 1) = 1")->fetchColumn(),
        'optedOut'  => Consent::optedOutCount(),
    ], 'admin');
}

function admin_message_template_save(): void
{
    Auth::require();
    csrf_check();
    $key = trim((string)($_POST['tkey'] ?? ''));
    if (!preg_match('/^[a-z_]{3,40}$/', $key)) {
        flash('error', 'مفتاح القالب مش صح.');
        redirect('/admin/messages');
    }
    Messaging::saveTemplate($key, (string)($_POST['body'] ?? ''), isset($_POST['active']) ? 1 : 0);
    flash('success', 'القالب اتحفظ.');
    redirect('/admin/messages');
}

function admin_message_sent(string $id): void
{
    Auth::require();
    csrf_check();
    Messaging::markSent((int)$id);
    flash('success', 'الرسالة اتعلّمت كمُرسلة.');
    redirect('/admin/messages');
}

function admin_marketing_send(): void
{
    Auth::require();
    csrf_check();
    $body = trim((string)($_POST['body'] ?? ''));
    if (mb_strlen($body) < 5) {
        flash('error', 'اكتب نص الرسالة.');
        redirect('/admin/messages');
    }
    $customers = Database::pdo()->query('SELECT id, name, phone FROM customers WHERE verified_at IS NOT NULL')->fetchAll();
    $res = Messaging::marketing($body, $customers);
    flash('success', 'اتسجلت ' . $res['sent'] . ' رسالة، و' . $res['skipped'] . ' عميل من غير موافقة اتخطى.');
    redirect('/admin/messages');
}

function admin_reports(): void
{
    Auth::require();
    $pdo = Database::pdo();
    $days = $pdo->query("SELECT date(created_at) AS d, COUNT(*) AS orders, SUM(total) AS total
        FROM orders WHERE status <> 'cancelled' AND created_at >= date('now','-13 days')
        GROUP BY d ORDER BY d DESC")->fetchAll();
    $products = $pdo->query("SELECT oi.name, SUM(oi.qty) AS qty, SUM(oi.line_total) AS total
        FROM order_items oi JOIN orders o ON o.id = oi.order_id
        WHERE o.status <> 'cancelled' GROUP BY oi.name ORDER BY total DESC LIMIT 10")->fetchAll();
    $low = $pdo->query("SELECT name, stock, low_stock_threshold FROM products WHERE active = 1 AND stock <= low_stock_threshold ORDER BY stock ASC LIMIT 20")->fetchAll();
    $stock = $pdo->query("SELECT COUNT(*) AS items, COALESCE(SUM(stock),0) AS units, COALESCE(SUM(stock * price),0) AS value FROM products WHERE active = 1")->fetch();
    $points = [
        'issued' => (int)$pdo->query('SELECT COALESCE(SUM(delta),0) FROM points_ledger WHERE delta > 0')->fetchColumn(),
        'redeemed' => (int)$pdo->query('SELECT COALESCE(-SUM(delta),0) FROM points_ledger WHERE delta < 0')->fetchColumn(),
        'outstanding' => (int)$pdo->query('SELECT COALESCE(SUM(points_balance),0) FROM customers')->fetchColumn(),
        'redemptions' => (int)$pdo->query('SELECT COUNT(*) FROM reward_redemptions')->fetchColumn(),
    ];
    $top = $pdo->query("SELECT customer_name, phone, COUNT(*) AS orders, SUM(total) AS total
        FROM orders WHERE status <> 'cancelled' GROUP BY phone ORDER BY total DESC LIMIT 10")->fetchAll();
    view('admin/reports', [
        'title'    => 'التقارير | ' . setting('shop_name'),
        'days'     => $days,
        'products' => $products,
        'low'      => $low,
        'stock'    => $stock,
        'points'   => $points,
        'top'      => $top,
    ], 'admin');
}

function admin_users(): void
{
    Auth::requireOwner();
    view('admin/users', [
        'title' => 'المستخدمين | ' . setting('shop_name'),
        'users' => Database::pdo()->query('SELECT id, username, display_name, role, last_login_at, created_at FROM admin_users ORDER BY id ASC')->fetchAll(),
        'roles' => Auth::ROLES,
        'me'    => Auth::user(),
    ], 'admin');
}

function admin_user_save(): void
{
    Auth::requireOwner();
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $username = strtolower(trim((string)($_POST['username'] ?? '')));
    $name = trim((string)($_POST['display_name'] ?? ''));
    $role = isset(Auth::ROLES[$_POST['role'] ?? '']) ? (string)$_POST['role'] : 'viewer';
    $pass = (string)($_POST['password'] ?? '');
    $pdo = Database::pdo();
    if (!preg_match('/^[a-z0-9_.]{3,30}$/', $username) || mb_strlen($name) < 2) {
        flash('error', 'اسم المستخدم أو الاسم مش صح.');
        redirect('/admin/users');
    }
    if ($id > 0) {
        $pdo->prepare('UPDATE admin_users SET username = ?, display_name = ?, role = ? WHERE id = ?')
            ->execute([$username, $name, $role, $id]);
        if ($pass !== '') {
            if (strlen($pass) < 8) {
                flash('error', 'كلمة السر ٨ حروف على الأقل.');
                redirect('/admin/users');
            }
            $pdo->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?')->execute([password_hash($pass, PASSWORD_DEFAULT), $id]);
        }
    } else {
        if (strlen($pass) < 8) {
            flash('error', 'كلمة السر ٨ حروف على الأقل.');
            redirect('/admin/users');
        }
        $chk = $pdo->prepare('SELECT COUNT(*) FROM admin_users WHERE username = ?');
        $chk->execute([$username]);
        if ((int)$chk->fetchColumn() > 0) {
            flash('error', 'اسم المستخدم محجوز.');
            redirect('/admin/users');
        }
        $pdo->prepare('INSERT INTO admin_users (username, password_hash, display_name, role, created_at) VALUES (?,?,?,?,?)')
            ->execute([$username, password_hash($pass, PASSWORD_DEFAULT), $name, $role, date('Y-m-d H:i:s')]);
    }
    flash('success', 'المستخدم اتحفظ.');
    redirect('/admin/users');
}

function admin_user_delete(string $id): void
{
    Auth::requireOwner();
    csrf_check();
    $me = Auth::user();
    if ((int)$id === (int)$me['id']) {
        flash('error', 'مش ممكن تشيل حسابك.');
        redirect('/admin/users');
    }
    $cnt = (int)Database::pdo()->query("SELECT COUNT(*) FROM admin_users WHERE role = 'owner'")->fetchColumn();
    $st = Database::pdo()->prepare('SELECT role FROM admin_users WHERE id = ?');
    $st->execute([(int)$id]);
    if ($st->fetchColumn() === 'owner' && $cnt <= 1) {
        flash('error', 'لازم يفضل مالك واحد على الأقل.');
        redirect('/admin/users');
    }
    Database::pdo()->prepare('DELETE FROM admin_users WHERE id = ?')->execute([(int)$id]);
    flash('success', 'المستخدم اتشال.');
    redirect('/admin/users');
}

function admin_otp_queue(): void
{
    Auth::require();
    view('admin/otp', [
        'title' => 'أكواد التحقق | ' . setting('shop_name'),
        'rows'  => Otp::queue(50),
    ], 'admin');
}

function admin_otp_resend(string $id): void
{
    Auth::require();
    csrf_check();
    Otp::markSent((int)$id);
    flash('success', 'اتسجل إن الكود اتبعت.');
    redirect('/admin/otp');
}

function admin_otp_regenerate(string $id): void
{
    Auth::require();
    csrf_check();
    $code = Otp::regenerate((int)$id);
    flash($code ? 'success' : 'error', $code ? 'كود جديد اتولد: ' . $code : 'مش قادرين نولّد كود.');
    redirect('/admin/otp');
}

function admin_inventory(string $id): void
{
    Auth::require();
    $pdo = Database::pdo();
    Inventory::expireReservations($pdo);
    $product = db_product_by_id((int)$id);
    if (!$product) {
        flash('error', 'المنتج مش موجود.');
        redirect('/admin/products');
    }
    $pid = (int)$product['id'];
    $inv = Inventory::row($pdo, $pid, null);
    $variants = [];
    foreach (db_variants($pid) as $v) {
        $variants[] = ['v' => $v, 'inv' => Inventory::row($pdo, $pid, (int)$v['id'])];
    }
    $reservedGrams = (int)$inv['reserved_grams'];
    foreach ($variants as $vv) {
        $reservedGrams += (int)$vv['inv']['reserved_grams'];
    }
    view('admin/inventory', [
        'title'    => 'المخزون | ' . $product['name'],
        'product'  => $product,
        'inv'      => $inv,
        'reservedGrams' => $reservedGrams,
        'variants' => $variants,
        'moves'    => Inventory::movements($pdo, $pid, 30),
    ], 'admin');
}

function admin_inventory_adjust(): void
{
    Auth::require();
    csrf_check();
    $pid = (int)($_POST['product_id'] ?? 0);
    $vid = (int)($_POST['variant_id'] ?? 0);
    $sealed = (int)($_POST['sealed_units'] ?? 0);
    $looseG = weight_to_grams($_POST['loose_kg'] ?? '');
    $unitW = (int)($_POST['unit_weight_grams'] ?? 0);
    $note = trim((string)($_POST['note'] ?? ''));
    $product = db_product_by_id($pid);
    if (!$product) {
        flash('error', 'المنتج مش موجود.');
        redirect('/admin/products');
    }
    Inventory::adjust(Database::pdo(), $pid, $vid ?: null, $sealed, $looseG, $unitW > 0 ? $unitW : null, $note !== '' ? $note : 'تعديل من لوحة التحكم');
    flash('success', 'المخزون اتعدل واتسجل في الحركات.');
    redirect('/admin/inventory/' . $pid);
}

function admin_settings(): void
{
    Auth::require();
    $keys = ['shop_name', 'shop_name_en', 'tagline', 'phone', 'whatsapp', 'address', 'hours', 'announce', 'free_delivery_over', 'cod_note', 'instagram', 'facebook', 'points_per_10_egp', 'points_expiry_months'];
    $vals = [];
    foreach ($keys as $k) {
        $vals[$k] = setting($k, '');
    }
    view('admin/settings', ['title' => 'الإعدادات | ' . setting('shop_name'), 'vals' => $vals], 'admin');
}

function admin_settings_save(): void
{
    Auth::require();
    csrf_check();
    $keys = ['shop_name', 'shop_name_en', 'tagline', 'phone', 'whatsapp', 'address', 'hours', 'announce', 'free_delivery_over', 'cod_note', 'instagram', 'facebook'];
    foreach ($keys as $k) {
        if (array_key_exists($k, $_POST)) {
            setting_set($k, trim((string)$_POST[$k]));
        }
    }
    flash('success', 'الإعدادات اتحفظت.');
    redirect('/admin/settings');
}

function admin_password_save(): void
{
    Auth::require();
    csrf_check();
    $current = (string)($_POST['current_password'] ?? '');
    $new = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');
    $user = Auth::user();
    $st = Database::pdo()->prepare('SELECT password_hash FROM admin_users WHERE id = ?');
    $st->execute([$user['id']]);
    $hash = (string)$st->fetchColumn();
    if (!password_verify($current, $hash)) {
        flash('error', 'كلمة السر الحالية غلط.');
        redirect('/admin/settings');
    }
    if (strlen($new) < 8) {
        flash('error', 'كلمة السر الجديدة لازم ٨ حروف على الأقل.');
        redirect('/admin/settings');
    }
    if ($new !== $confirm) {
        flash('error', 'كلمة السر الجديدة والتأكيد مش زي بعض.');
        redirect('/admin/settings');
    }
    Database::pdo()->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?')
        ->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
    flash('success', 'كلمة السر اتغيرت.');
    redirect('/admin/settings');
}
