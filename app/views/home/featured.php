<section class="section wrap">
  <div class="section-head">
    <div>
      <span class="eyebrow">الأكثر طلبًا</span>
      <h2><?= e($s['title']) ?></h2>
    </div>
    <a class="link-more" href="<?= e(url('/shop?sort=rating')) ?>">كل الأكثر مبيعًا ←</a>
  </div>
  <div class="prod-grid">
    <?php foreach ($featured as $p): ?>
      <?php require BASE_PATH . '/app/views/partials/product-card.php'; ?>
    <?php endforeach; ?>
  </div>
</section>
