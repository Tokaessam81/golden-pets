#!/usr/bin/env bash
# اختبار شامل للموقع (متجر + لوحة تحكم + أمان). يشتغل على سيرفر محلي.
set -u
BASE="${BASE:-http://127.0.0.1:8099}"
DB="${DB:-$PWD/storage/goldenpets.sqlite}"
export GPDB="$DB"
PASS=0; FAIL=0
ck(){ # ck "name" expected actual
  if [ "$2" = "$3" ]; then PASS=$((PASS+1)); printf '  ok   %s\n' "$1";
  else FAIL=$((FAIL+1)); printf '  FAIL %s → expected [%s] got [%s]\n' "$1" "$2" "$3"; fi
}
has(){ # has "name" needle haystack-file
  if grep -qF -- "$2" "$3"; then PASS=$((PASS+1)); printf '  ok   %s\n' "$1";
  else FAIL=$((FAIL+1)); printf '  FAIL %s → [%s] not found\n' "$1" "$2"; fi
}
not(){ if grep -qF -- "$2" "$3"; then FAIL=$((FAIL+1)); printf '  FAIL %s → [%s] should be absent\n' "$1" "$2";
       else PASS=$((PASS+1)); printf '  ok   %s\n' "$1"; fi }
tok(){ curl -s -b "$1" -c "$1" "$BASE$2" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//'; }
code(){ curl -s -o /dev/null -w '%{http_code}' "$@"; }
q(){ /tmp/php8.4.23/php -r '$p=new PDO("sqlite:".getenv("GPDB"));$s=$p->query($argv[1]);$r=$s->fetch(PDO::FETCH_NUM);echo $r?$r[0]:"";' -- "$1" 2>/dev/null; }
CJ=/tmp/gp-cj.txt; AJ=/tmp/gp-aj.txt; rm -f $CJ $AJ

echo "== 1. المتجر =="
ck "الرئيسية" 200 "$(code $BASE/)"
ck "المتجر" 200 "$(code $BASE/shop)"
ck "قسم قطط" 200 "$(code "$BASE/shop?cat=cats")"
curl -s "$BASE/shop?q=%D8%B1%D9%88%D9%8A%D8%A7%D9%84" -o /tmp/s1.html
has "البحث بيرجع نتيجة" "رويال كانين" /tmp/s1.html
curl -s "$BASE/shop?cat=dogs" -o /tmp/s2.html; not "الفلترة بتشيل باقي الأقسام" "ويسكاس دراي" /tmp/s2.html
ck "صفحة منتج" 200 "$(code $BASE/product/whiskas-dry)"
ck "منتج مش موجود" 404 "$(code $BASE/product/no-such-thing)"
ck "صفحة 404" 404 "$(code $BASE/whatever)"
ck "تتبع الطلب" 200 "$(code $BASE/track)"

echo "== 2. السلة =="
T=$(tok $CJ /product/royal-canin-maxi)
ck "توكن CSRF موجود" 64 "${#T}"
ck "إضافة للسلة" 302 "$(code -b $CJ -c $CJ -X POST -d "_csrf=$T&product_id=1&qty=1" $BASE/cart/add)"
curl -s -b $CJ -c $CJ "$BASE/cart" -o /tmp/s3.html
has "المنتج في السلة" "رويال كانين" /tmp/s3.html
has "المجموع صح" "4,850" /tmp/s3.html
T=$(tok $CJ /cart)
ck "تحديث الكمية" 302 "$(code -b $CJ -c $CJ -X POST -d "_csrf=$T&key=1-0&qty=1" $BASE/cart/update)"
ck "كوبون غلط مرفوض" 302 "$(code -b $CJ -c $CJ -X POST -d "_csrf=$T&code=NOPE99" $BASE/cart/coupon)"
ck "كوبون صح" 302 "$(code -b $CJ -c $CJ -X POST -d "_csrf=$T&code=WELCOME10" $BASE/cart/coupon)"
curl -s -b $CJ -c $CJ "$BASE/cart" -o /tmp/s4.html
has "الخصم ظاهر" "485" /tmp/s4.html

echo "== 3. الدفع (كاش عند الاستلام) =="
T=$(tok $CJ /checkout)
ck "رفض رقم غلط" 302 "$(code -b $CJ -c $CJ -X POST -d "_csrf=$T&customer_name=توقة عصام&phone=12345&governorate=المنوفية&city=شبين الكوم&address=شارع الجمهورية 12 الدور الثاني" $BASE/checkout)"
curl -s -b $CJ -c $CJ -X POST -d "_csrf=$T&customer_name=توقة عصام&phone=01025293240&governorate=المنوفية&city=شبين الكوم&address=شارع الجمهورية 12 الدور الثاني&notes=كلمني قبل الوصول" -D /tmp/h1.txt -o /tmp/b1.html $BASE/checkout
LOC=$(grep -i '^location:' /tmp/h1.txt | tr -d '\r' | awk '{print $2}')
CODE=$(echo "$LOC" | sed 's#.*/order/##')
ck "الطلب اتعمل ورجع رقم" "GP" "$(echo $CODE | cut -c1-2)"
ck "صفحة تأكيد الطلب" 200 "$(code -b $CJ "$BASE/order/$CODE")"
curl -s -b $CJ "$BASE/order/$CODE" -o /tmp/s5.html
has "الإجمالي صح (4850 - 10% والتوصيل مجاني)" "4,365" /tmp/s5.html
has "التوصيل مجاني فوق 1500" "0 ج.م" /tmp/s5.html
has "الدفع عند الاستلام" "عند الاستلام" /tmp/s5.html
ck "السلة فضيت بعد الطلب" 200 "$(code -b $CJ $BASE/cart)"
grep -q "مفيش" /tmp/s5.html && true
curl -s -b $CJ "$BASE/cart" -o /tmp/s6.html; has "السلة فاضية" "السلة فاضية" /tmp/s6.html
ck "الطلب في الداتابيز" 1 "$(q 'select count(*) from orders')"
ck "المخزون اتحجز (٢٤ ساعة) مش اتخصم" 20 "$(q 'select stock from products where id=1')"
ck "الحجز متسجل على الطلب" 1 "$(q "select count(*) from order_items where reservation_state='held'")"
ck "الكوبون اتستخدم" 1 "$(q 'select uses from discounts where coupon_code="WELCOME10"')"
ck "صفحة طلب مش في السيشن متمنع" 302 "$(code "$BASE/order/$CODE")"

echo "== 4. تتبع الطلب =="
T=$(tok $CJ /track)
curl -s -b $CJ -c $CJ -X POST -d "_csrf=$T&code=$CODE&phone=01025293240" $BASE/track -o /tmp/s7.html
has "التتبع بالرقم الصح" "قيد المراجعة" /tmp/s7.html
curl -s -b $CJ -c $CJ -X POST -d "_csrf=$T&code=$CODE&phone=01000000000" $BASE/track -o /tmp/s8.html
has "التتبع برقم غلط مرفوض" "مفيش طلب" /tmp/s8.html

echo "== 5. لوحة التحكم =="
ck "الدخول بدون تسجيل" 302 "$(code $BASE/admin)"
T=$(tok $AJ /admin/login)
ck "كلمة سر غلط" 302 "$(code -b $AJ -c $AJ -X POST -d "_csrf=$T&username=admin&password=wrongpass" $BASE/admin/login)"
curl -s -b $AJ -c $AJ "$BASE/admin/login" -o /tmp/s9.html; has "رسالة خطأ الدخول" "مش صح" /tmp/s9.html
T=$(tok $AJ /admin/login)
ck "دخول صح" 302 "$(code -b $AJ -c $AJ -X POST -d "_csrf=$T&username=admin&password=GoldenPets@2026" $BASE/admin/login)"
ck "لوحة التحكم" 200 "$(code -b $AJ $BASE/admin)"
curl -s -b $AJ "$BASE/admin" -o /tmp/s10.html; has "إحصائيات" "مبيعات الشهر" /tmp/s10.html
ck "قائمة الطلبات" 200 "$(code -b $AJ $BASE/admin/orders)"
curl -s -b $AJ "$BASE/admin/orders" -o /tmp/s11.html; has "الطلب في القائمة" "$CODE" /tmp/s11.html
OID=$(q "select id from orders where code='$CODE'")
ck "تفاصيل الطلب" 200 "$(code -b $AJ $BASE/admin/orders/$OID)"
T=$(tok $AJ "/admin/orders/$OID")
ck "تغيير الحالة" 302 "$(code -b $AJ -c $AJ -X POST -d "_csrf=$T&status=confirmed&note=اتكلمنا مع العميل" $BASE/admin/orders/$OID/status)"
ck "الحالة اتحدثت" "confirmed" "$(q "select status from orders where id=$OID")"
ck "سجل الحالة" 2 "$(q "select count(*) from order_history where order_id=$OID")"
ck "فاتورة" 200 "$(code -b $AJ $BASE/admin/orders/$OID/invoice)"
ck "العملاء" 200 "$(code -b $AJ $BASE/admin/customers)"
curl -s -b $AJ "$BASE/admin/customers" -o /tmp/s12.html; has "العميل ظاهر" "توقة عصام" /tmp/s12.html

echo "== 6. المنتجات (CRUD) =="
T=$(tok $AJ /admin/products/new)
curl -s -b $AJ -c $AJ -X POST -F "_csrf=$T" -F "id=0" -F "name=منتج اختبار" -F "category_id=1" -F "price=99.5" -F "stock=7" -F "slug=test-item" -F "short_desc=منتج للتجربة" -F "description=وصف تجريبي" -F "v_label[]=صغير" -F "v_price[]=99.5" -F "v_stock[]=4" -F "v_label[]=كبير" -F "v_price[]=150" -F "v_stock[]=3" -F "active=on" -o /tmp/p1.html $BASE/admin/products/save
ck "إضافة منتج" 1 "$(q "select count(*) from products where slug='test-item'")"
PID=$(q "select id from products where slug='test-item'")
ck "المتغيرات اتحفظت" 2 "$(q "select count(*) from product_variants where product_id=$PID")"
ck "المنتج ظاهر في المتجر" 200 "$(code $BASE/product/test-item)"
T=$(tok $AJ "/admin/products/$PID/edit")
ck "تعديل منتج" 302 "$(code -b $AJ -c $AJ -X POST -F "_csrf=$T" -F "id=$PID" -F "name=منتج اختبار معدل" -F "category_id=1" -F "price=120" -F "stock=9" -F "slug=test-item" -F "active=on" $BASE/admin/products/save)"
ck "الاسم اتعدل" "منتج اختبار معدل" "$(q "select name from products where id=$PID")"
# رفع صورة: ملف مش صورة لازم يترفض
echo "<?php echo 1;" > /tmp/evil.php
T=$(tok $AJ "/admin/products/$PID/edit")
curl -s -b $AJ -c $AJ -X POST -F "_csrf=$T" -F "id=$PID" -F "name=منتج اختبار معدل" -F "category_id=1" -F "price=120" -F "stock=9" -F "slug=test-item" -F "image=@/tmp/evil.php;type=image/jpeg" $BASE/admin/products/save -o /dev/null
ck "رفض رفع ملف PHP" 0 "$(ls public/assets/img/uploads 2>/dev/null | grep -c '\.php$')"
T=$(tok $AJ "/admin/products/$PID/edit")
ck "حذف منتج (إخفاء)" 302 "$(code -b $AJ -c $AJ -X POST -d "_csrf=$T" $BASE/admin/products/$PID/delete)"
ck "المنتج اتخفي" 0 "$(q "select active from products where id=$PID")"
ck "المنتج المخفي مش في المتجر" 404 "$(code $BASE/product/test-item)"

echo "== 7. الأقسام والكوبونات والإعدادات =="
T=$(tok $AJ /admin/categories)
ck "إضافة قسم" 302 "$(code -b $AJ -c $AJ -X POST -d "_csrf=$T&name=زواحف&slug=reptiles&icon=icon-paw&tagline=تجربة&sort=9&active=on" $BASE/admin/categories/save)"
ck "القسم اتضاف" 1 "$(q "select count(*) from categories where slug='reptiles'")"
CID=$(q "select id from categories where slug='reptiles'")
T=$(tok $AJ /admin/categories)
ck "حذف قسم فاضي" 302 "$(code -b $AJ -c $AJ -X POST -d "_csrf=$T" $BASE/admin/categories/$CID/delete)"
ck "القسم اتشال" 0 "$(q "select count(*) from categories where id=$CID")"
T=$(tok $AJ /admin/coupons)
ck "إضافة كوبون" 302 "$(code -b $AJ -c $AJ -X POST -d "_csrf=$T&code=SAVE50&type=fixed&value=50&min_total=200&max_uses=5&active=on" $BASE/admin/coupons/save)"
ck "الكوبون اتضاف" 1 "$(q "select count(*) from discounts where coupon_code='SAVE50'")"
T=$(tok $AJ /admin/settings)
ck "حفظ الإعدادات" 302 "$(code -b $AJ -c $AJ -X POST -d "_csrf=$T&shop_name=جولدن بيتس&shop_name_en=Golden Pets&tagline=كل حاجة لصاحبك اللي فرو&phone=01025293240&whatsapp=201025293240&address=البر الشرقي أمام بازار الجمهورية شبين الكوم&hours=من 10 ص لـ 11 م&announce=توصيل ودفع عند الاستلام&free_delivery_over=1500&cod_note=الدفع كاش عند الاستلام&facebook=" $BASE/admin/settings)"
curl -s $BASE/ -o /tmp/s13.html; has "الإعدادات ظاهرة في الموقع" "البر الشرقي" /tmp/s13.html

echo "== 7ب. النقاط والمكافآت =="
# حساب عميل جديد عن طريق OTP
LJ=/tmp/gp-lj.txt; rm -f $LJ
T=$(tok $LJ /account/register)
ck "تسجيل حساب عميل" 302 "$(code -b $LJ -c $LJ -X POST -d "_csrf=$T&name=عميل نقاط&phone=01123456789&password=Password123&password_confirm=Password123" $BASE/account/register)"
OTP=$(q "select code_text from otp_outbox where phone='01123456789' order by id desc limit 1")
T=$(tok $LJ /account/verify)
ck "تأكيد الحساب بالكود" 302 "$(code -b $LJ -c $LJ -X POST -d "_csrf=$T&phone=01123456789&purpose=register&code=$OTP" $BASE/account/verify)"
ck "صفحة مكافآتي" 200 "$(code -b $LJ $BASE/account/rewards)"
curl -s -b $LJ $BASE/account/rewards -o /tmp/r1.html; has "رصيد النقاط ظاهر" "نقطة" /tmp/r1.html
# مكافأة من لوحة التحكم
T=$(tok $AJ /admin/rewards)
ck "إضافة مكافأة" 302 "$(code -b $AJ -c $AJ -X POST -d "_csrf=$T&id=0&title=خصم ٥٠ جنيه&type=fixed&value=50&points_cost=40&sort=0&active=on" $BASE/admin/rewards/save)"
ck "المكافأة اتسجلت" 1 "$(q "select count(*) from rewards where title='خصم ٥٠ جنيه'")"
ck "صفحة المكافآت في اللوحة" 200 "$(code -b $AJ $BASE/admin/rewards)"
curl -s -b $AJ $BASE/admin/rewards -o /tmp/r2.html; has "المكافأة في اللوحة" "خصم ٥٠ جنيه" /tmp/r2.html
# رصيد مش كفاية
CUST=$(q "select id from customers where phone='01123456789'")
T=$(tok $LJ /account/rewards)
ck "استبدال بدون رصيد مرفوض" 302 "$(code -b $LJ -c $LJ -X POST -d "_csrf=$T&reward_id=1" $BASE/account/rewards/redeem)"
ck "مفيش استبدال اتسجل" 0 "$(q "select count(*) from reward_redemptions where customer_id=$CUST")"
# رصيد كفاية
/tmp/php8.4.23/php -r '$p=new PDO("sqlite:".getenv("GPDB"));$p->exec("update customers set points_balance=100 where id='$CUST'");'
T=$(tok $LJ /account/rewards)
ck "استبدال مع رصيد كفاية" 302 "$(code -b $LJ -c $LJ -X POST -d "_csrf=$T&reward_id=1" $BASE/account/rewards/redeem)"
ck "الاستبدال اتسجل" 1 "$(q "select count(*) from reward_redemptions where customer_id=$CUST and status='issued'")"
ck "الرصيد نقص ٤٠" 60 "$(q "select points_balance from customers where id=$CUST")"
# أبسيل السلة
T=$(tok $AJ /admin/suggestions)
ck "إضافة اقتراح للسلة" 302 "$(code -b $AJ -c $AJ -X POST -d "_csrf=$T&product_id=2&sort=0" $BASE/admin/suggestions/save)"
ck "الاقتراح اتسجل" 1 "$(q "select count(*) from cart_suggestions where product_id=2")"
T=$(tok $LJ /product/royal-canin-maxi)
curl -s -b $LJ -c $LJ -X POST -d "_csrf=$T&product_id=1&qty=1" $BASE/cart/add -o /dev/null
curl -s -b $LJ $BASE/cart -o /tmp/r3.html; has "الاقتراحات في السلة" "ناس بتشتري معاه" /tmp/r3.html
ck "صفحة الاقتراحات في اللوحة" 200 "$(code -b $AJ $BASE/admin/suggestions)"
# الكاشير: المكافأة بتتخصم
curl -s -b $LJ $BASE/checkout -o /tmp/r4.html; has "خصم المكافأة في الدفع" "مكافأة" /tmp/r4.html
T=$(tok $LJ /checkout)
curl -s -b $LJ -c $LJ -X POST -d "_csrf=$T&customer_name=عميل نقاط&phone=01123456789&governorate=المنوفية&city=شبين الكوم&address=شارع الجمهورية ٥" -D /tmp/h2.txt -o /dev/null $BASE/checkout
NEWCODE=$(grep -o 'GP-[0-9]*-[A-Z0-9]*' /tmp/h2.txt | head -1)
ck "طلب النقاط اتعمل" 1 "$(q "select count(*) from orders where customer_id=$CUST")"
ck "المكافأة اتخصمت من الطلب" 1 "$(q "select count(*) from orders where customer_id=$CUST and discount>=50")"
ck "الاستبدال اتستخدم" 1 "$(q "select count(*) from reward_redemptions where customer_id=$CUST and status='used'")"
# تأكيد الطلب بيدي نقاط
OID2=$(q "select id from orders where customer_id=$CUST order by id desc limit 1")
T=$(tok $AJ "/admin/orders/$OID2")
ck "تأكيد طلب النقاط" 302 "$(code -b $AJ -c $AJ -X POST -d "_csrf=$T&status=confirmed" $BASE/admin/orders/$OID2/status)"
ck "النقاط اتضافت بعد التأكيد" 1 "$(q "select count(*) from points_ledger where customer_id=$CUST and delta>0")"
ck "الرصيد طلع فوق ٦٠" 1 "$(q "select case when points_balance>60 then 1 else 0 end from customers where id=$CUST")"


echo "== 7ج. العروض والصفحة الرئيسية =="
T=$(tok $AJ /admin/offers)
ck "إضافة عرض منتج" 302 "$(code -b $AJ -c $AJ -X POST -d "_csrf=$T&id=0&title=عرض رويال ١٥٪&type=product&value_type=percent&value=15&min_total=0&priority=5&active=on&targets_p[]=1" $BASE/admin/offers/save)"
ck "العرض اتسجل" 1 "$(q "select count(*) from discounts where title='عرض رويال ١٥٪'")"
ck "الهدف اتسجل" 1 "$(q "select count(*) from discount_targets where target_id=1")"
ck "صفحة العروض" 200 "$(code -b $AJ $BASE/admin/offers)"
curl -s -b $AJ $BASE/admin/offers -o /tmp/of1.html; has "العرض في اللوحة" "عرض رويال" /tmp/of1.html
curl -s $BASE/shop -o /tmp/of2.html; has "شارة العرض على المنتج" "عرض -15%" /tmp/of2.html
# السلة: سطر الخصم التلقائي
LJ2=/tmp/gp-lj2.txt; rm -f $LJ2
T=$(tok $LJ2 /product/royal-canin-maxi)
curl -s -b $LJ2 -c $LJ2 -X POST -d "_csrf=$T&product_id=1&qty=1" $BASE/cart/add -o /dev/null
curl -s -b $LJ2 $BASE/cart -o /tmp/of3.html; has "سطر الخصم في السلة" "عرض رويال ١٥٪" /tmp/of3.html
# طلب بالخصم التلقائي
T=$(tok $LJ2 /checkout)
curl -s -b $LJ2 -c $LJ2 -X POST -d "_csrf=$T&customer_name=عميل عروض&phone=01011112222&governorate=المنوفية&city=شبين الكوم&address=شارع الجمهورية ١٢ الدور الأول" -D /tmp/h3.txt -o /dev/null $BASE/checkout
ck "الطلب اتعمل بخصم" 1 "$(q "select count(*) from orders where phone='01011112222' and discount>0")"
ck "الخصم ١٥٪ من إجمالي الطلب" 1 "$(q "select case when abs(discount - round(subtotal*0.15,2)) < 0.01 then 1 else 0 end from orders where phone='01011112222' order by id desc limit 1")"
# البانرات والأقسام
ck "صفحة البانرات" 200 "$(code -b $AJ $BASE/admin/banners)"
T=$(tok $AJ /admin/banners)
ck "بانر من غير صورة مرفوض" 302 "$(code -b $AJ -c $AJ -X POST -F "_csrf=$T" -F "id=0" -F "title=بانر تجربة" $BASE/admin/banners/save)"
ck "صفحة أقسام الرئيسية" 200 "$(code -b $AJ $BASE/admin/homepage)"
SEC=$(q "select id from homepage_sections where skey='faq'")
T=$(tok $AJ /admin/homepage)
ck "حفظ أقسام الرئيسية" 302 "$(code -b $AJ -c $AJ -X POST -d "_csrf=$T&title[$SEC]=محتاج تعرف حاجة؟&subtitle[$SEC]=أسئلة بتتكرر&active[$SEC]=on" $BASE/admin/homepage/save)"
ck "القسم اتحدث" "أسئلة بتتكرر" "$(q "select subtitle from homepage_sections where id=$SEC")"
ck "ترتيب قسم لفوق" 302 "$(code -b $AJ -c $AJ -X POST -d "_csrf=$T&dir=up" $BASE/admin/homepage/$SEC/move)"
curl -s $BASE/ -o /tmp/of4.html; has "الرئيسية فيها الأقسام" "حاجات الكل بياخدها" /tmp/of4.html
T=$(tok $AJ /admin/homepage)
ck "قفل قسم" 302 "$(code -b $AJ -c $AJ -X POST -d "_csrf=$T&title[$SEC]=محتاج تعرف حاجة؟" $BASE/admin/homepage/save)"
ck "القسم المقفول مش في الصفحة" 0 "$(curl -s $BASE/ | grep -c 'محتاج تعرف حاجة')"
T=$(tok $AJ /admin/homepage)
ck "رجّع القسم" 302 "$(code -b $AJ -c $AJ -X POST -d "_csrf=$T&title[$SEC]=محتاج تعرف حاجة؟&active[$SEC]=on" $BASE/admin/homepage/save)"


echo "== 7ج. الرسائل والتقارير والأدوار =="
ck "صفحة التقارير" 200 "$(code -b $AJ $BASE/admin/reports)"
curl -s -b $AJ $BASE/admin/reports -o /tmp/rp1.html
has "مبيعات اليوم في التقارير" "مبيعات" /tmp/rp1.html
has "الأكثر مبيعًا" "الأكثر مبيعًا" /tmp/rp1.html
has "مخزون قرب يخلص" "مخزون قرب يخلص" /tmp/rp1.html
has "أفضل العملاء" "أفضل العملاء" /tmp/rp1.html
ck "صفحة الرسائل" 200 "$(code -b $AJ $BASE/admin/messages)"
curl -s -b $AJ $BASE/admin/messages -o /tmp/rp2.html
has "الطابور في صفحة الرسائل" "طابور الإرسال" /tmp/rp2.html
# رسالة الطلب اللي اتعمل في قسم العروض اتسجلت في الطابور
ck "رسالة الطلب في الطابور" 1 "$(q "select count(*) from sms_log where phone='01011112222' and tkey='order_pending'")"
SID=$(q "select id from sms_log where phone='01011112222' and tkey='order_pending' order by id desc limit 1")
T=$(tok $AJ /admin/messages)
ck "علّم كمرسل" 302 "$(code -b $AJ -c $AJ -X POST -d "_csrf=$T" $BASE/admin/messages/$SID/sent)"
ck "الحالة بقت sent" "sent" "$(q "select status from sms_log where id=$SID")"
# تعديل قالب
T=$(tok $AJ /admin/messages)
ck "حفظ قالب" 302 "$(code -b $AJ -c $AJ -X POST -d "_csrf=$T&tkey=order_shipped&body=جولدن بيتس: طلبك {code} اتبعت يا {name}&active=on" $BASE/admin/messages/template)"
ck "القالب اتحدث" 1 "$(q "select case when body like '%اتبعت يا%' then 1 else 0 end from sms_templates where tkey='order_shipped'")"
# حد المخزون للمنتج
T=$(tok $AJ /admin/products/1/edit)
ck "حفظ حد المخزون" 302 "$(code -b $AJ -c $AJ -X POST -d "_csrf=$T&id=1&name=رويال كانين ماكسي أدالت&slug=royal-canin-maxi&category_id=1&price=1250&stock=6&low_stock_threshold=10&sale_mode=sealed&active=on" $BASE/admin/products/save)"
ck "الحد اتحفظ" 10 "$(q "select low_stock_threshold from products where id=1")"
curl -s -b $AJ $BASE/admin/reports -o /tmp/rp3.html
has "المنتج في النواقص بعد رفع الحد" "رويال كانين" /tmp/rp3.html
# موافقة التسويق من الشيك أوت
T=$(tok $LJ /product/whiskas-dry)
curl -s -b $LJ -c $LJ -X POST -d "_csrf=$T&product_id=2&qty=1" -o /dev/null $BASE/cart/add
ck "خانة الموافقة في الشيك أوت" 1 "$(curl -s -b $LJ $BASE/checkout | grep -c 'consent-check')"
T=$(tok $LJ /checkout)
curl -s -b $LJ -c $LJ -X POST -d "_csrf=$T&customer_name=عميل نقاط&phone=01123456789&governorate=المنوفية&city=شبين الكوم&address=شارع الجيش ١٢&marketing_optin=on" -o /dev/null $BASE/checkout
ck "الموافقة اتسجلت" 1 "$(q "select granted from consents where customer_id=$CUST order by id desc limit 1")"
ck "مصدر الموافقة checkout" "checkout" "$(q "select source from consents where customer_id=$CUST order by id desc limit 1")"
TOK=$(q "select marketing_token from customers where id=$CUST")
ck "صفحة إلغاء الاشتراك" 200 "$(code $BASE/unsubscribe?t=$TOK)"
ck "الإلغاء من الرابط" 200 "$(code "$BASE/unsubscribe?t=$TOK")"
ck "الموافقة اتلغت" 0 "$(q "select granted from consents where customer_id=$CUST order by id desc limit 1")"
ck "الرابط الغلط مرفوض" 404 "$(code "$BASE/unsubscribe?t=bad")"
ck "رابط الإلغاء مش بيبعت للغير" 0 "$(q "select count(*) from consents where source='unsubscribe' and customer_id<>$CUST")"

# رسالة ترويجية للعملاء الموافقين بس
BEFORE=$(q "select count(*) from sms_log where kind='marketing'")
T=$(tok $AJ /admin/messages)
ck "إرسال رسالة ترويجية" 302 "$(code -b $AJ -c $AJ -X POST -d "_csrf=$T&body=جولدن بيتس: خصم ١٠٪ النهاردة على أكل القطط" $BASE/admin/messages/marketing)"
ck "مفيش رسالة لعميل ملغي" 0 "$(q "select count(*) from sms_log where kind='marketing' and phone='01123456789'")"
# الأدوار
ck "صفحة المستخدمين للمالك" 200 "$(code -b $AJ $BASE/admin/users)"
T=$(tok $AJ /admin/users)
ck "إضافة مستخدم مشاهدة" 302 "$(code -b $AJ -c $AJ -X POST -d "_csrf=$T&id=0&username=viewer1&display_name=مشاهدة&role=viewer&password=ViewerPass123" $BASE/admin/users/save)"
T=$(tok $AJ /admin/users)
ck "إضافة مستخدم مدير" 302 "$(code -b $AJ -c $AJ -X POST -d "_csrf=$T&id=0&username=manager1&display_name=مدير&role=manager&password=ManagerPass123" $BASE/admin/users/save)"
ck "الأدوار اتسجلت" 2 "$(q "select count(*) from admin_users where username in ('viewer1','manager1')")"
# دخول المشاهدة: يشوف اللوحة بس مش يعدل
VJ=/tmp/gp-vj.txt; rm -f $VJ
T=$(tok $VJ /admin/login)
curl -s -b $VJ -c $VJ -X POST -d "_csrf=$T&username=viewer1&password=ViewerPass123" -o /dev/null $BASE/admin/login
ck "المشاهدة يشوف الطلبات" 200 "$(code -b $VJ $BASE/admin/orders)"
ck "المشاهدة مش يشوف المستخدمين" 302 "$(code -b $VJ $BASE/admin/users)"
T=$(tok $VJ /admin/products/1/edit)
ck "المشاهدة مش يعدل منتج" 302 "$(code -b $VJ -c $VJ -X POST -d "_csrf=$T&id=1&name=اسم متغير&slug=royal-canin-maxi&category_id=1&price=999&stock=6&sale_mode=sealed&active=on" $BASE/admin/products/save)"
ck "اسم المنتج ما اتغيرش" 0 "$(q "select count(*) from products where name='اسم متغير'")"
ck "المشاهدة مش يبعت رسائل" 302 "$(code -b $VJ -c $VJ -X POST -d "_csrf=$T&body=تجربة" $BASE/admin/messages/marketing)"
# دخول المدير: يعدل بس مش يدير مستخدمين
MJ=/tmp/gp-mj.txt; rm -f $MJ
T=$(tok $MJ /admin/login)
curl -s -b $MJ -c $MJ -X POST -d "_csrf=$T&username=manager1&password=ManagerPass123" -o /dev/null $BASE/admin/login
ck "المدير يعدل منتج" 302 "$(code -b $MJ -c $MJ -X POST -d "_csrf=$T&id=1&name=رويال كانين ماكسي أدالت&slug=royal-canin-maxi&category_id=1&price=1250&stock=6&low_stock_threshold=10&sale_mode=sealed&active=on" $BASE/admin/products/save)"
ck "المدير مش يدير مستخدمين" 302 "$(code -b $MJ $BASE/admin/users)"
TA=$(tok $AJ /admin/users)
ck "المالك مش يتشال" 302 "$(code -b $AJ -c $AJ -X POST -d "_csrf=$TA" $BASE/admin/users/1/delete)"
ck "المالك لسه موجود" 1 "$(q "select count(*) from admin_users where role='owner'")"

echo "== 8. الأمان =="
ck "POST بدون CSRF مرفوض" 419 "$(code -X POST -d "product_id=1&qty=1" $BASE/cart/add)"
ck "تسجيل الخروج مطلوب توكن" 419 "$(code -X POST $BASE/admin/logout)"
T=$(tok $CJ /contact)
curl -s -b $CJ -c $CJ -X POST -d "_csrf=$T&name=<script>alert(1)</script>&phone=01025293240&message=<img src=x onerror=alert(1)>" $BASE/contact -o /dev/null
curl -s $BASE/contact -o /tmp/s14.html
not "XSS مش بينفذ" "<script>alert(1)</script>" /tmp/s14.html
curl -s "$BASE/shop?q=%27%20OR%201%3D1--" -o /tmp/s15.html
ck "SQL Injection مش بيكسر" 200 "$(code "$BASE/shop?q=%27%20OR%201%3D1--")"
not "مفيش تسريب أخطاء SQL" "SQLSTATE" /tmp/s15.html
ck "الملفات الحساسة مش مكشوفة" 404 "$(code $BASE/../config/config.php)"
ck "ملف الداتابيز مش مكشوف" 404 "$(code $BASE/assets/../storage/goldenpets.sqlite)"
ck "ملف uploads مش فيه php" 0 "$(ls public/assets/img/uploads 2>/dev/null | grep -c '\.php$')"
ck "صفحة طلب مش معروف بترجع 404" 404 "$(code "$BASE/order/GP-000000-XXXX")"

echo
echo "== النتيجة: $PASS ناجح / $FAIL فاشل =="
[ "$FAIL" -eq 0 ]
