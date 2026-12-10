<?php $flashes = take_flashes(); ?>
<div class="login-wrap">
  <form class="login-card" method="post" action="<?= e(url('/admin/login')) ?>">
    <?= csrf_field() ?>
    <div class="login-brand">
      <img src="<?= e(asset('img/logo.png')) ?>" alt="" width="76" height="76" class="login-logo">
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
