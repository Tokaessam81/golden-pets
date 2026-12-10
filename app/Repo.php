<?php
declare(strict_types=1);

function db_categories(bool $onlyActive = true): array
{
    $sql = 'SELECT * FROM categories' . ($onlyActive ? ' WHERE active = 1' : '') . ' ORDER BY sort, id';
    return Database::pdo()->query($sql)->fetchAll();
}

function db_category(string $slug): ?array
{
    $st = Database::pdo()->prepare('SELECT * FROM categories WHERE slug = ? AND active = 1');
    $st->execute([$slug]);
    return $st->fetch() ?: null;
}

/**
 * بحث وفلترة المنتجات.
 * $f: cat, q, sort, page, per, featured, in_stock
 */
function db_products(array $f = []): array
{
    $pdo = Database::pdo();
    $where = ['p.active = 1'];
    $args = [];
    if (!empty($f['cat'])) {
        $where[] = 'c.slug = ?';
        $args[] = $f['cat'];
    }
    if (!empty($f['q'])) {
        $words = preg_split('/\s+/u', trim((string)$f['q'])) ?: [];
        foreach (array_slice($words, 0, 4) as $w) {
            if ($w === '') {
                continue;
            }
            $where[] = '(p.name LIKE ? OR p.short_desc LIKE ? OR p.description LIKE ? OR p.sku LIKE ?)';
            $like = '%' . $w . '%';
            array_push($args, $like, $like, $like, $like);
        }
    }
    if (!empty($f['featured'])) {
        $where[] = 'p.featured = 1';
    }
    if (!empty($f['in_stock'])) {
        $where[] = 'p.stock > 0';
    }
    $sqlWhere = implode(' AND ', $where);
    $order = match ($f['sort'] ?? 'featured') {
        'price_asc'  => 'p.price ASC',
        'price_desc' => 'p.price DESC',
        'newest'     => 'p.id DESC',
        'rating'     => 'p.rating DESC, p.reviews_count DESC',
        'name'       => 'p.name ASC',
        default      => 'p.featured DESC, p.id ASC',
    };
    $per = max(1, min(48, (int)($f['per'] ?? 12)));
    $page = max(1, (int)($f['page'] ?? 1));
    $offset = ($page - 1) * $per;

    $countSql = "SELECT COUNT(*) FROM products p JOIN categories c ON c.id = p.category_id WHERE $sqlWhere";
    $st = $pdo->prepare($countSql);
    $st->execute($args);
    $total = (int)$st->fetchColumn();

    $sql = "SELECT p.*, c.name AS category_name, c.slug AS category_slug
            FROM products p JOIN categories c ON c.id = p.category_id
            WHERE $sqlWhere ORDER BY $order LIMIT $per OFFSET $offset";
    $st = $pdo->prepare($sql);
    $st->execute($args);
    return ['items' => $st->fetchAll(), 'total' => $total, 'page' => $page, 'per' => $per, 'pages' => max(1, (int)ceil($total / $per))];
}

function db_product(string $slug): ?array
{
    $st = Database::pdo()->prepare('SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM products p JOIN categories c ON c.id = p.category_id WHERE p.slug = ? AND p.active = 1');
    $st->execute([$slug]);
    return $st->fetch() ?: null;
}

