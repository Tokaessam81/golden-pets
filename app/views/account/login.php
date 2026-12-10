<?php ob_start(); ?>
<form method="post" action="<?= e(url('/account/login')) ?>" class="acct-form">
  <?= csrf_field() ?>
  <label class="field"><span>رقم الموبايل</span><input type="tel" name="phone" value="<?= e($old['phone'] ?? '') ?>" required dir="ltr" autocomplete="tel"></label>
  <label class="field"><span>كلمة السر</span><input type="password" name="password" required autocomplete="current-password"></label>
  <button class="btn btn-primary btn-lg" type="submit">دخول</button>
  <p class="acct-alt"><a href="<?= e(url('/account/forgot')) ?>">نسيت كلمة السر؟</a> · <a href="<?= e(url('/account/register')) ?>">حساب جديد</a></p>
  <p class="acct-alt acct-alt-dim"><a href="<?= e(url('/admin/login')) ?>">دخول الإدارة من هنا</a></p>
</form>
<?php $body = ob_get_clean(); $heading = 'تسجيل الدخول'; $sub = 'برقم موبايلك وكلمة السر.'; require __DIR__ . '/_auth.php'; ?>
