<?php
declare(strict_types=1);
/** اختبارات الرسائل والموافقات. التشغيل: php tests/unit-messaging.php */
$dbFile = sys_get_temp_dir() . '/gp-msg-unit-' . getmypid() . '.sqlite';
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

echo "== القوالب ==";
check('قالب التأكيد موجود', true, Messaging::template('order_confirmed') !== null);
check('قالب مش موجود', null, Messaging::template('nope'));
$body = Messaging::render('أهلًا {name}، طلبك {code} بـ {total} من {shop}', ['name' => 'توقة', 'code' => 'GP-1', 'total' => '٥٠٠ ج.م']);
check('المتغيرات اتستبدلت', 'أهلًا توقة، طلبك GP-1 بـ ٥٠٠ ج.م من جولدن بيتس', $body);
check('متغير مش موجود بيتشال', 'مرحبا جولدن بيتس', Messaging::render('مرحبا {unknown} {shop}', []));
check('٧٠ حرف = جزء واحد', 1, Messaging::parts(str_repeat('ا', 70)));
check('٧١ حرف = جزئين', 2, Messaging::parts(str_repeat('ا', 71)));
check('١٤٠ حرف = جزئين', 2, Messaging::parts(str_repeat('ا', 140)));
check('نص فاضي = صفر', 0, Messaging::parts(''));
Messaging::saveTemplate('order_confirmed', 'جولدن بيتس: طلبك {code} اتأكد يا {name}.');
check('تعديل القالب اتحفظ', 'جولدن بيتس: طلبك {code} اتأكد يا {name}.', Messaging::template('order_confirmed')['body']);
Messaging::saveTemplate('order_confirmed', 'جولدن بيتس: طلبك {code} اتأكد يا {name}.', 0);
check('القالب المقفول مش بيتقرأ', null, Messaging::template('order_confirmed'));
Messaging::saveTemplate('order_confirmed', 'جولدن بيتس: طلبك {code} اتأكد يا {name}.', 1);