function db_product_by_id(int $id): ?array
{
    $st = Database::pdo()->prepare('SELECT * FROM products WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function db_variants(int $productId): array
{
    $st = Database::pdo()->prepare('SELECT * FROM product_variants WHERE product_id = ? ORDER BY sort, id');
    $st->execute([$productId]);
    return $st->fetchAll();
}

function db_related(int $categoryId, int $excludeId, int $limit = 4): array
{
    $st = Database::pdo()->prepare('SELECT * FROM products WHERE category_id = ? AND id <> ? AND active = 1 ORDER BY featured DESC, id LIMIT ' . (int)$limit);
    $st->execute([$categoryId, $excludeId]);
    return $st->fetchAll();
}

function db_coupon(string $code): ?array
{
    $d = Offers::coupon($code);
    if (!$d) {
        return null;
    }
    return [
        'id'        => (int)$d['id'],
        'code'      => (string)$d['coupon_code'],
        'type'      => $d['value_type'] === 'percent' ? 'percent' : 'fixed',
        'value'     => (float)$d['value'],
        'min_total' => (float)$d['min_total'],
        'max_uses'  => (int)$d['max_uses'],
        'uses'      => (int)$d['uses'],
        'active'    => (int)$d['active'],
        'expires_at'=> $d['ends_at'],
    ];
}

/**
 * إنشاء الطلب: بيحسب الإجماليات بنفسه من الداتابيز (مش من الفورم)،
 * بينقص المخزون، وبيسجل الحالة الأولى.
 */
function db_create_order(array $in, array $items): array
{
    $pdo = Database::pdo();
    $pdo->beginTransaction();
    try {
        $subtotal = 0.0;
        $rows = [];
        foreach ($items as $it) {
            $price = (float)$it['price'];
            $qty = (int)$it['qty'];
            $line = round($price * $qty, 2);
            $subtotal += $line;
            $rows[] = $it + ['line_total' => $line];
        }
        $subtotal = round($subtotal, 2);
        $delivery = delivery_fee_for($in['governorate'], $subtotal);
        $coupon = null;
        $discount = 0.0;
        $code = strtoupper(trim((string)($in['coupon_code'] ?? '')));
        if ($code !== '') {
            $coupon = db_coupon($code);
            if ($coupon && $subtotal >= (float)$coupon['min_total']) {
                $discount = $coupon['type'] === 'percent'
                    ? round($subtotal * ((float)$coupon['value'] / 100), 2)
                    : min((float)$coupon['value'], $subtotal);
                $code = $coupon['code'];
            } else {
                $coupon = null;
                $code = '';
            }
        }
        if (!empty($in['auto_discount'])) {
            $discount = round($discount + min((float)$in['auto_discount'], max(0, $subtotal - $discount)), 2);
        }
        if (!empty($in['reward_discount'])) {
            $discount = round($discount + min((float)$in['reward_discount'], max(0, $subtotal - $discount)), 2);
        }
        $total = max(0, round($subtotal + $delivery - $discount, 2));
        $now = date('Y-m-d H:i:s');
        $orderCode = order_code();

        $ins = $pdo->prepare('INSERT INTO orders (code, customer_name, phone, phone_alt, governorate, city, address, notes, subtotal, delivery_fee, discount, total, coupon_code, payment_method, status, ip, created_at, updated_at, customer_id, address_id, address_label)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $ins->execute([
            $orderCode, $in['customer_name'], $in['phone'], $in['phone_alt'] ?? '', $in['governorate'], $in['city'],
            $in['address'], $in['notes'] ?? '', $subtotal, $delivery, $discount, $total, $code, 'cod', 'pending', client_ip(), $now, $now,
            $in['customer_id'] ?? null, $in['address_id'] ?? null, $in['address_label'] ?? '',
        ]);
        $orderId = (int)$pdo->lastInsertId();

        $iins = $pdo->prepare('INSERT INTO order_items (order_id, product_id, variant_id, name, variant_label, price, qty, line_total, image, sell_mode, weight_grams) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
        foreach ($rows as $r) {
            $iins->execute([$orderId, $r['id'], $r['variant_id'] ?? null, $r['name'], $r['variant'] ?? '', $r['price'], $r['qty'], $r['line_total'], $r['image'] ?? '', $r['mode'] ?? 'sealed', (int)($r['weight_grams'] ?? 0)]);
        }
        // الحجز ٢٤ ساعة — الخصم الفعلي بيحصل عند التأكيد
        Inventory::reserveOrder($pdo, $orderId);
        if ($coupon) {
            Offers::useCoupon((int)$coupon['id']);
        }
        $pdo->prepare('INSERT INTO order_history (order_id, status, note, created_at) VALUES (?,?,?,?)')
            ->execute([$orderId, 'pending', 'تم استلام الطلب', $now]);

        $pdo->commit();
        try {
            Messaging::orderStatus($orderId, 'pending');
        } catch (Throwable $e) {
            // الرسالة مش حرجة
        }
        return ['id' => $orderId, 'code' => $orderCode, 'subtotal' => $subtotal, 'delivery' => $delivery, 'discount' => $discount, 'total' => $total];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * يبني سطور سلة من طلب قديم (إعادة الطلب): بيحدد المتاح فعلًا،
 * وبيحوّل المقفول لمتاح من الشكاير والسايب لوزن متاح.
 */
function db_reorder_lines(int $orderId): array
{
    $pdo = Database::pdo();
    $st = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id');
    $st->execute([$orderId]);
    $out = [];
    foreach ($st->fetchAll() as $it) {
        $pid = (int)$it['product_id'];
        if ($pid <= 0) {
            continue;
        }
        $p = db_product_by_id($pid);
        if (!$p || (int)$p['active'] !== 1) {
            continue;
        }
        $inv = Inventory::row($pdo, $pid, $it['variant_id'] ? (int)$it['variant_id'] : null);
        $mode = (string)$it['sell_mode'] === 'loose' ? 'loose' : 'sealed';
        if ($mode === 'loose') {
            $want = (int)$it['weight_grams'];
            $have = Inventory::looseAvailable($inv);
            $grams = min($want, $have);
            $ppk = (float)$p['price_per_kg'];
            if ($grams <= 0 || $ppk <= 0) {
                continue;
            }
            $out[] = [
                'key' => Cart::key($pid, $it['variant_id'] ? (int)$it['variant_id'] : null, 'loose', $grams),
                'mode' => 'loose',
                'product_id' => $pid,
                'variant_id' => $it['variant_id'] ? (int)$it['variant_id'] : null,
                'qty' => 1,
                'weight_grams' => $grams,
                'price' => Inventory::gramsToMoney($grams, $ppk),
                'name' => $p['name'],
                'reduced' => $grams < $want,
            ];
            continue;
        }
        $want = max(1, (int)$it['qty']);
        $have = Inventory::sealedAvailable($inv);
        $qty = min($want, $have);
        if ($qty <= 0) {
            continue;
        }
        $out[] = [
            'key' => Cart::key($pid, $it['variant_id'] ? (int)$it['variant_id'] : null),
            'mode' => 'sealed',
            'product_id' => $pid,
            'variant_id' => $it['variant_id'] ? (int)$it['variant_id'] : null,
            'qty' => $qty,
            'weight_grams' => 0,
            'price' => (float)$it['price'],
            'name' => $p['name'],
            'reduced' => $qty < $want,
        ];
    }
    return $out;
}

function db_order_by_code(string $code): ?array
{
    $st = Database::pdo()->prepare('SELECT * FROM orders WHERE code = ?');
    $st->execute([trim($code)]);
    return $st->fetch() ?: null;
}

function db_order(int $id): ?array
{
    $st = Database::pdo()->prepare('SELECT * FROM orders WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function db_order_items(int $orderId): array
{
    $st = Database::pdo()->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id');
    $st->execute([$orderId]);
    return $st->fetchAll();
}

/** منتجات الأبسيل اللي الأدمن اختارها للسلة. */
function db_cart_suggestions(array $excludeIds = [], int $limit = 4): array
{
    $pdo = Database::pdo();
    $rows = $pdo->query('SELECT s.product_id FROM cart_suggestions s WHERE s.active = 1 ORDER BY s.sort ASC, s.id DESC LIMIT 20')->fetchAll(PDO::FETCH_COLUMN);
    $out = [];
    foreach ($rows as $pid) {
        $pid = (int)$pid;
        if (in_array($pid, $excludeIds, true)) {
            continue;
        }
        $p = db_product_by_id($pid);
        if (!$p || (int)$p['active'] !== 1) {
            continue;
        }
        $out[] = $p;
        if (count($out) >= $limit) {
            break;
        }
    }
    return $out;
}

function db_order_history(int $orderId): array
{
    $st = Database::pdo()->prepare('SELECT * FROM order_history WHERE order_id = ? ORDER BY id');
    $st->execute([$orderId]);
    return $st->fetchAll();
}

function db_orders(array $f = []): array
{
    $pdo = Database::pdo();
    $where = ['1=1'];
    $args = [];
    if (!empty($f['status']) && isset(statuses()[$f['status']])) {
        $where[] = 'status = ?';
        $args[] = $f['status'];
    }
    if (!empty($f['q'])) {
        $where[] = '(code LIKE ? OR phone LIKE ? OR customer_name LIKE ?)';
        $like = '%' . trim((string)$f['q']) . '%';
        array_push($args, $like, $like, $like);
    }
    $sqlWhere = implode(' AND ', $where);
    $per = max(1, min(100, (int)($f['per'] ?? 20)));
    $page = max(1, (int)($f['page'] ?? 1));
    $offset = ($page - 1) * $per;
    $st = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE $sqlWhere");
    $st->execute($args);
    $total = (int)$st->fetchColumn();
    $st = $pdo->prepare("SELECT * FROM orders WHERE $sqlWhere ORDER BY id DESC LIMIT $per OFFSET $offset");
    $st->execute($args);
    return ['items' => $st->fetchAll(), 'total' => $total, 'page' => $page, 'per' => $per, 'pages' => max(1, (int)ceil($total / $per))];
}

function db_set_status(int $orderId, string $status, string $note = ''): void
{
    if (!isset(statuses()[$status])) {
        return;
    }
    $pdo = Database::pdo();
    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE orders SET status = ?, updated_at = ? WHERE id = ?')
            ->execute([$status, date('Y-m-d H:i:s'), $orderId]);
        $pdo->prepare('INSERT INTO order_history (order_id, status, note, created_at) VALUES (?,?,?,?)')
            ->execute([$orderId, $status, mb_substr($note, 0, 200), date('Y-m-d H:i:s')]);
        if ($status === 'confirmed') {
            Inventory::commitOrder($pdo, $orderId);
            // نقاط الولاء بتتحسب مرة واحدة عند أول تأكيد
            $st = $pdo->prepare('SELECT customer_id FROM orders WHERE id = ?');
            $st->execute([$orderId]);
            $cid = (int)($st->fetchColumn() ?: 0);
            if ($cid > 0) {
                $chk = $pdo->prepare("SELECT COUNT(*) FROM points_ledger WHERE order_id = ? AND delta > 0");
                $chk->execute([$orderId]);
                if ((int)$chk->fetchColumn() === 0) {
                    $pts = Points::pointsForOrder($orderId);
                    if ($pts > 0) {
                        Points::earn($cid, $pts, 'نقاط طلب رقم ' . $orderId, $orderId);
                    }
                }
            }
        } elseif ($status === 'cancelled') {
            // فك الحجز للطلبات اللي لسه ما اتأكدتش، وإرجاع الكميات للطلبات اللي اتباعت فعلًا
            Inventory::releaseOrder($pdo, $orderId, 'إلغاء الطلب');
            Inventory::returnOrder($pdo, $orderId);
            $st = $pdo->prepare('SELECT customer_id FROM orders WHERE id = ?');
            $st->execute([$orderId]);
            $cid = (int)($st->fetchColumn() ?: 0);
            if ($cid > 0) {
                Points::reverseOrder($cid, $orderId);
            }
        }
        $pdo->commit();
        // رسالة الحالة: بعد الحفظ، وعشان أي مشكلة في الرسائل ما ترجعش الطلب
        try {
            Messaging::orderStatus($orderId, $status);
        } catch (Throwable $e) {
            // تسجيل الرسالة مش حرج
        }
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** هل الكميات المطلوبة متاحة في المخزون؟ يرجّع رسالة الخطأ أو null. */
function cart_stock_error(array $items): ?string
{
    $pdo = Database::pdo();
    foreach ($items as $it) {
        $inv = Inventory::row($pdo, (int)$it['id'], $it['variant_id'] ? (int)$it['variant_id'] : null);
        $name = (string)$it['name'];
        if (($it['mode'] ?? 'sealed') === 'loose') {
            $need = (int)$it['weight_grams'];
            if ($need <= 0) {
                return 'اختار وزن صحيح لـ ' . $name . '.';
            }
            if ($need > Inventory::looseAvailable($inv)) {
                return 'الوزن المطلوب من ' . $name . ' مش متاح. المتاح ' . format_grams(Inventory::looseAvailable($inv)) . ' بس.';
            }
        } else {
            $need = (int)$it['qty'];
            $free = Inventory::sealedAvailable($inv);
            if ($need > $free) {
                return 'الكمية المطلوبة من ' . $name . ' مش متاحة. المتاح ' . $free . ' بس.';
            }
        }
    }
    return null;
}

function db_stats(): array
{
    $pdo = Database::pdo();
    $today = date('Y-m-d');
    $month = date('Y-m');
    $one = fn(string $sql) => (float)$pdo->query($sql)->fetchColumn();
    $count = fn(string $sql) => (int)$pdo->query($sql)->fetchColumn();
    return [
        'orders_total'     => $count('SELECT COUNT(*) FROM orders'),
        'orders_today'     => $count("SELECT COUNT(*) FROM orders WHERE created_at LIKE '$today%'"),
        'orders_pending'   => $count("SELECT COUNT(*) FROM orders WHERE status = 'pending'"),
        'revenue_month'    => $one("SELECT COALESCE(SUM(total),0) FROM orders WHERE status IN ('confirmed','shipped','delivered') AND created_at LIKE '$month%'"),
        'revenue_total'    => $one("SELECT COALESCE(SUM(total),0) FROM orders WHERE status = 'delivered'"),
        'avg_order'        => $one("SELECT COALESCE(AVG(total),0) FROM orders WHERE status <> 'cancelled'"),
        'products'         => $count('SELECT COUNT(*) FROM products WHERE active = 1'),
        'low_stock'        => $count('SELECT COUNT(*) FROM products WHERE stock <= 5 AND active = 1'),
        'customers'        => $count('SELECT COUNT(DISTINCT phone) FROM orders'),
    ];
}

function db_top_products(int $limit = 5): array
{
    $sql = 'SELECT oi.name, SUM(oi.qty) AS sold, SUM(oi.line_total) AS revenue
            FROM order_items oi JOIN orders o ON o.id = oi.order_id
            WHERE o.status <> ? GROUP BY oi.name ORDER BY sold DESC LIMIT ' . (int)$limit;
    $st = Database::pdo()->prepare($sql);
    $st->execute(['cancelled']);
    return $st->fetchAll();
}

function db_customers(int $limit = 100): array
{
    $sql = 'SELECT customer_name, phone, COUNT(*) AS orders, SUM(total) AS spent, MAX(created_at) AS last_order
            FROM orders GROUP BY phone ORDER BY last_order DESC LIMIT ' . (int)$limit;
    return Database::pdo()->query($sql)->fetchAll();
}

function db_contact_save(string $name, string $phone, string $message): void
{
    Database::pdo()->prepare('INSERT INTO contact_messages (name, phone, message, created_at) VALUES (?,?,?,?)')
        ->execute([$name, $phone, mb_substr($message, 0, 2000), date('Y-m-d H:i:s')]);
}

/** أقسام الصفحة الرئيسية بترتيبها. */
function db_home_sections(bool $onlyActive = false): array
{
    $sql = 'SELECT * FROM homepage_sections' . ($onlyActive ? ' WHERE active = 1' : '') . ' ORDER BY sort ASC, id ASC';
    return Database::pdo()->query($sql)->fetchAll();
}

/** بانرات الصفحة الرئيسية. */
function db_banners(bool $onlyActive = false): array
{
    $sql = 'SELECT * FROM banners' . ($onlyActive ? ' WHERE active = 1' : '') . ' ORDER BY sort ASC, id ASC';
    return Database::pdo()->query($sql)->fetchAll();
}

function db_banner(int $id): ?array
{
    $st = Database::pdo()->prepare('SELECT * FROM banners WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

/** ترتيب قسم لفوق أو تحت (بدون سحب). */
function db_section_move(int $id, string $dir): void
{
    $pdo = Database::pdo();
    $rows = $pdo->query('SELECT id FROM homepage_sections ORDER BY sort ASC, id ASC')->fetchAll(PDO::FETCH_COLUMN);
    $idx = array_search($id, array_map('intval', $rows), true);
    if ($idx === false) {
        return;
    }
    $swap = $dir === 'up' ? $idx - 1 : $idx + 1;
    if ($swap < 0 || $swap >= count($rows)) {
        return;
    }
    $tmp = $rows[$idx];
    $rows[$idx] = $rows[$swap];
    $rows[$swap] = $tmp;
    $upd = $pdo->prepare('UPDATE homepage_sections SET sort = ? WHERE id = ?');
    foreach ($rows as $i => $rid) {
        $upd->execute([$i, (int)$rid]);
    }
}
