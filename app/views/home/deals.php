<section class="band-deals">
  <div class="wrap band-inner">
    <div class="band-copy">
      <span class="eyebrow light">عروض الأسبوع</span>
      <h2><?= e($s['title']) ?></h2>
      <p><?= e($s['subtitle']) ?></p>
      <a class="btn btn-dark" href="<?= e(url('/shop?sort=price_asc')) ?>">شوف العروض</a>
    </div>
    <div class="band-cards">
      <?php foreach (array_slice($deals, 0, 2) as $p): ?>
        <a class="mini-card" href="<?= e(url('/product/' . $p['slug'])) ?>">
          <img src="<?= e(asset('img/products/' . $p['image'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy" width="120" height="120">
          <div><b><?= e($p['name']) ?></b><span><?= e(money($p['price'])) ?></span></div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
