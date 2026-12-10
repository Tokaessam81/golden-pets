<?php $flashes = take_flashes(); ?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? setting('shop_name')) ?></title>
<meta name="description" content="<?= e(setting('tagline')) ?> - مستلزمات وأكل حيوانات أليفة في شبين الكوم، دفع عند الاستلام.">
<meta property="og:title" content="<?= e($title ?? setting('shop_name')) ?>">
<meta property="og:description" content="<?= e(setting('tagline')) ?>">
<meta property="og:type" content="website">
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body>
<div class="announce"><div class="announce-track">
  <span><?= e(setting('announce')) ?></span><span>🐾</span><span><?= e(setting('announce')) ?></span><span>🐾</span>
</div></div>

<header class="site-head" id="siteHead">
  <div class="wrap head-inner">
    <a class="brand" href="<?= e(url('/')) ?>" aria-label="<?= e(setting('shop_name')) ?>">
      <span class="brand-badge">
        <svg viewBox="0 0 48 48" width="40" height="40" aria-hidden="true">
          <circle cx="24" cy="24" r="22" fill="#F5B233"/>
          <ellipse cx="24" cy="31" rx="9" ry="7.5" fill="#14261F"/>
          <circle cx="13.5" cy="20" r="4.2" fill="#14261F"/><circle cx="20" cy="14.5" r="4.4" fill="#14261F"/>
          <circle cx="28" cy="14.5" r="4.4" fill="#14261F"/><circle cx="34.5" cy="20" r="4.2" fill="#14261F"/>
        </svg>
      </span>
      <span class="brand-txt"><b><?= e(setting('shop_name')) ?></b><small><?= e(setting('shop_name_en')) ?></small></span>
    </a>

    <nav class="main-nav" id="mainNav">
      <a href="<?= e(url('/')) ?>">الرئيسية</a>
      <a href="<?= e(url('/shop')) ?>">المتجر</a>
      <?php foreach (db_categories() as $c): ?>
        <a href="<?= e(url('/shop?cat=' . $c['slug'])) ?>"><?= e($c['name']) ?></a>
      <?php endforeach; ?>
      <a href="<?= e(url('/track')) ?>">تتبع طلبك</a>
      <a href="<?= e(url('/contact')) ?>">كلمنا</a>
    </nav>

    <form class="head-search" action="<?= e(url('/shop')) ?>" method="get" role="search">
      <input type="search" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="بتدور على إيه؟" aria-label="بحث">
      <button type="submit" aria-label="ابحث">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.6-3.6"/></svg>
      </button>
    </form>

    <a class="cart-btn" href="<?= e(url('/cart')) ?>" aria-label="السلة">
      <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 5h2l2.4 11.2A2 2 0 0 0 10.4 18h7.2a2 2 0 0 0 2-1.6L21 8H7"/><circle cx="10" cy="21" r="1.4"/><circle cx="18" cy="21" r="1.4"/></svg>
      <span class="cart-count" data-cart-count><?= Cart::count() ?></span>
    </a>
    <button class="nav-toggle" id="navToggle" aria-label="القائمة" aria-expanded="false">
      <span></span><span></span><span></span>
    </button>
  </div>
</header>

<main id="main">
<?= $content ?>
</main>

