<?php $flashes = take_flashes(); $u = Auth::user(); $cur = $_SERVER['REQUEST_URI'] ?? '/admin'; ?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'لوحة التحكم') ?></title>
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="admin-body">
<aside class="adm-side">
  <a class="adm-brand" href="<?= e(url('/admin')) ?>">
    <svg viewBox="0 0 48 48" width="34" height="34"><circle cx="24" cy="24" r="22" fill="#F5B233"/><ellipse cx="24" cy="31" rx="9" ry="7.5" fill="#14261F"/><circle cx="13.5" cy="20" r="4.2" fill="#14261F"/><circle cx="20" cy="14.5" r="4.4" fill="#14261F"/><circle cx="28" cy="14.5" r="4.4" fill="#14261F"/><circle cx="34.5" cy="20" r="4.2" fill="#14261F"/></svg>
    <span><b><?= e(setting('shop_name')) ?></b><small>لوحة التحكم</small></span>
  </a>
  <nav class="adm-nav">
    <a class="<?= str_contains($cur, '/admin/orders') ? 'is-active' : '' ?>" href="<?= e(url('/admin/orders')) ?>">الطلبات</a>
    <a class="<?= str_contains($cur, '/admin/products') ? 'is-active' : '' ?>" href="<?= e(url('/admin/products')) ?>">المنتجات</a>
    <a class="<?= str_contains($cur, '/admin/categories') ? 'is-active' : '' ?>" href="<?= e(url('/admin/categories')) ?>">الأقسام</a>
    <a class="<?= str_contains($cur, '/admin/coupons') ? 'is-active' : '' ?>" href="<?= e(url('/admin/coupons')) ?>">الكوبونات</a>
    <a class="<?= str_contains($cur, '/admin/customers') ? 'is-active' : '' ?>" href="<?= e(url('/admin/customers')) ?>">العملاء</a>
    <a class="<?= str_contains($cur, '/admin/settings') ? 'is-active' : '' ?>" href="<?= e(url('/admin/settings')) ?>">الإعدادات</a>
  </nav>
  <div class="adm-side-foot">
    <a href="<?= e(url('/')) ?>" target="_blank" rel="noopener">شوف المتجر ↗</a>
    <form method="post" action="<?= e(url('/admin/logout')) ?>"><?= csrf_field() ?><button type="submit" class="link-danger">خروج</button></form>
  </div>
</aside>

<main class="adm-main">
  <header class="adm-top">
    <div>
      <h1><?= e($title ?? 'لوحة التحكم') ?></h1>
      <span class="muted">أهلًا <?= e($u['display_name'] ?? '') ?></span>
    </div>
    <a class="btn btn-sm btn-dark" href="<?= e(url('/admin/products/new')) ?>">+ منتج جديد</a>
  </header>
  <?php if ($flashes): ?>
    <div class="adm-flashes">
      <?php foreach ($flashes as $f): ?><div class="toast toast-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div><?php endforeach; ?>
    </div>
  <?php endif; ?>
  <?= $content ?>
</main>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
