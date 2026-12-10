<section class="section wrap">
  <div class="section-head">
    <div>
      <span class="eyebrow">اختار قسمك</span>
      <h2><?= e($s['title']) ?></h2>
    </div>
    <a class="link-more" href="<?= e(url('/shop')) ?>">شوف كل المنتجات ←</a>
  </div>
  <div class="cat-rail">
    <?php foreach ($cats as $c): ?>
      <a class="cat-chip reveal" href="<?= e(url('/shop?cat=' . $c['slug'])) ?>">
        <span class="cat-ic">
          <img src="<?= e(asset('img/' . $c['icon'] . '.svg')) ?>" alt="" width="40" height="40">
        </span>
        <b><?= e($c['name']) ?></b>
        <small><?= e($c['tagline']) ?></small>
      </a>
    <?php endforeach; ?>
  </div>
</section>
