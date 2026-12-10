<?php
declare(strict_types=1);
/** اختبارات OTP وحدودها وإعادة الطلب. التشغيل: php tests/unit-account.php */
$dbFile = sys_get_temp_dir() . '/gp-account-unit-' . getmypid() . '.sqlite';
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
$phone = '01025293240';

echo "== إنشاء كود والتحقق ==\n";
$r = Otp::request($phone, 'register');
check('الكود اتطلب', true, $r['ok']);
check('اتسجل في الطابور', 1, (int)$pdo->query("SELECT COUNT(*) FROM otp_outbox WHERE status='pending'")->fetchColumn());
$code = (string)$pdo->query('SELECT code_text FROM otp_outbox ORDER BY id DESC LIMIT 1')->fetchColumn();
check('الكود ٦ أرقام', 6, strlen($code));
check('كود غلط مرفوض', false, Otp::verify($phone, 'register', '000000' === $code ? '111111' : '000000')['ok']);
check('محاولة فاشلة اتسجلت', 1, (int)$pdo->query('SELECT attempts FROM otp_codes ORDER BY id DESC LIMIT 1')->fetchColumn());
check('الكود الصح بيعدي', true, Otp::verify($phone, 'register', $code)['ok']);
check('الكود مايتستخدمش مرتين', false, Otp::verify($phone, 'register', $code)['ok']);

echo "== حد المحاولات (٥) ==\n";
$r2 = Otp::request($phone, 'reset');
$code2 = (string)$pdo->query('SELECT code_text FROM otp_outbox ORDER BY id DESC LIMIT 1')->fetchColumn();
$wrong = $code2 === '123456' ? '654321' : '123456';
for ($i = 0; $i < 5; $i++) { Otp::verify($phone, 'reset', $wrong); }
check('عدد المحاولات ٥', 5, (int)$pdo->query('SELECT attempts FROM otp_codes ORDER BY id DESC LIMIT 1')->fetchColumn());
check('بعد ٥ محاولات الكود الصح مرفوض', false, Otp::verify($phone, 'reset', $code2)['ok']);

echo "== حد الإرسال (٣ في ١٥ دقيقة) ==\n";
$third = Otp::request($phone, 'register');
check('التالت بيعدي', true, $third['ok']);
$fourth = Otp::request($phone, 'register');
check('الرابع مرفوض', false, $fourth['ok']);
check('رسالة الحد واضحة', true, str_contains((string)$fourth['error'], 'ربع ساعة'));

echo "== إعادة توليد كود من اللوحة ==\n";
$newCode = Otp::regenerate((int)$third['otp_id']);
check('كود جديد اتولد', 6, strlen((string)$newCode));
check('الكود الجديد شغال', true, Otp::verify($phone, 'register', (string)$newCode)['ok']);

echo "== إعادة الطلب: بيحط المتاح بس ==\n";
$catId = (int)$pdo->query('SELECT id FROM categories LIMIT 1')->fetchColumn();
$pdo->prepare("INSERT INTO products (slug,name,category_id,price,stock,sku,short_desc,description,image,badge,featured,rating,reviews_count,active,created_at) VALUES ('rt-1','منتج إعادة',?,100,2,'RT-1','','','','',0,5,0,1,?)")
    ->execute([$catId, date('Y-m-d H:i:s')]);
$p1 = (int)$pdo->lastInsertId();
$pdo->prepare("INSERT INTO products (slug,name,category_id,price,stock,sku,short_desc,description,image,badge,featured,rating,reviews_count,active,created_at) VALUES ('rt-2','منتج خلص',?,100,0,'RT-2','','','','',0,5,0,1,?)")
    ->execute([$catId, date('Y-m-d H:i:s')]);
$p2 = (int)$pdo->lastInsertId();
$pdo->prepare("INSERT INTO orders (code,customer_name,phone,governorate,city,address,subtotal,delivery_fee,discount,total,coupon_code,payment_method,status,ip,created_at,updated_at) VALUES ('GP-RT-1','عميل','01000000000','المنوفية','شبين','شارع',300,40,0,340,'','cod','delivered','',?,?)")
    ->execute([date('Y-m-d H:i:s'), date('Y-m-d H:i:s')]);
$oid = (int)$pdo->lastInsertId();
$pdo->prepare("INSERT INTO order_items (order_id,product_id,name,price,qty,line_total,sell_mode,weight_grams) VALUES (?,?,?,100,5,500,'sealed',0)")->execute([$oid, $p1, 'منتج إعادة']);
$pdo->prepare("INSERT INTO order_items (order_id,product_id,name,price,qty,line_total,sell_mode,weight_grams) VALUES (?,?,?,100,1,100,'sealed',0)")->execute([$oid, $p2, 'منتج خلص']);
$lines = db_reorder_lines($oid);
check('سطر واحد بس اتضاف', 1, count($lines));
check('الكمية اتقلت للمتاح', 2, (int)$lines[0]['qty']);
check('معلم إنها اتقلت', true, (bool)$lines[0]['reduced']);

echo "== عناوين العميل ==\n";
$cid = Customer::create('01111111111', 'عميل تجربة', 'Password123');
$aid = Customer::saveAddress($cid, ['label' => 'البيت', 'receiver' => 'عميل', 'phone' => '01111111111', 'governorate' => 'المنوفية', 'city' => 'شبين الكوم', 'address' => 'شارع الجيش ١٢', 'notes' => '']);
check('العنوان اتحفظ', 1, count(Customer::addresses($cid)));
check('أول عنوان بقى أساسي', 1, (int)Customer::addresses($cid)[0]['is_default']);
check('عنوان عميل تاني ممنوع', null, Customer::address($aid, 999999));

@unlink($dbFile);
echo "\n== النتيجة: $pass ناجح / $fail فاشل ==\n";
exit($fail > 0 ? 1 : 0);
