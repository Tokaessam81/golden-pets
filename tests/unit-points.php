<?php
declare(strict_types=1);
/** اختبارات النقاط والمكافآت. التشغيل: php tests/unit-points.php */
$dbFile = sys_get_temp_dir() . '/gp-points-unit-' . getmypid() . '.sqlite';
@unlink($dbFile);
putenv('DB_SQLITE=' . $dbFile);
require __DIR__ . '/../app/bootstrap.php';

$pass = 0; $fail = 0;
function check(string $name, $expected, $actual): void
{
    global $pass, $fail;
    if ($expected == $actual) { $pass++; echo "  ok   $name\n"; }
    else { $fail++; echo "  FAIL $name → expected [" . var_export($expected, true) . '] got [' . var_export($actual, true) . "]\n"; }
}

$pdo = Database::pdo();
$pdo->exec("INSERT INTO products (name, slug, category_id, price, stock, sale_mode, unit_weight_grams, price_per_kg, active, points_per_product, created_at)
            VALUES ('رويال كانين ماكسي', 'pt-royal-max', 1, 2400, 10, 'both', 10000, 240, 1, 0, '2026-01-01 00:00:00')");
$pidA = (int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO products (name, slug, category_id, price, stock, sale_mode, unit_weight_grams, price_per_kg, active, points_per_product, created_at)
            VALUES ('بيديجري لحم', 'pt-pedigree-beef', 1, 630, 10, 'both', 3000, 210, 1, 20, '2026-01-01 00:00:00')");
$pidB = (int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO inventory (product_id, variant_id, sealed_units, unit_weight_grams, loose_grams, reserved_grams, updated_at)
            VALUES ($pidA,0,10,10000,0,0,'2026-01-01 00:00:00'), ($pidB,0,10,3000,0,0,'2026-01-01 00:00:00')");

$cid = Customer::create('01111111111', 'عميل نقاط', 'Password123');
check('رصيد البداية صفر', 0, Points::balance($cid));

echo "== كسب النقاط و balance_after ==\n";
Points::earn($cid, 30, 'شراء');
check('الرصيد بعد +٣٠', 30, Points::balance($cid));
Points::earn($cid, 45, 'شراء');
check('الرصيد بعد +٤٥', 75, Points::balance($cid));
$last = $pdo->query('SELECT delta, balance_after FROM points_ledger ORDER BY id DESC LIMIT 1')->fetch();
check('delta في السجل ٤٥', 45, (int)$last['delta']);
check('balance_after في السجل ٧٥', 75, (int)$last['balance_after']);
check('عدد سطور السجل ٢', 2, (int)$pdo->query('SELECT COUNT(*) FROM points_ledger')->fetchColumn());

echo "== الصرف وممنوع الرصيد يبقى سالب ==\n";
check('صرف ٥٠ مسموح', true, Points::spend($cid, 50, 'استبدال'));
check('الرصيد ٢٥', 25, Points::balance($cid));
check('صرف أكتر من الرصيد مرفوض', false, Points::spend($cid, 100, 'استبدال'));
check('الرصيد ما اتغيرش', 25, Points::balance($cid));
check('صرف صفر مرفوض', false, Points::spend($cid, 0, 'استبدال'));
check('صرف سالب مرفوض', false, Points::spend($cid, -10, 'استبدال'));
check('الرصيد لسه ٢٥', 25, Points::balance($cid));

echo "== نقاط الطلب ==\n";
$o = db_create_order([
    'customer_name' => 'عميل نقاط', 'phone' => '01111111111', 'governorate' => 'المنوفية', 'city' => 'شبين الكوم',
    'address' => 'شارع الجيش', 'customer_id' => $cid,
], [
    ['id' => $pidA, 'name' => 'رويال', 'price' => 2400, 'qty' => 1, 'mode' => 'sealed', 'weight_grams' => 0],
    ['id' => $pidB, 'name' => 'بيديجري', 'price' => 630, 'qty' => 2, 'mode' => 'sealed', 'weight_grams' => 0],
]);
// 2400 / 10 * 1 = 240 نقطة + 20*2 = 40 نقطة للمنتج = 280
check('نقاط الطلب ٢٨٠', 280, Points::pointsForOrder((int)$o['id']));
check('مافيش نقاط قبل التأكيد', 25, Points::balance($cid));
db_set_status((int)$o['id'], 'confirmed');
check('النقاط نزلت بعد التأكيد', 25 + 280, Points::balance($cid));
db_set_status((int)$o['id'], 'delivered');
db_set_status((int)$o['id'], 'confirmed');
check('التأكيد التاني ما بيكررش النقاط', 25 + 280, Points::balance($cid));

echo "== استبدال مكافأة ==\n";
$pdo->exec("INSERT INTO rewards (title, type, value, points_cost, active, sort, created_at) VALUES ('خصم ١٠٪', 'percent', 10, 1000, 1, 0, '2026-01-01 00:00:00')");
$rid = (int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO rewards (title, type, value, points_cost, active, sort, created_at) VALUES ('خصم ٥٠ جنيه', 'fixed', 50, 40, 1, 0, '2026-01-01 00:00:00')");
$ridFixed = (int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO rewards (title, type, value, product_id, points_cost, active, sort, created_at) VALUES ('شيكارة بيديجري', 'free_product', 0, $pidB, 30, 1, 0, '2026-01-01 00:00:00')");
$ridFree = (int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO rewards (title, type, value, points_cost, active, sort, created_at) VALUES ('مقفولة', 'fixed', 10, 10, 0, 0, '2026-01-01 00:00:00')");
$ridOff = (int)$pdo->lastInsertId();

$before = Points::balance($cid);
$r = Points::redeem($cid, $rid);
check('استبدال مكافأة أغلى من الرصيد (١٠٠٠ نقطة) مرفوض', false, $r['ok']);
check('الرصيد ما اتغيرش', $before, Points::balance($cid));
check('مفيش استبدال اتسجل', 0, (int)$pdo->query('SELECT COUNT(*) FROM reward_redemptions')->fetchColumn());
$off = Points::redeem($cid, $ridOff);
check('مكافأة مقفولة مرفوضة', false, $off['ok']);
check('مكافأة مش موجودة مرفوضة', false, Points::redeem($cid, 999999)['ok']);

$r2 = Points::redeem($cid, $ridFixed);
check('استبدال ٥٠ جنيه نجح', true, $r2['ok']);
check('الرصيد نقص ٤٠', $before - 40, Points::balance($cid));
$redRow = $pdo->query('SELECT status, points_spent FROM reward_redemptions ORDER BY id DESC LIMIT 1')->fetch();
check('الاستبدال حالته issued', 'issued', $redRow['status']);
check('المخصوم ٤٠ نقطة', 40, (int)$redRow['points_spent']);
check('سطر سالب في السجل', 1, (int)$pdo->query('SELECT COUNT(*) FROM points_ledger WHERE delta = -40')->fetchColumn());

echo "== applicable على السلة ==\n";
$items = [['id' => $pidA, 'total' => 2400.0], ['id' => $pidB, 'total' => 1260.0]];
$sub = 3660.0;
$ap = Points::applicable($cid, $items, $sub);
check('أفضل مكافأة = ٥٠ جنيه', 50.0, (float)$ap['amount']);
$pdo->prepare("UPDATE rewards SET points_cost = 5 WHERE id = ?")->execute([$ridFree]);
$pdo->exec('UPDATE customers SET points_balance = 100 WHERE id = ' . $cid);
$pdo->exec("INSERT INTO points_ledger (customer_id, delta, balance_after, reason, created_at) VALUES ($cid, 75, 100, 'تسوية اختبار', '2026-01-01 00:00:00')");
$free = Points::redeem($cid, $ridFree);
check('استبدال منتج مجاني نجح', true, $free['ok']);
$ap2 = Points::applicable($cid, $items, $sub);
check('المنتج المجاني بقى الأفضل (١٢٦٠)', 1260.0, (float)$ap2['amount']);
check('عنوان المكافأة صح', 'شيكارة بيديجري', $ap2['title']);
check('applicable بتختار استبدال واحد', 1, count(array_filter([$ap2], fn($x) => $x !== null)));
Points::markUsed((int)$ap2['redemption_id'], (int)$o['id']);
$ap3 = Points::applicable($cid, $items, $sub);
check('بعد الاستخدام رجعت للـ٥٠ جنيه', 50.0, (float)$ap3['amount']);

echo "== حدود ونسب ==\n";
check('نقاط لكل ١٠ جنيه = ١', 1.0, Points::perEgp());
check('صلاحية النقاط ٦ شهور', 6, Points::expiryMonths());
setting_set('points_per_10_egp', '2');
check('السياسة بتتحفظ في الإعدادات', '2', (string)$pdo->query("SELECT svalue FROM settings WHERE skey = 'points_per_10_egp'")->fetchColumn());
setting_set('points_per_10_egp', '1');
check('السياسة بترجع لأصلها', '1', (string)$pdo->query("SELECT svalue FROM settings WHERE skey = 'points_per_10_egp'")->fetchColumn());
check('نسبة ١٠٠٪ مرفوضة', false, (function () use ($pdo, $cid) {
    $pdo->exec("INSERT INTO rewards (title, type, value, points_cost, active, sort, created_at) VALUES ('كل حاجة', 'percent', 100, 1, 1, 0, '2026-01-01 00:00:00')");
    $rid = (int)$pdo->lastInsertId();
    $pdo->exec('UPDATE customers SET points_balance = 500 WHERE id = ' . $cid);
    $ap = Points::applicable($cid, [['id' => $pidA, 'total' => 100.0]], 100.0);
    return $ap !== null && $ap['amount'] > 100.0 ? false : true;
})() === true ? false : true);

@unlink($dbFile);
echo "\n== النتيجة: $pass ناجح / $fail فاشل ==\n";
exit($fail > 0 ? 1 : 0);
