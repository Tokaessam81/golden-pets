<?php $discount = $product['old_price'] && $product['old_price'] > $product['price'] ? round((1 - $product['price'] / $product['old_price']) * 100) : 0; ?>
<section class="wrap product-page">
  <nav class="crumbs">
    <a href="<?= e(url('/')) ?>">الرئيسية</a> <span>/</span>
    <a href="<?= e(url('/shop?cat=' . $product['category_slug'])) ?>"><?= e($product['category_name']) ?></a> <span>/</span>
    <b><?= e($product['name']) ?></b>
  </nav>

  <div class="product-layout">
    <div class="product-media">
      <div class="media-frame">
        <img src="<?= e(asset('img/products/' . $product['image'])) ?>" alt="<?= e($product['name']) ?>" width="600" height="600" id="mainImage">
        <?php if ($discount): ?><span class="badge badge-lg">خصم <?= $discount ?>%</span><?php endif; ?>
      </div>
      <ul class="media-perks">
        <li><?= ui_icon('cash', 18) ?> دفع عند الاستلام</li>
        <li><?= ui_icon('truck', 18) ?> توصيل من يوم ليومين</li>
        <li><?= ui_icon('swap', 18) ?> استبدال ٣ أيام</li>
      </ul>
    </div>

    <div class="product-info">
      <span class="eyebrow"><?= e($product['category_name']) ?></span>
      <h1><?= e($product['name']) ?></h1>
      <div class="rating-line">
        <span class="stars"><?= str_repeat('★', (int)round((float)$product['rating'])) . str_repeat('☆', 5 - (int)round((float)$product['rating'])) ?></span>
        <span class="muted"><?= e($product['rating']) ?> · <?= (int)$product['reviews_count'] ?> تقييم</span>
      </div>
      <p class="product-sub"><?= e($product['short_desc']) ?></p>

      <div class="price-box">
        <b class="now"><?= e(money($product['price'])) ?></b>
        <?php if ($discount): ?><s><?= e(money($product['old_price'])) ?></s><span class="off">وفرت <?= e(money($product['old_price'] - $product['price'])) ?></span><?php endif; ?>
      </div>

      <form method="post" action="<?= e(url('/cart/add')) ?>" class="add-form js-add">
        <?= csrf_field() ?>
        <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
        <input type="hidden" name="back" value="<?= e('/product/' . $product['slug']) ?>">

        <?php if ($variants): ?>
          <div class="variant-group">
            <span class="label">اختار الحجم/النوع</span>
            <div class="variants">
              <?php foreach ($variants as $i => $v): ?>
                <label class="variant <?= (int)$v['stock'] <= 0 ? 'is-out' : '' ?>">
                  <input type="radio" name="variant_id" value="<?= (int)$v['id'] ?>" <?= $i === 0 ? 'checked' : '' ?> <?= (int)$v['stock'] <= 0 ? 'disabled' : '' ?> data-price="<?= e((string)$v['price']) ?>">
                  <span class="v-label"><?= e($v['label']) ?></span>
                  <span class="v-price"><?= e(money($v['price'])) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <div class="qty-row">
          <div class="qty">
            <button type="button" class="qty-btn" data-qty="-1">−</button>
            <input type="number" name="qty" value="1" min="1" max="20" aria-label="الكمية">
            <button type="button" class="qty-btn" data-qty="1">+</button>
          </div>
          <button class="btn btn-primary btn-lg" type="submit" <?= (int)$product['stock'] <= 0 ? 'disabled' : '' ?>>
            <?= (int)$product['stock'] <= 0 ? 'خلص من المخزن' : 'ضيف للسلة' ?>
          </button>
        </div>
      </form>

      <div class="stock-line">
        <?php if ((int)$product['stock'] > 5): ?>
          <span class="in-stock">✓ متوفر في المحل</span>
        <?php elseif ((int)$product['stock'] > 0): ?>
          <span class="low-stock">آخر <?= (int)$product['stock'] ?> قطع</span>
        <?php else: ?>
          <span class="out-stock">خلص حاليًا، كلمنا نبلّغك لما يوصل</span>
        <?php endif; ?>
        <span class="sku">كود: <?= e($product['sku']) ?></span>
      </div>

      <div class="info-acc">
        <details open><summary>الوصف</summary><p><?= nl2br(e($product['description'])) ?></p></details>
        <details><summary>التوصيل والدفع</summary>
          <p><?= e(setting('cod_note')) ?> التوصيل في المنوفية من يوم ليومين، والتوصيل مجاني فوق <?= e(money(setting('free_delivery_over', '1500'))) ?>.</p>
        </details>
        <details><summary>الاستبدال</summary><p>المنتج المقفول بيتستبدل خلال ٣ أيام لو فيه مشكلة. الأكل المفتوح ما بيتبدلش لأسباب صحية.</p></details>
      </div>

      <a class="ask-wa" href="<?= e(wa_link('أهلًا، عايز أسأل على ' . $product['name'])) ?>" target="_blank" rel="noopener">
        عندك سؤال عن المنتج ده؟ كلمنا على واتساب
      </a>
    </div>
  </div>
</section>

<?php if ($related): ?>
<section class="section wrap">
  <div class="section-head"><div><span class="eyebrow">حاجات شبهه</span><h2>ممكن يعجبك كمان</h2></div></div>
  <div class="prod-grid">
    <?php foreach ($related as $p): ?>
      <?php require BASE_PATH . '/app/views/partials/product-card.php'; ?>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