<footer class="site-foot">
  <div class="wrap foot-grid">
    <div class="foot-brand">
      <div class="brand brand-foot">
        <span class="brand-badge">
          <svg viewBox="0 0 48 48" width="36" height="36" aria-hidden="true"><circle cx="24" cy="24" r="22" fill="#F5B233"/><ellipse cx="24" cy="31" rx="9" ry="7.5" fill="#14261F"/><circle cx="13.5" cy="20" r="4.2" fill="#14261F"/><circle cx="20" cy="14.5" r="4.4" fill="#14261F"/><circle cx="28" cy="14.5" r="4.4" fill="#14261F"/><circle cx="34.5" cy="20" r="4.2" fill="#14261F"/></svg>
        </span>
        <span class="brand-txt"><b><?= e(setting('shop_name')) ?></b><small><?= e(setting('shop_name_en')) ?></small></span>
      </div>
      <p><?= e(setting('tagline')) ?>. بنوصل في شبين الكوم والمنوفية وبنبعت لكل المحافظات.</p>
      <div class="foot-social">
        <?php if (setting('facebook')): ?><a href="<?= e(setting('facebook')) ?>" target="_blank" rel="noopener">فيسبوك</a><?php endif; ?>
        <a href="<?= e(wa_link('أهلًا، عايز أسأل على منتج')) ?>" target="_blank" rel="noopener">واتساب</a>
      </div>
    </div>
    <div class="foot-col">
      <h4>المتجر</h4>
      <?php foreach (db_categories() as $c): ?>
        <a href="<?= e(url('/shop?cat=' . $c['slug'])) ?>"><?= e($c['name']) ?></a>
      <?php endforeach; ?>
    </div>
    <div class="foot-col">
      <h4>معلومات</h4>
      <a href="<?= e(url('/about')) ?>">عننا</a>
      <a href="<?= e(url('/policy')) ?>">الاستبدال والتوصيل</a>
      <a href="<?= e(url('/faq')) ?>">أسئلة شائعة</a>
      <a href="<?= e(url('/track')) ?>">تتبع طلبك</a>
    </div>
    <div class="foot-col foot-contact">
      <h4>كلمنا</h4>
      <a href="tel:<?= e(setting('phone')) ?>" dir="ltr"><?= e(setting('phone')) ?></a>
      <p><?= e(setting('address')) ?></p>
      <p><?= e(setting('hours')) ?></p>
      <div class="cod-badge">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="6" width="20" height="12" rx="2"/><path d="M2 10h20"/></svg>
        الدفع عند الاستلام
      </div>
    </div>
  </div>
  <div class="wrap foot-bottom">
    <span>© <?= date('Y') ?> <?= e(setting('shop_name')) ?>. كل الحقوق محفوظة.</span>
    <span class="made">اتعمل بحب في شبين الكوم 🐾</span>
  </div>
</footer>

<a class="wa-float" href="<?= e(wa_link('أهلًا ' . setting('shop_name') . '، عايز أسأل على منتج')) ?>" target="_blank" rel="noopener" aria-label="كلمنا على واتساب">
  <svg viewBox="0 0 32 32" width="30" height="30" fill="currentColor" aria-hidden="true">
    <path d="M16.02 3C8.9 3 3.1 8.8 3.1 15.92c0 2.5.7 4.84 1.9 6.83L3 29l6.4-1.94a12.9 12.9 0 0 0 6.62 1.82h.01c7.12 0 12.92-5.8 12.92-12.92C28.95 8.8 23.14 3 16.02 3Zm0 23.6h-.01a10.7 10.7 0 0 1-5.46-1.5l-.39-.23-4.05 1.23 1.25-3.94-.25-.4a10.68 10.68 0 0 1-1.64-5.7c0-5.9 4.8-10.7 10.7-10.7 2.86 0 5.54 1.11 7.56 3.13a10.63 10.63 0 0 1 3.13 7.57c0 5.9-4.8 10.7-10.7 10.7Zm5.87-8.01c-.32-.16-1.9-.94-2.2-1.04-.29-.11-.5-.16-.72.16-.21.32-.83 1.04-1.02 1.25-.19.22-.37.24-.69.08-.32-.16-1.35-.5-2.57-1.59-.95-.85-1.59-1.9-1.78-2.22-.19-.32-.02-.5.14-.66.15-.14.32-.37.48-.56.16-.19.21-.32.32-.53.11-.21.05-.4-.03-.56-.08-.16-.72-1.73-.99-2.37-.26-.62-.53-.54-.72-.55h-.61c-.21 0-.56.08-.85.4-.29.32-1.11 1.08-1.11 2.64s1.14 3.07 1.3 3.28c.16.21 2.24 3.42 5.42 4.8.76.32 1.35.52 1.81.67.76.24 1.45.21 2 .13.61-.09 1.9-.78 2.17-1.53.27-.75.27-1.4.19-1.53-.08-.13-.29-.21-.61-.37Z"/>
  </svg>
</a>

<?php if ($flashes): ?>
<div class="toasts" id="toasts">
  <?php foreach ($flashes as $f): ?>
    <div class="toast toast-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
