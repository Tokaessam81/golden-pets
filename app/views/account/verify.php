<?php ob_start(); ?>
<form method="post" action="<?= e(url('/account/verify')) ?>" class="acct-form">
  <?= csrf_field() ?>
  <input type="hidden" name="phone" value="<?= e($phone) ?>">
  <input type="hidden" name="purpose" value="<?= e($purpose) ?>">
  <p class="acct-note">الكود بيتبعت على <b dir="ltr"><?= e($phone) ?></b>. لو مش وصلك، كلّمنا على واتساب المحل وهنبعتهولك.</p>
  <label class="field"><span>كود التحقق (٦ أرقام)</span><input type="text" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="one-time-code" dir="ltr" class="otp-input"></label>
  <button class="btn btn-primary btn-lg" type="submit">أكّد الرقم</button>
  <p class="acct-alt"><a href="<?= e(url('/account/forgot')) ?>">مش عارف تكمل؟ اطلب كود جديد</a></p>
</form>
<?php $body = ob_get_clean(); $heading = 'تأكيد رقمك'; $sub = 'خطوة واحدة بس.'; require __DIR__ . '/_auth.php'; ?>
