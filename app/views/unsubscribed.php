<section class="wrap narrow-page">
  <?php if (!empty($ok)): ?>
    <h1>تم إلغاء الرسائل</h1>
    <p>مش هتبعتلك رسائل ترويجية تاني على <?= e($customer['phone'] ?? '') ?>. رسائل الطلبات (تأكيد، شحن، تسليم) بتفضل توصل عادي لأنها جزء من الطلب.</p>
    <p><a class="btn btn-primary" href="<?= e(url('/')) ?>">رجوع للمتجر</a></p>
  <?php else: ?>
    <h1>الرابط مش صحيح</h1>
    <p>الرابط ده مش شغال. لو عايز تلغي الرسائل، افتح حسابك وشيل علامة الموافقة.</p>
    <p><a class="btn btn-ghost" href="<?= e(url('/account')) ?>">حسابي</a></p>
  <?php endif; ?>
</section>
