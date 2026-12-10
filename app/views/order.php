<section class="wrap order-success">
  <div class="success-head">
    <div class="success-badge">✓</div>
    <h1>طلبك اتسجل، شكرًا <?= e($order['customer_name']) ?>!</h1>
    <p>هنكلمك على <?= e($order['phone']) ?> نأكد الطلب قبل ما نبعته.</p>
    <div class="order-code">
      <span>رقم الطلب</span>
      <b dir="ltr"><?= e($order['code']) ?></b>
    </div>
  </div>

  <div class="order-grid">
    <div class="order-card">
      <h3>تفاصيل الطلب</h3>
      <ul class="mini-list">
        <?php foreach ($items as $it): ?>
          <li>
            <img src="<?= e(asset('img/products/' . $it['image'])) ?>" alt="" width="56" height="56">
            <div><b><?= e($it['name']) ?></b><span><?= (int)$it['qty'] ?> × <?= e(money($it['price'])) ?><?= $it['variant_label'] !== '' ? ' · ' . e($it['variant_label']) : '' ?></span></div>
            <em><?= e(money($it['line_total'])) ?></em>
          </li>
        <?php endforeach; ?>
      </ul>
      <div class="sum-row"><span>المجموع</span><b><?= e(money($order['subtotal'])) ?></b></div>
      <div class="sum-row"><span>التوصيل</span><b><?= e(money($order['delivery_fee'])) ?></b></div>
      <?php if ((float)$order['discount'] > 0): ?><div class="sum-row discount"><span>خصم <?= e($order['coupon_code']) ?></span><b>-<?= e(money($order['discount'])) ?></b></div><?php endif; ?>
      <div class="sum-row total"><span>الإجمالي (تدفعه عند الاستلام)</span><b><?= e(money($order['total'])) ?></b></div>
    </div>

    <div class="order-card">
      <h3>التوصيل</h3>
      <p class="addr">
        <b><?= e($order['customer_name']) ?></b><br>
        <?= e($order['address']) ?><br>
        <?= e($order['city']) ?>، <?= e($order['governorate']) ?><br>
        <span dir="ltr"><?= e($order['phone']) ?></span>
      </p>
      <div class="status-pill <?= e(status_class($order['status'])) ?>"><?= e(status_label($order['status'])) ?></div>
      <p class="hint">تقدر تتابع حالة الطلب في أي وقت برقم الطلب ورقم موبايلك.</p>
      <a class="btn btn-ghost btn-block" href="<?= e(url('/track')) ?>">تتبع الطلب</a>
      <a class="btn btn-wa btn-block" target="_blank" rel="noopener"
         href="<?= e(wa_link('أهلًا، عايز أتابع طلبي رقم ' . $order['code'])) ?>">كلمنا على واتساب</a>
    </div>
  </div>

  <div class="success-foot">
    <a class="btn btn-primary" href="<?= e(url('/shop')) ?>">كمّل تسوق</a>
  </div>
</section>
