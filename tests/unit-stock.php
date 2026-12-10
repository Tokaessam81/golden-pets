<?php
declare(strict_types=1);
/**
 * اختبارات حساب المخزون بالوزن (بدون سيرفر).
 * التشغيل: php tests/unit-stock.php
 */
$dbFile = sys_get_temp_dir() . '/gp-stock-unit-' . getmypid() . '.sqlite';
@unlink($dbFile);
putenv('DB_SQLITE=' . $dbFile);

require __DIR__ . '/../app/bootstrap.php';

$pass = 0;
$fail = 0;
function check(string $name, $expected, $actual): void
{
    global $pass, $fail;
    if ($expected == $actual) {
        $pass++;
        echo "  ok   $name\n";
    } else {
        $fail++;
        echo "  FAIL $name → expected [" . var_export($expected, true) . '] got [' . var_export($actual, true) . "]\n";
    }
}

$pdo = Database::pdo();
$catId = (int)$pdo->query('SELECT id FROM categories LIMIT 1')->fetchColumn();
$pdo->prepare("INSERT INTO products (slug, name, category_id, price, old_price, stock, sku, short_desc, description, image, badge, featured, rating, reviews_count, active, created_at, sale_mode, unit_weight_grams, price_per_kg, min_weight_grams, weight_step_grams, preset_weights)
    VALUES ('test-weight','منتج اختبار الوزن',?,240,NULL,3,'TST-1','','','','',0,5,0,1,?,'both',10000,240,250,50,'250,500,1000,2000')")
    ->execute([$catId, date('Y-m-d H:i:s')]);
$pid = (int)$pdo->lastInsertId();
$pdo->prepare('INSERT INTO inventory (product_id, variant_id, sealed_units, unit_weight_grams, loose_grams, reserved_grams, updated_at) VALUES (?,0,3,10000,0,0,?)')
    ->execute([$pid, date('Y-m-d H:i:s')]);

echo "== الرصيد الابتدائي: ٣ شكاير × ١٠ كجم ==\n";
$inv = Inventory::row($pdo, $pid, null);
check('إجمالي ٣٠ كجم', 30000, Inventory::totalGrams($inv));
check('٣ شكاير متاحة', 3, Inventory::sealedAvailable($inv));
check('السايب المتاح ٣٠ كجم', 30000, Inventory::looseAvailable($inv));

echo "== بيع ٢ كجم سايب (بيفتح شيكارة) ==\n";
Inventory::sell($pdo, $pid, null, 'loose', 0, 2000, 'اختبار');
$inv = Inventory::row($pdo, $pid, null);
check('شكاير ٢', 2, (int)$inv['sealed_units']);
check('سايب ٨ كجم', 8000, (int)$inv['loose_grams']);
check('الإجمالي ٢٨ كجم', 28000, Inventory::totalGrams($inv));

echo "== بيع شيكارة مقفولة ==\n";
Inventory::sell($pdo, $pid, null, 'sealed', 1, 0, 'اختبار');
$inv = Inventory::row($pdo, $pid, null);
check('شكاير ١', 1, (int)$inv['sealed_units']);
check('سايب ٨ كجم زي ما هو', 8000, (int)$inv['loose_grams']);
check('الإجمالي ١٨ كجم', 18000, Inventory::totalGrams($inv));

echo "== بيع ٣ كجم سايب ==\n";
Inventory::sell($pdo, $pid, null, 'loose', 0, 3000, 'اختبار');
$inv = Inventory::row($pdo, $pid, null);
check('شكاير ١', 1, (int)$inv['sealed_units']);
check('سايب ٥ كجم', 5000, (int)$inv['loose_grams']);
check('الإجمالي ١٥ كجم', 15000, Inventory::totalGrams($inv));

echo "== الحجز ٢٤ ساعة: طلب بشيكارة ==\n";
$pdo->prepare("INSERT INTO orders (code, customer_name, phone, governorate, city, address, subtotal, delivery_fee, discount, total, coupon_code, payment_method, status, ip, created_at, updated_at) VALUES ('GP-TEST-1','عميل','01000000000','المنوفية','شبين','شارع',240,40,0,280,'','cod','pending','',?,?)")
    ->execute([date('Y-m-d H:i:s'), date('Y-m-d H:i:s')]);
$oid = (int)$pdo->lastInsertId();
$pdo->prepare("INSERT INTO order_items (order_id, product_id, variant_id, name, variant_label, price, qty, line_total, image, sell_mode, weight_grams) VALUES (?,?,NULL,'منتج اختبار الوزن','',240,1,240,'','sealed',0)")
    ->execute([$oid, $pid]);
Inventory::reserveOrder($pdo, $oid);
$inv = Inventory::row($pdo, $pid, null);
check('محجوز ١٠ كجم', 10000, (int)$inv['reserved_grams']);
check('الشكاير المقفولة اتقفلت (٠ متاح)', 0, Inventory::sealedAvailable($inv));
check('السايب لسه متاح ٥ كجم', 5000, Inventory::looseAvailable($inv));

echo "== تأكيد الطلب: الخصم الفعلي ==\n";
db_set_status($oid, 'confirmed', 'اختبار');
$inv = Inventory::row($pdo, $pid, null);
check('شكاير ٠', 0, (int)$inv['sealed_units']);
check('السايب زي ما هو ٥ كجم', 5000, (int)$inv['loose_grams']);
check('الحجز اتفك', 0, (int)$inv['reserved_grams']);
check('الإجمالي ٥ كجم', 5000, Inventory::totalGrams($inv));

echo "== طلب تاني بالوزن وحجز ثم إلغاء ==\n";
$pdo->prepare("INSERT INTO orders (code, customer_name, phone, governorate, city, address, subtotal, delivery_fee, discount, total, coupon_code, payment_method, status, ip, created_at, updated_at) VALUES ('GP-TEST-2','عميل','01000000000','المنوفية','شبين','شارع',480,40,0,520,'','cod','pending','',?,?)")
    ->execute([date('Y-m-d H:i:s'), date('Y-m-d H:i:s')]);
$oid2 = (int)$pdo->lastInsertId();
$pdo->prepare("INSERT INTO order_items (order_id, product_id, variant_id, name, variant_label, price, qty, line_total, image, sell_mode, weight_grams) VALUES (?,?,NULL,'منتج اختبار الوزن','',480,1,480,'','loose',2000)")
    ->execute([$oid2, $pid]);
Inventory::reserveOrder($pdo, $oid2);
check('الحجز ٢ كجم', 2000, (int)Inventory::row($pdo, $pid, null)['reserved_grams']);
check('المتاح بعد الحجز ٣ كجم', 3000, Inventory::looseAvailable(Inventory::row($pdo, $pid, null)));
db_set_status($oid2, 'cancelled', 'اختبار');
$inv = Inventory::row($pdo, $pid, null);
check('الحجز رجع', 0, (int)$inv['reserved_grams']);
check('السايب لسه ٥ كجم', 5000, (int)$inv['loose_grams']);

echo "== السعر التلقائي ==\n";
check('١.٥ كجم × ٢٤٠ = ٣٦٠', 360.0, Inventory::gramsToMoney(1500, 240.0));
check('٢٥٠ جرام × ٢٤٠ = ٦٠', 60.0, Inventory::gramsToMoney(250, 240.0));

echo "== الحركات مسجلة ==\n";
$kinds = array_column(Inventory::movements($pdo, $pid, 50), 'kind');
foreach (['sale_loose', 'sale_sealed', 'reserve', 'release'] as $k) {
    check("حركة $k", true, in_array($k, $kinds, true));
}

@unlink($dbFile);
echo "\n== النتيجة: $pass ناجح / $fail فاشل ==\n";
exit($fail > 0 ? 1 : 0);
