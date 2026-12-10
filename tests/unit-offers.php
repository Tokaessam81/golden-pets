<?php
declare(strict_types=1);
/** اختبارات محرك العروض والخصومات. التشغيل: php tests/unit-offers.php */
$dbFile = sys_get_temp_dir() . '/gp-offers-unit-' . getmypid() . '.sqlite';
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
$pdo->exec("INSERT INTO categories (name, slug) VALUES ('كلاب', 'dogs-t'), ('قطط', 'cats-t')");
$catDog = (int)$pdo->lastInsertId() - 1;
$catCat = $catDog + 1;
$pdo->exec("INSERT INTO products (name, slug, category_id, price, stock, active, created_at) VALUES ('منتج أ', 'of-a', $catDog, 1000, 50, 1, '2026-01-01 00:00:00')");
$pa = (int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO products (name, slug, category_id, price, stock, active, created_at) VALUES ('منتج ب', 'of-b', $catCat, 500, 50, 1, '2026-01-01 00:00:00')");
$pb = (int)$pdo->lastInsertId();
$items = [
    ['id' => $pa, 'category_id' => $catDog, 'total' => 1000.0],
    ['id' => $pb, 'category_id' => $catCat, 'total' => 500.0],
];
$sub = 1500.0;
$cid = Customer::create('01111111111', 'عميل عروض', 'Password123');
$cust = Customer::byId($cid);

echo "== ترحيل الكوبونات القديمة ==\n";
$legacy = $pdo->query("SELECT * FROM discounts WHERE coupon_code = 'WELCOME10'")->fetch();
check('كوبون WELCOME10 اترحّل للمحرك', true, $legacy !== false);
check('نوعه نسبة', 'percent', $legacy['value_type'] ?? '');
check('قيمته ١٠', 10.0, (float)($legacy['value'] ?? 0));
check('db_coupon بيلاقيه', true, db_coupon('WELCOME10') !== null);
check('كود غلط مرفوض', null, db_coupon('NOPE404'));

echo "== خصم منتج + خصم سلة ==\n";
$r = Offers::save(['title' => 'خصم ٢٠٪ على منتج أ', 'type' => 'product', 'value_type' => 'percent', 'value' => 20, 'active' => 1, 'targets' => [$pa]]);
check('العرض اتحفظ', true, $r['ok']);
$offerProduct = $r['id'];
$o = Offers::forCart($items, $sub, null, null);
check('الخصم ٢٠٠', 200.0, $o['total']);
check('سطر واحد', 1, count($o['lines']));
check('عنوان السطر صح', 'خصم ٢٠٪ على منتج أ', $o['lines'][0]['title']);

$r2 = Offers::save(['title' => 'خصم ٥٠ جنيه', 'type' => 'cart_total', 'value_type' => 'fixed', 'value' => 50, 'active' => 1]);
$o = Offers::forCart($items, $sub, null, null);
check('الأكبر بس اللي بيتطبق (٢٠٠)', 200.0, $o['total']);

echo "== التجميع ==\n";
$r3 = Offers::save(['title' => '١٠٪ إضافي', 'type' => 'cart_total', 'value_type' => 'percent', 'value' => 10, 'active' => 1, 'stackable' => 1]);
$o = Offers::forCart($items, $sub, null, null);
check('٢٠٠ + ١٥٠ = ٣٥٠', 350.0, $o['total']);
check('سطرين', 2, count($o['lines']));
Offers::delete($r3['id']);
$o = Offers::forCart($items, $sub, null, null);
check('بعد حذف القابل للتجميع رجع ٢٠٠', 200.0, $o['total']);

echo "== حد أدنى وتصنيف ==\n";
$r4 = Offers::save(['title' => 'خصم تصنيف القطط', 'type' => 'category', 'value_type' => 'percent', 'value' => 30, 'active' => 1, 'targets' => [$catCat]]);
$o = Offers::forCart($items, $sub, null, null);
check('٣٠٪ من ٥٠٠ = ١٥٠ مش أكبر من ٢٠٠', 200.0, $o['total']);
Offers::delete($offerProduct);
$o = Offers::forCart($items, $sub, null, null);
check('بعد حذف عرض المنتج بقى ١٥٠', 150.0, $o['total']);
Offers::delete($r4['id']);
Offers::delete($r2['id']);
$r5 = Offers::save(['title' => 'خصم ١٠٠ على ٢٠٠٠', 'type' => 'cart_total', 'value_type' => 'fixed', 'value' => 100, 'min_total' => 2000, 'active' => 1]);
$o = Offers::forCart($items, $sub, null, null);
check('الحد الأدنى بيمنع التطبيق', 0.0, $o['total']);
Offers::delete($r5['id']);

echo "== أول طلب ==\n";
$r6 = Offers::save(['title' => 'خصم أول طلب', 'type' => 'first_order', 'value_type' => 'percent', 'value' => 15, 'active' => 1]);
check('الضيف ما بياخدش عرض أول طلب', 0.0, Offers::forCart($items, $sub, null, null)['total']);
check('العميل الجديد بياخده', 225.0, Offers::forCart($items, $sub, $cust, null)['total']);
check('isFirstOrder للعميل الجديد', true, Offers::isFirstOrder($cust));
$oid = (int)db_create_order([
    'customer_name' => 'عميل عروض', 'phone' => '01111111111', 'governorate' => 'المنوفية',
    'city' => 'شبين الكوم', 'address' => 'شارع الجيش ١٢', 'customer_id' => $cid,
], [['id' => $pb, 'name' => 'منتج ب', 'price' => 500, 'qty' => 1, 'mode' => 'sealed', 'weight_grams' => 0]])['id'];
check('بعد طلب معلق لسه أول طلب', true, Offers::isFirstOrder($cust));
db_set_status($oid, 'confirmed');
check('بعد التأكيد مش أول طلب', false, Offers::isFirstOrder($cust));
check('العميل ما بقاش بياخد العرض', 0.0, Offers::forCart($items, $sub, Customer::byId($cid), null)['total']);
Offers::delete($r6['id']);

echo "== الكوبون ==\n";
$o = Offers::forCart($items, $sub, null, 'WELCOME10');
check('كوبون ١٠٪ = ١٥٠', 150.0, $o['total']);
check('السطر نوعه كوبون', 'coupon', $o['lines'][0]['kind']);
check('الكود في السطر', 'WELCOME10', $o['lines'][0]['code']);
$couponId = (int)$pdo->query("SELECT id FROM discounts WHERE coupon_code = 'WELCOME10'")->fetchColumn();
Offers::useCoupon($couponId);
check('الاستخدام اتسجل', 1, (int)$pdo->query("SELECT uses FROM discounts WHERE coupon_code = 'WELCOME10'")->fetchColumn());
$pdo->exec("UPDATE discounts SET max_uses = 1 WHERE coupon_code = 'WELCOME10'");
check('بعد الحد الأقصى الكوبون مرفوض', null, db_coupon('WELCOME10'));
check('والسلة ما بتخصمش بيه', 0.0, Offers::forCart($items, $sub, null, 'WELCOME10')['total']);
$pdo->exec("UPDATE discounts SET max_uses = 0, active = 0 WHERE coupon_code = 'WELCOME10'");
check('الكوبون المقفول مرفوض', null, db_coupon('WELCOME10'));

echo "== المدة والشارات ==\n";
$r7 = Offers::save(['title' => 'عرض منتهي', 'type' => 'cart_total', 'value_type' => 'percent', 'value' => 50, 'active' => 1, 'starts_at' => '2020-01-01 00:00:00', 'ends_at' => '2020-02-01 00:00:00']);
check('العرض المنتهي مش بيتطبق', 0.0, Offers::forCart($items, $sub, null, null)['total']);
Offers::delete($r7['id']);
$r8 = Offers::save(['title' => 'عرض لسه ما بدأش', 'type' => 'cart_total', 'value_type' => 'percent', 'value' => 50, 'active' => 1, 'starts_at' => '2030-01-01 00:00:00']);
check('العرض اللي لسه ما بدأش مش بيتطبق', 0.0, Offers::forCart($items, $sub, null, null)['total']);
Offers::delete($r8['id']);
$r9 = Offers::save(['title' => 'خصم ٢٥٪ منتج', 'type' => 'product', 'value_type' => 'percent', 'value' => 25, 'active' => 1, 'targets' => [$pa]]);
$badges = Offers::badges(null);
check('شارة المنتج ٢٥٪', 25.0, (float)($badges[$pa]['percent'] ?? 0));
check('منتج تاني من غير شارة', false, isset($badges[$pb]));
Offers::delete($r9['id']);

echo "== تحقق المدخلات ==\n";
check('عرض من غير اسم مرفوض', false, Offers::save(['title' => '', 'type' => 'cart_total', 'value' => 10])['ok']);
check('قيمة صفر مرفوضة', false, Offers::save(['title' => 'صفر', 'type' => 'cart_total', 'value' => 0])['ok']);
check('نسبة فوق ١٠٠ مرفوضة', false, Offers::save(['title' => 'غلط', 'type' => 'cart_total', 'value_type' => 'percent', 'value' => 120])['ok']);
check('كود مكرر مرفوض', false, Offers::save(['title' => 'مكرر', 'type' => 'cart_total', 'value' => 5, 'coupon_code' => 'WELCOME10'])['ok']);

@unlink($dbFile);
echo "\n== النتيجة: $pass ناجح / $fail فاشل ==\n";
exit($fail > 0 ? 1 : 0);
