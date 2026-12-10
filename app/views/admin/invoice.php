<div class="invoice">
  <header class="inv-head">
    <div>
      <h1><?= e(setting('shop_name')) ?></h1>
      <p><?= e(setting('address')) ?><br><?= e(setting('phone')) ?></p>
    </div>
    <div class="inv-meta">
      <b>فاتورة</b>
      <span dir="ltr"><?= e($order['code']) ?></span>
      <span><?= e($order['created_at']) ?></span>
    </div>
  </header>
  <div class="inv-parties">
    <div><b>العميل</b><p><?= e($order['customer_name']) ?><br><span dir="ltr"><?= e($order['phone']) ?></span><br><?= e($order['address']) ?><br><?= e($order['city']) ?>، <?= e($order['governorate']) ?></p></div>
    <div><b>الدفع</b><p>كاش عند الاستلام<br>الحالة: <?= e(status_label($order['status'])) ?></p></div>
  </div>
  <table class="inv-table">
    <thead><tr><th>#</th><th>المنتج</th><th>السعر</th><th>الكمية</th><th>الإجمالي</th></tr></thead>
    <tbody>
    <?php $n = 1; foreach ($items as $it): ?>
      <tr><td><?= $n++ ?></td><td><?= e($it['name']) ?><?= $it['variant_label'] !== '' ? ' (' . e($it['variant_label']) . ')' : '' ?></td><td><?= e(money($it['price'])) ?></td><td><?= (int)$it['qty'] ?></td><td><?= e(money($it['line_total'])) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <div class="inv-totals">
    <div><span>المجموع</span><b><?= e(money($order['subtotal'])) ?></b></div>
    <div><span>التوصيل</span><b><?= e(money($order['delivery_fee'])) ?></b></div>
    <?php if ((float)$order['discount'] > 0): ?><div><span>خصم</span><b>-<?= e(money($order['discount'])) ?></b></div><?php endif; ?>
    <div class="inv-grand"><span>الإجمالي</span><b><?= e(money($order['total'])) ?></b></div>
  </div>
  <footer class="inv-foot">
    <button onclick="window.print()">اطبع الفاتورة</button>
    <p>شكرًا لطلبك من <?= e(setting('shop_name')) ?> 🐾</p>
  </footer>
</div>
