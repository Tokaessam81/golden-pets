<?php $flashes = take_flashes(); ?>
<div class="login-wrap">
  <form class="login-card" method="post" action="<?= e(url('/admin/login')) ?>">
    <?= csrf_field() ?>
    <div class="login-brand">
      <svg viewBox="0 0 48 48" width="46" height="46"><circle cx="24" cy="24" r="22" fill="#F5B233"/><ellipse cx="24" cy="31" rx="9" ry="7.5" fill="#14261F"/><circle cx="13.5" cy="20" r="4.2" fill="#14261F"/><circle cx="20" cy="14.5" r="4.4" fill="#14261F"/><circle cx="28" cy="14.5" r="4.4" fill="#14261F"/><circle cx="34.5" cy="20" r="4.2" fill="#14261F"/></svg>
      <h1><?= e(setting('shop_name')) ?></h1>
      <p>لوحة تحكم المحل</p>
    </div>
    <?php foreach ($flashes as $f): ?><div class="toast toast-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div><?php endforeach; ?>
    <label class="field"><span>اسم المستخدم</span><input type="text" name="username" required autofocus autocomplete="username"></label>
    <label class="field"><span>كلمة السر</span><input type="password" name="password" required autocomplete="current-password"></label>
    <button class="btn btn-primary btn-block">دخول</button>
    <a class="login-back" href="<?= e(url('/')) ?>">← رجوع للمتجر</a>
  </form>
</div>
