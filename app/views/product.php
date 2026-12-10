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

      <?php
        $saleMode    = ($product['sale_mode'] ?? 'sealed') ?: 'sealed';
        $pricePerKg  = (float)($product['price_per_kg'] ?? 0);
        $allowSealed = in_array($saleMode, ['sealed', 'both'], true);
        $allowLoose  = in_array($saleMode, ['loose', 'both'], true) && $pricePerKg > 0;
        $sealedAvail = Inventory::sealedAvailable($inv ?? ['sealed_units' => (int)$product['stock'], 'reserved_grams' => 0, 'loose_grams' => 0, 'unit_weight_grams' => 0]);
        $looseAvail  = Inventory::looseAvailable($inv ?? ['sealed_units' => (int)$product['stock'], 'reserved_grams' => 0, 'loose_grams' => 0, 'unit_weight_grams' => 0]);
        $presets     = preset_weight_list($product['preset_weights'] ?? '');
        $minWeight   = (int)($product['min_weight_grams'] ?? 0) ?: 100;
        $stepWeight  = (int)($product['weight_step_grams'] ?? 0) ?: 50;
        $bagWeight   = (int)($product['unit_weight_grams'] ?? 0);
        $defaultMode = ($allowSealed && $sealedAvail > 0) || !$allowLoose ? 'sealed' : 'loose';
      ?>

      <form method="post" action="<?= e(url('/cart/add')) ?>" class="add-form js-add" data-ppk="<?= e((string)$pricePerKg) ?>" data-min="<?= (int)$minWeight ?>" data-step="<?= (int)$stepWeight ?>">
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

        <?php if ($allowLoose): ?>
          <div class="sell-mode" role="group" aria-label="طريقة الشراء">
            <?php if ($allowSealed): ?>
              <label class="mode-opt <?= $defaultMode === 'sealed' ? 'is-on' : '' ?>">
                <input type="radio" name="sell_mode" value="sealed" <?= $defaultMode === 'sealed' ? 'checked' : '' ?> <?= $sealedAvail <= 0 ? 'disabled' : '' ?>>
                <span class="m-ic"><?= ui_icon('box', 18) ?></span>
                <span><b>شيكارة مقفولة</b><small><?= $bagWeight > 0 ? format_grams($bagWeight) : 'الوزن الأصلي' ?></small></span>
              </label>
            <?php endif; ?>
            <label class="mode-opt <?= $defaultMode === 'loose' ? 'is-on' : '' ?>">
              <input type="radio" name="sell_mode" value="loose" <?= $defaultMode === 'loose' ? 'checked' : '' ?> <?= $looseAvail < $minWeight ? 'disabled' : '' ?>>
              <span class="m-ic"><?= ui_icon('leaf', 18) ?></span>
              <span><b>سايب بالوزن</b><small>من <?= e(format_grams($minWeight)) ?> · <?= e(money($pricePerKg)) ?> / كجم</small></span>
            </label>
          </div>
        <?php else: ?>
          <input type="hidden" name="sell_mode" value="sealed">
        <?php endif; ?>

        <div class="js-sealed-block" <?= $defaultMode === 'loose' ? 'hidden' : '' ?>>
          <div class="qty-row">
            <div class="qty">
              <button type="button" class="qty-btn" data-qty="-1">−</button>
              <input type="number" name="qty" value="1" min="1" max="20" aria-label="الكمية">
              <button type="button" class="qty-btn" data-qty="1">+</button>
            </div>
            <button class="btn btn-primary btn-lg js-sealed-btn" type="submit" <?= $sealedAvail <= 0 ? 'disabled' : '' ?>>
              <?= $sealedAvail <= 0 ? 'المقفول خلص' : 'ضيف للسلة' ?>
            </button>
          </div>
        </div>

        <?php if ($allowLoose): ?>
          <div class="js-loose-block weight-box" <?= $defaultMode === 'loose' ? '' : 'hidden' ?>>
            <span class="label">اختار الوزن</span>
            <div class="weight-chips">
              <?php foreach ($presets as $i => $g): ?>
                <label class="weight-chip">
                  <input type="radio" name="preset_weight" value="<?= (int)$g ?>" data-grams="<?= (int)$g ?>" <?= $i === 0 ? 'checked' : '' ?> <?= $g > $looseAvail ? 'disabled' : '' ?>>
                  <span><?= e(format_grams($g)) ?></span>
                  <small><?= e(money(Inventory::gramsToMoney((int)$g, $pricePerKg))) ?></small>
                </label>
              <?php endforeach; ?>
            </div>
            <div class="weight-entry">
              <label class="field">
                <span>أو اكتب الوزن اللي عايزه (كجم)</span>
                <input type="number" name="weight_kg" inputmode="decimal" step="0.05" min="<?= e((string)($minWeight / 1000)) ?>" value="<?= e((string)($presets ? $presets[0] / 1000 : $minWeight / 1000)) ?>" aria-label="الوزن بالكيلو">
              </label>
              <div class="weight-live">
                <span class="wl-label">الإجمالي</span>
                <b class="js-weight-total"><?= e(money(Inventory::gramsToMoney($presets ? $presets[0] : $minWeight, $pricePerKg))) ?></b>
              </div>
            </div>
            <p class="weight-note js-weight-note">أقل وزن <?= e(format_grams($minWeight)) ?> · المتاح دلوقتي <?= e(format_grams($looseAvail)) ?></p>
            <button class="btn btn-primary btn-lg" type="submit" <?= $looseAvail < $minWeight ? 'disabled' : '' ?>>
              <?= $looseAvail < $minWeight ? 'الوزن السايب خلص' : 'ضيف الوزن للسلة' ?>
            </button>
          </div>
        <?php endif; ?>
      </form>

      <div class="stock-line">
        <?php if (($sealedAvail ?? 0) > 5): ?>
          <span class="in-stock">✓ متوفر في المحل</span>
        <?php elseif (($sealedAvail ?? 0) > 0): ?>
          <span class="low-stock">آخر <?= (int)$sealedAvail ?> شكاير</span>
        <?php elseif ($allowLoose && $looseAvail >= $minWeight): ?>
          <span class="in-stock">✓ متاح سايب بالوزن — <?= e(format_grams($looseAvail)) ?></span>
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