echo "== رسائل الطلبات ==";
$pdo->exec("INSERT INTO products (name, slug, category_id, price, stock, active, created_at) VALUES ('منتج رسائل', 'msg-p', 1, 100, 20, 1, '2026-01-01 00:00:00')");
$pid = (int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO inventory (product_id, variant_id, sealed_units, unit_weight_grams, loose_grams, reserved_grams, updated_at) VALUES ($pid,0,20,0,0,0,'2026-01-01 00:00:00')");
$o = db_create_order([
    'customer_name' => 'توقة', 'phone' => '01025293240', 'governorate' => 'المنوفية',
    'city' => 'شبين الكوم', 'address' => 'شارع الجيش ١٢ الدور الأول',
], [['id' => $pid, 'name' => 'منتج رسائل', 'price' => 100, 'qty' => 2, 'mode' => 'sealed', 'weight_grams' => 0]]);
$oid = (int)$o['id'];
$row = $pdo->query("SELECT * FROM sms_log WHERE tkey = 'order_pending' ORDER BY id DESC LIMIT 1")->fetch();
check('رسالة الطلب الجديد اتسجلت', true, $row !== false);
check('الرقم صح', '01025293240', $row['phone'] ?? '');
check('الكود في النص', true, str_contains((string)($row['body'] ?? ''), (string)$o['code']));
check('الحالة pending', 'pending', $row['status'] ?? '');
check('النوع معاملات', 'transactional', $row['kind'] ?? '');
check('مرتبطة بالطلب', $oid, (int)($row['order_id'] ?? 0));
db_set_status($oid, 'confirmed');
$conf = $pdo->query("SELECT * FROM sms_log WHERE tkey = 'order_confirmed' ORDER BY id DESC LIMIT 1")->fetch();
check('رسالة التأكيد اتسجلت', true, $conf !== false);
check('اسم العميل في التأكيد', true, str_contains((string)($conf['body'] ?? ''), 'توقة'));
db_set_status($oid, 'shipped');
check('رسالة الشحن اتسجلت', 1, (int)$pdo->query("SELECT COUNT(*) FROM sms_log WHERE tkey = 'order_shipped'")->fetchColumn());
db_set_status($oid, 'cancelled');
check('رسالة الإلغاء اتسجلت', 1, (int)$pdo->query("SELECT COUNT(*) FROM sms_log WHERE tkey = 'order_cancelled'")->fetchColumn());
Messaging::markSent((int)$conf['id']);
check('علّم كمرسل', 'sent', $pdo->query('SELECT status FROM sms_log WHERE id = ' . (int)$conf['id'])->fetchColumn());

echo "== الموافقات ==";
$c1 = Customer::create('01111111111', 'عميل موافق', 'Password123');
$c2 = Customer::create('01222222222', 'عميل رافض', 'Password123');
check('بدون موافقة مفيش تسويق', false, Consent::canSendMarketing($c1));
Consent::grant($c1, '01111111111', 'checkout', 1);
check('بعد الموافقة مسموح', true, Consent::canSendMarketing($c1));
check('التاريخ مصدره checkout', 'checkout', Consent::state($c1)['source']);
Consent::grant($c1, '01111111111', 'account', 0);
check('الإلغاء بيمنع', false, Consent::canSendMarketing($c1));
check('آخر صف هو الحاكم', 'account', Consent::state($c1)['source']);
Consent::grant($c1, '01111111111', 'account', 1);
check('الرجوع للموافقة', true, Consent::canSendMarketing($c1));
check('عميل مش مسجل مرفوض', false, Consent::canSendMarketing(0));

$before = (int)$pdo->query("SELECT COUNT(*) FROM sms_log WHERE kind = 'marketing'")->fetchColumn();
$res = Messaging::marketing('عرض خاص يا {name}', [['id' => $c1, 'name' => 'عميل موافق', 'phone' => '01111111111'], ['id' => $c2, 'name' => 'عميل رافض', 'phone' => '01222222222']]);
check('اتبعتت لعميل واحد', 1, $res['sent']);
check('اتخطى عميل واحد', 1, $res['skipped']);
check('سطر تسويق واحد اتسجل', $before + 1, (int)$pdo->query("SELECT COUNT(*) FROM sms_log WHERE kind = 'marketing'")->fetchColumn());
$mk = $pdo->query("SELECT * FROM sms_log WHERE kind = 'marketing' ORDER BY id DESC LIMIT 1")->fetch();
check('الاسم في الرسالة', true, str_contains((string)$mk['body'], 'عميل موافق'));
check('مفيش رسالة للرافض', 0, (int)$pdo->query("SELECT COUNT(*) FROM sms_log WHERE phone = '01222222222'")->fetchColumn());

echo "== رابط الإلغاء ==";
$t = Consent::token($c1);
check('التوكن ثابت', $t, Consent::token($c1));
check('التوكن بيلاقي العميل', $c1, (int)(Consent::byToken($t)['id'] ?? 0));
check('توكن غلط مرفوض', null, Consent::byToken('xxxx'));
Consent::grant($c1, '01111111111', 'unsubscribe', 0);
check('الإلغاء من الرابط بيوقف التسويق', false, Consent::canSendMarketing($c1));
check('عدد الملغيين', 1, Consent::optedOutCount());

echo "== الأدوار ==";
check('أدوار اللوحة', 3, count(Auth::ROLES));
$pdo->exec("INSERT INTO admin_users (username, password_hash, display_name, role, created_at) VALUES ('viewer1', 'x', 'مشاهدة', 'viewer', '2026-01-01 00:00:00')");
check('دور المشاهدة مسجل', 'viewer', $pdo->query("SELECT role FROM admin_users WHERE username = 'viewer1'")->fetchColumn());
check('المالك الافتراضي', 'owner', $pdo->query("SELECT role FROM admin_users WHERE username = 'admin'")->fetchColumn());

@unlink($dbFile);
echo "\n== النتيجة: $pass ناجح / $fail فاشل ==\n";
exit($fail > 0 ? 1 : 0);
