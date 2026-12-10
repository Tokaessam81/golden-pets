<?php ob_start(); ?>
<form method="post" action="<?= e(url('/account/register')) ?>" class="acct-form">
  <?= csrf_field() ?>
  <label class="field"><span>الاسم</span><input type="text" name="name" value="<?= e($old['name'] ?? '') ?>" required minlength="3" autocomplete="name"></label>
  <label class="field"><span>رقم الموبايل</span><input type="tel" name="phone" value="<?= e($old['phone'] ?? '') ?>" required inputmode="tel" placeholder="01xxxxxxxxx" dir="ltr" autocomplete="tel"></label>
  <label class="field"><span>كلمة السر</span><input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
  <label class="field"><span>تأكيد كلمة السر</span><input type="password" name="password_confirm" required minlength="8" autocomplete="new-password"></label>
  <button class="btn btn-primary btn-lg" type="submit">أنشئ حساب</button>
  <p class="acct-alt">عندك حساب؟ <a href="<?= e(url('/account/login')) ?>">ادخل من هنا</a></p>
</form>
<?php $body = ob_get_clean(); $heading = 'حساب جديد'; $sub = 'سجّل برقم موبايلك، وهنبعتلك كود تحقق على واتساب.'; require __DIR__ . '/_auth.php'; ?>
