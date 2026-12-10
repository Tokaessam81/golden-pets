<?php ob_start(); ?>
<form method="post" action="<?= e(url('/account/forgot')) ?>" class="acct-form">
  <?= csrf_field() ?>
  <label class="field"><span>رقم الموبايل المسجل</span><input type="tel" name="phone" required dir="ltr" autocomplete="tel"></label>
  <button class="btn btn-primary btn-lg" type="submit">ابعتلي كود</button>
  <p class="acct-alt"><a href="<?= e(url('/account/login')) ?>">رجوع للدخول</a></p>
</form>
<?php $body = ob_get_clean(); $heading = 'نسيت كلمة السر'; $sub = 'هنبعتلك كود تحقق على رقمك.'; require __DIR__ . '/_auth.php'; ?>
