<?php /** @var array $p */
$discount = $p['old_price'] && $p['old_price'] > $p['price'] ? round((1 - $p['price'] / $p['old_price']) * 100) : 0;
$offerBadge = $badges[$p['id']] ?? null;
$offerLabel = '';
if ($offerBadge) {
    $offerLabel = isset($offerBadge['percent']) ? 'عرض -' . rtrim(rtrim(number_format((float)$offerBadge['percent'], 0), '.'), '.') . '%' : 'عرض -' . money($offerBadge['fixed'] ?? 0);
}
?>
<article class="pcard reveal">
  <a class="pcard-media" href="<?= e(url('/product/' . $p['slug'])) ?>">
    <img src="<?= e(asset('img/products/' . $p['image'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy" width="300" height="300">
    <?php if ($offerLabel !== ''): ?><span class="badge badge-offer"><?= e($offerLabel) ?></span>
    <?php elseif ($p['badge'] !== ''): ?><span class="badge"><?= e($p['badge']) ?></span><?php endif; ?>
    <?php if ((int)$p['stock'] <= 0): ?><span class="badge badge-out">خلص</span><?php endif; ?>
  </a>
  <div class="pcard-body">
    <span class="pcard-cat"><?= e($p['category_name'] ?? '') ?></span>
    <a class="pcard-title" href="<?= e(url('/product/' . $p['slug'])) ?>"><?= e($p['name']) ?></a>
    <p class="pcard-sub"><?= e($p['short_desc']) ?></p>
    <div class="pcard-foot">
      <div class="price">
        <b><?= e(money($p['price'])) ?></b>
        <?php if ($discount): ?><s><?= e(money($p['old_price'])) ?></s><i class="off">-<?= $discount ?>%</i><?php endif; ?>
      </div>
      <form class="js-add" method="post" action="<?= e(url('/cart/add')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
        <input type="hidden" name="qty" value="1">
        <input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI'] ?? '/') ?>">
        <button type="submit" class="btn-icon" <?= (int)$p['stock'] <= 0 ? 'disabled' : '' ?> aria-label="ضيف للسلة">
          <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M12 5v14M5 12h14"/></svg>
        </button>
      </form>
    </div>
  </div>
</article>
