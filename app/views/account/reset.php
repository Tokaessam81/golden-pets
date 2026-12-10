<?php ob_start(); ?>
<form method="post" action="<?= e(url('/account/reset')) ?>" class="acct-form">
  <?= csrf_field() ?>
  <p class="acct-note">الرقم <b dir="ltr"><?= e($phone) ?></b> اتأكد. اختار كلمة سر جديدة.</p>
  <label class="field"><span>كلمة السر الجديدة</span><input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
  <label class="field"><span>تأكيدها</span><input type="password" name="password_confirm" required minlength="8" autocomplete="new-password"></label>
  <button class="btn btn-primary btn-lg" type="submit">احفظ وادخل</button>
</form>
<?php $body = ob_get_clean(); $heading = 'كلمة سر جديدة'; $sub = ''; require __DIR__ . '/_auth.php'; ?>
