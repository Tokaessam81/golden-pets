<section class="page-head wrap">
  <nav class="crumbs"><a href="<?= e(url('/')) ?>">الرئيسية</a> <span>/</span> <b>السلة</b></nav>
  <h1>سلة الطلبات</h1>
</section>

<section class="wrap cart-layout">
  <?php if (!$items): ?>
    <div class="empty-state big">
      <span class="es-ic"><?= ui_icon('box', 44) ?></span>
      <h3>السلة فاضية</h3>
      <p>ابدأ من المتجر واختار حاجة لصاحبك اللي فرو.</p>
      <a class="btn btn-primary" href="<?= e(url('/shop')) ?>">تسوق دلوقتي</a>
    </div>
  <?php else: ?>
    <div class="cart-items">
      <?php foreach ($items as $it): ?>
        <article class="cart-row">
          <a class="cart-thumb" href="<?= e(url('/product/' . $it['slug'])) ?>">
            <img src="<?= e(asset('img/products/' . $it['image'])) ?>" alt="<?= e($it['name']) ?>" width="96" height="96">
          </a>
          <div class="cart-mid">
            <a class="cart-name" href="<?= e(url('/product/' . $it['slug'])) ?>"><?= e($it['name']) ?></a>
            <?php if ($it['variant'] !== ''): ?><span class="cart-variant"><?= e($it['variant']) ?></span><?php endif; ?>
            <?php if (($it['mode'] ?? 'sealed') === 'loose'): ?>
              <span class="cart-unit"><?= e(money($it['price'])) ?> · وزن <?= e(format_grams((int)$it['weight_grams'])) ?></span>
            <?php else: ?>
              <span class="cart-unit"><?= e(money($it['price'])) ?> للقطعة</span>
            <?php endif; ?>
          </div>
          <?php if (($it['mode'] ?? 'sealed') === 'loose'): ?>
            <div class="cart-qty cart-weight">وزن</div>
          <?php else: ?>
          <form class="cart-qty" method="post" action="<?= e(url('/cart/update')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="key" value="<?= e($it['key']) ?>">
            <button class="qty-btn" name="qty" value="<?= $it['qty'] - 1 ?>" type="submit">−</button>
            <input type="number" name="qty" value="<?= (int)$it['qty'] ?>" min="1" max="20" onchange="this.form.submit()" aria-label="الكمية">
            <button class="qty-btn" name="qty" value="<?= $it['qty'] + 1 ?>" type="submit">+</button>
          </form>
          <?php endif; ?>
          <div class="cart-line"><?= e(money($it['total'])) ?></div>
          <form method="post" action="<?= e(url('/cart/remove')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="key" value="<?= e($it['key']) ?>">
            <button class="link-danger" type="submit">شيل</button>
          </form>
        </article>
      <?php endforeach; ?>
      <a class="link-more" href="<?= e(url('/shop')) ?>">← كمّل تسوق</a>
    </div>

    <aside class="cart-summary">
      <h3>ملخص الطلب</h3>
      <div class="sum-row"><span>المجموع</span><b><?= e(money($subtotal)) ?></b></div>
      <?php foreach (($offers['lines'] ?? []) as $ln): ?>
        <div class="sum-row discount"><span><?= e($ln['title']) ?><?= ($ln['kind'] ?? '') === 'coupon' ? ' (' . e($ln['code'] ?? '') . ')' : '' ?></span><b>-<?= e(money($ln['amount'])) ?></b></div>
      <?php endforeach; ?>
      <?php if (!empty($reward)): ?>
        <div class="sum-row discount"><span>مكافأة: <?= e($reward['title']) ?></span><b>-<?= e(money($reward['amount'])) ?></b></div>
      <?php endif; ?>
      <div class="sum-row"><span>التوصيل</span><b class="muted">بيتحسب في صفحة الدفع</b></div>
      <div class="sum-row total"><span>الإجمالي قبل التوصيل</span><b><?= e(money($subtotal - ($offers['total'] ?? 0) - (!empty($reward) ? $reward['amount'] : 0))) ?></b></div>

      <form method="post" action="<?= e(url('/cart/coupon')) ?>" class="coupon-form">
        <?= csrf_field() ?>
        <input type="text" name="code" placeholder="كود الخصم" value="<?= e($coupon['code'] ?? '') ?>" aria-label="كود الخصم">
        <button class="btn btn-sm btn-dark">تفعيل</button>
      </form>
      <?php if ($coupon): ?><p class="hint">الكوبون <?= e($coupon['code']) ?> مفعّل. عايز تشيله؟ سيب الخانة فاضية واضغط تفعيل.</p><?php endif; ?>

      <a class="btn btn-primary btn-lg btn-block" href="<?= e(url('/checkout')) ?>">كمّل الطلب</a>
      <div class="cod-mini">
        <b>💵 الدفع عند الاستلام</b>
        <span>بتستلم وتتأكد من طلبك قبل ما تدفع.</span>
      </div>
    </aside>
  <?php endif; ?>
</section>

<?php if (!empty($suggestions)): ?>
<section class="wrap cart-suggest">
  <div class="sec-head">
    <h2>ناس بتشتري معاه</h2>
    <p class="muted">ضيفهم بضغطة واحدة على السلة.</p>
  </div>
  <div class="sug-grid">
    <?php foreach ($suggestions as $sp): ?>
      <article class="sug-card">
        <a class="sug-thumb" href="<?= e(url('/product/' . $sp['slug'])) ?>">
          <img src="<?= e(asset('img/products/' . $sp['image'])) ?>" alt="<?= e($sp['name']) ?>" width="120" height="120" loading="lazy">
        </a>
        <a class="sug-name" href="<?= e(url('/product/' . $sp['slug'])) ?>"><?= e($sp['name']) ?></a>
        <span class="sug-price"><?= e(money($sp['price'])) ?></span>
        <form method="post" action="<?= e(url('/cart/add')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="product_id" value="<?= (int)$sp['id'] ?>">
          <input type="hidden" name="qty" value="1">
          <button class="btn btn-sm btn-primary btn-block" type="submit">+ ضيف للسلة</button>
        </form>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
