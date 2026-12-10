<?php
declare(strict_types=1);
/** إلغاء طلب مؤكد: المخزون يرجع والنقاط تتسحب. */
$dbFile = sys_get_temp_dir() . '/gp-cancel-' . getmypid() . '.sqlite';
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

$pdo->exec("INSERT INTO products (name, slug, category_id, price, stock, active, created_at) VALUES ('منتج إلغاء', 'cancel-p', 1, 200, 10, 1, '2026-01-01 00:00:00')");
$pid = (int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO inventory (product_id, variant_id, sealed_units, unit_weight_grams, loose_grams, reserved_grams, updated_at) VALUES ($pid,0,10,1,0,0,'2026-01-01 00:00:00')");
$cid = Customer::create('01111112222', 'عميل إلغاء', 'Password123');
$pdo->exec("UPDATE customers SET verified_at = '2026-01-01 00:00:00' WHERE id = $cid");

$order = db_create_order([
    'customer_name' => 'عميل إلغاء', 'phone' => '01111112222', 'governorate' => 'المنوفية',
    'city' => 'شبين الكوم', 'address' => 'شارع ١', 'customer_id' => $cid,
], [['id' => $pid, 'name' => 'منتج إلغاء', 'price' => 200, 'qty' => 2, 'mode' => 'sealed', 'weight_grams' => 0]]);
$oid = (int)$order['id'];
check('المخزون قبل التأكيد ١٠', 10, (int)$pdo->query("SELECT sealed_units FROM inventory WHERE product_id = $pid AND variant_id = 0")->fetchColumn());
check('محجوز ٢ بعد الطلب', 2, (int)$pdo->query("SELECT reserved_grams FROM inventory WHERE product_id = $pid AND variant_id = 0")->fetchColumn());
db_set_status($oid, 'confirmed');
check('المخزون ٨ بعد التأكيد', 8, (int)$pdo->query("SELECT sealed_units FROM inventory WHERE product_id = $pid AND variant_id = 0")->fetchColumn());
check('الحجز اتفك بعد التأكيد', 0, (int)$pdo->query("SELECT reserved_grams FROM inventory WHERE product_id = $pid AND variant_id = 0")->fetchColumn());
$pts = (int)$pdo->query("SELECT COALESCE(SUM(delta),0) FROM points_ledger WHERE order_id = $oid")->fetchColumn();
check('نقاط اتكسبت', 40, $pts);
check('الرصيد ٤٠', 40, Points::balance($cid));

db_set_status($oid, 'cancelled');
check('المخزون رجع ١٠ بعد الإلغاء', 10, (int)$pdo->query("SELECT sealed_units FROM inventory WHERE product_id = $pid AND variant_id = 0")->fetchColumn());
check('حركة مرتجع مسجلة', 1, (int)$pdo->query("SELECT COUNT(*) FROM stock_movements WHERE order_id = $oid AND kind = 'return'")->fetchColumn());
check('النقاط اتسحبت', 0, Points::balance($cid));
check('سطر سحب النقاط اتسجل', 1, (int)$pdo->query("SELECT COUNT(*) FROM points_ledger WHERE order_id = $oid AND delta < 0")->fetchColumn());
check('الحالة ملغي', 'cancelled', $pdo->query("SELECT status FROM orders WHERE id = $oid")->fetchColumn());
check('سجل الحالة فيه ٣ سطور', 3, (int)$pdo->query("SELECT COUNT(*) FROM order_history WHERE order_id = $oid")->fetchColumn());

// إلغاء تاني ما يزوّدش مخزون
db_set_status($oid, 'cancelled');
check('الإلغاء التاني ما بيرجعش مخزون زيادة', 10, (int)$pdo->query("SELECT sealed_units FROM inventory WHERE product_id = $pid AND variant_id = 0")->fetchColumn());

echo "== تنسيق الوزن ==";
check('٢٥٠ جرام', '250 جرام', format_grams(250));
check('٥٠٠ جرام', '500 جرام', format_grams(500));
check('١٠٠ جرام', '100 جرام', format_grams(100));
check('١ كجم', '1 كجم', format_grams(1000));
check('١.٥ كجم', '1.5 كجم', format_grams(1500));
check('٣ كجم', '3 كجم', format_grams(3000));

@unlink($dbFile);
echo "\n== النتيجة: $pass ناجح / $fail فاشل ==\n";
exit($fail > 0 ? 1 : 0);
