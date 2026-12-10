<?php $flashes = take_flashes(); $u = Auth::user(); $cur = $_SERVER['REQUEST_URI'] ?? '/admin'; ?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'لوحة التحكم') ?></title>
<link rel="icon" href="<?= e(asset('img/favicon-32.png')) ?>" sizes="32x32" type="image/png">
<link rel="icon" href="<?= e(asset('img/favicon-16.png')) ?>" sizes="16x16" type="image/png">
<link rel="apple-touch-icon" href="<?= e(asset('img/apple-touch-icon.png')) ?>">
<link rel="icon" href="<?= e(asset('img/logo-192.png')) ?>" sizes="192x192" type="image/png">
<meta name="theme-color" content="#F2B31F">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="admin-body">
<header class="adm-mobile">
  <button class="adm-burger" id="admToggle" type="button" aria-expanded="false" aria-controls="admSide" aria-label="فتح القائمة">
    <span></span><span></span><span></span>
  </button>
  <a class="adm-mobile-brand" href="<?= e(url('/admin')) ?>">
    <img src="<?= e(asset('img/logo.png')) ?>" alt="" width="30" height="30">
    <b><?= e(setting('shop_name')) ?></b>
  </a>
  <a class="btn btn-sm btn-gold adm-mobile-new" href="<?= e(url('/admin/products/new')) ?>">+ منتج</a>
</header>
<div class="adm-backdrop" id="admBackdrop"></div>
<aside class="adm-side" id="admSide">
  <a class="adm-brand" href="<?= e(url('/admin')) ?>">
    <img src="<?= e(asset('img/logo.png')) ?>" alt="" width="36" height="36" class="adm-logo">
    <span><b><?= e(setting('shop_name')) ?></b><small>لوحة التحكم</small></span>
  </a>
  <nav class="adm-nav">
    <a class="<?= str_contains($cur, '/admin/orders') ? 'is-active' : '' ?>" href="<?= e(url('/admin/orders')) ?>">الطلبات</a>
    <a class="<?= str_contains($cur, '/admin/products') ? 'is-active' : '' ?>" href="<?= e(url('/admin/products')) ?>">المنتجات</a>
    <a class="<?= str_contains($cur, '/admin/categories') ? 'is-active' : '' ?>" href="<?= e(url('/admin/categories')) ?>">الأقسام</a>
    <a class="<?= str_contains($cur, '/admin/coupons') ? 'is-active' : '' ?>" href="<?= e(url('/admin/coupons')) ?>">الكوبونات</a>
    <a class="<?= str_contains($cur, '/admin/customers') ? 'is-active' : '' ?>" href="<?= e(url('/admin/customers')) ?>">العملاء</a>
    <a class="<?= str_contains($cur, '/admin/offers') || str_contains($cur, '/admin/coupons') ? 'is-active' : '' ?>" href="<?= e(url('/admin/offers')) ?>">العروض</a>
    <a class="<?= str_contains($cur, '/admin/homepage') || str_contains($cur, '/admin/banners') ? 'is-active' : '' ?>" href="<?= e(url('/admin/homepage')) ?>">الرئيسية</a>
    <a class="<?= str_contains($cur, '/admin/rewards') ? 'is-active' : '' ?>" href="<?= e(url('/admin/rewards')) ?>">المكافآت</a>
    <a class="<?= str_contains($cur, '/admin/suggestions') ? 'is-active' : '' ?>" href="<?= e(url('/admin/suggestions')) ?>">أبسيل السلة</a>
    <a class="<?= str_contains($cur, '/admin/reports') ? 'is-active' : '' ?>" href="<?= e(url('/admin/reports')) ?>">التقارير</a>
    <a class="<?= str_contains($cur, '/admin/messages') ? 'is-active' : '' ?>" href="<?= e(url('/admin/messages')) ?>">الرسائل</a>
    <a class="<?= str_contains($cur, '/admin/otp') ? 'is-active' : '' ?>" href="<?= e(url('/admin/otp')) ?>">أكواد التحقق</a>
    <?php if (Auth::isOwner()): ?>
      <a class="<?= str_contains($cur, '/admin/users') ? 'is-active' : '' ?>" href="<?= e(url('/admin/users')) ?>">المستخدمين</a>
    <?php endif; ?>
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
