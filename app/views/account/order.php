<?php
$steps = ['pending' => 'اتسجل', 'confirmed' => 'اتأكد', 'preparing' => 'قيد التحضير', 'shipped' => 'في الطريق', 'delivered' => 'اتسلم'];
$curStatus = (string)$order['status'];
$reached = [];
$cancelled = $curStatus === 'cancelled';
foreach ($steps as $k => $lbl) {
    if (!$cancelled) {
        $reached[$k] = true;
    }
    if ($k === $curStatus) {
        break;
    }
}
?>
<section class="wrap acct-wrap">
  <a class="link-more" href="<?= e(url('/account/orders')) ?>">← كل الطلبات</a>
  <div class="acct-order-head">
    <h1>طلب <?= e($order['code']) ?></h1>
    <span class="status-pill <?= e(status_class($order['status'])) ?>"><?= e(status_label($order['status'])) ?></span>
  </div>

  <div class="acct-card">
    <h2>حالة الطلب</h2>
    <?php if ($cancelled): ?>
      <p class="acct-note">الطلب ده اتلغى. لو محتاج حاجة كلّمنا على واتساب.</p>
    <?php else: ?>
      <ol class="track-steps">
        <?php foreach ($steps as $k => $lbl): ?>
          <li class="<?= isset($reached[$k]) ? 'is-done' : '' ?> <?= $k === $curStatus ? 'is-now' : '' ?>"><span></span><?= e($lbl) ?></li>
        <?php endforeach; ?>
      </ol>
    <?php endif; ?>
    <?php if ($history): ?>
      <ul class="acct-timeline">
        <?php foreach ($history as $h): ?>
          <li><b><?= e(status_label($h['status'])) ?></b> <span class="muted"><?= e($h['created_at']) ?></span><?php if ($h['note'] !== ''): ?> — <?= e($h['note']) ?><?php endif; ?></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>

  <div class="acct-card">
    <h2>الأصناف</h2>
    <ul class="acct-items">
      <?php foreach ($items as $it): ?>
        <li>
          <span><?= e($it['name']) ?><?= $it['variant_label'] ? ' — ' . e($it['variant_label']) : '' ?></span>
          <span class="muted">× <?= (int)$it['qty'] ?></span>
          <b><?= e(money($it['line_total'])) ?></b>
        </li>
      <?php endforeach; ?>
    </ul>
    <div class="acct-totals">
      <div><span>المجموع</span><b><?= e(money($order['subtotal'])) ?></b></div>
      <div><span>التوصيل</span><b><?= e(money($order['delivery_fee'])) ?></b></div>
      <?php if ((float)$order['discount'] > 0): ?><div><span>الخصم</span><b>−<?= e(money($order['discount'])) ?></b></div><?php endif; ?>
      <div class="grand"><span>الإجمالي</span><b><?= e(money($order['total'])) ?></b></div>
    </div>
  </div>

  <div class="acct-card">
    <h2>التوصيل</h2>
    <p><?= e($order['customer_name']) ?> · <span dir="ltr"><?= e($order['phone']) ?></span></p>
    <p class="muted"><?= e($order['governorate']) ?> — <?= e($order['city']) ?><br><?= e($order['address']) ?></p>
  </div>

  <form method="post" action="<?= e(url('/account/orders/' . $order['id'] . '/reorder')) ?>" class="acct-reorder">
    <?= csrf_field() ?>
    <button class="btn btn-primary btn-lg" type="submit">اطلب نفس الطلب تاني</button>
    <p class="muted">بنحط المتاح في السلة وتقدر تعدّل الكميات قبل ما تكمل.</p>
  </form>
</section>
