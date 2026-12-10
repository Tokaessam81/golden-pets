<div class="adm-cols">
  <section class="adm-card">
    <div class="adm-card-head">
      <h2>طلب <span dir="ltr"><?= e($order['code']) ?></span></h2>
      <a class="link-more" href="<?= e(url('/admin/orders/' . $order['id'] . '/invoice')) ?>" target="_blank">فاتورة للطباعة ↗</a>
    </div>
    <div class="adm-scroll"><table class="adm-table">
      <thead><tr><th>المنتج</th><th>السعر</th><th>الكمية</th><th>الإجمالي</th></tr></thead>
      <tbody>
      <?php foreach ($items as $it): ?>
        <tr>
          <td><?= e($it['name']) ?><?= $it['variant_label'] !== '' ? ' <small class="muted">(' . e($it['variant_label']) . ')</small>' : '' ?></td>
          <td><?= e(money($it['price'])) ?></td>
          <td><?= (int)$it['qty'] ?></td>
          <td><?= e(money($it['line_total'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <div class="order-totals">
      <div class="sum-row"><span>المجموع</span><b><?= e(money($order['subtotal'])) ?></b></div>
      <div class="sum-row"><span>التوصيل</span><b><?= e(money($order['delivery_fee'])) ?></b></div>
      <?php if ((float)$order['discount'] > 0): ?><div class="sum-row discount"><span>خصم <?= e($order['coupon_code']) ?></span><b>-<?= e(money($order['discount'])) ?></b></div><?php endif; ?>
      <div class="sum-row total"><span>الإجمالي</span><b><?= e(money($order['total'])) ?></b></div>
      <div class="sum-row"><span>طريقة الدفع</span><b>كاش عند الاستلام</b></div>
    </div>
  </section>

  <section class="adm-card">
    <h2>العميل والتوصيل</h2>
    <p class="addr">
      <b><?= e($order['customer_name']) ?></b><br>
      <span dir="ltr"><?= e($order['phone']) ?></span>
      <?php if ($order['phone_alt'] !== ''): ?><br><span dir="ltr"><?= e($order['phone_alt']) ?></span><?php endif; ?>
      <br><?= e($order['address']) ?><br><?= e($order['city']) ?>، <?= e($order['governorate']) ?>
    </p>
    <?php if ($order['notes'] !== ''): ?><p class="note-box">ملاحظات: <?= e($order['notes']) ?></p><?php endif; ?>
    <div class="adm-actions">
      <a class="btn btn-sm btn-wa" target="_blank" rel="noopener" href="https://wa.me/2<?= e(ltrim(normalize_phone($order['phone']), '0')) ?>?text=<?= rawurlencode('أهلًا ' . $order['customer_name'] . '، بخصوص طلبك رقم ' . $order['code']) ?>">واتساب العميل</a>
      <a class="btn btn-sm btn-ghost" href="tel:<?= e($order['phone']) ?>">اتصال</a>
    </div>

    <h3>تغيير الحالة</h3>
    <form method="post" action="<?= e(url('/admin/orders/' . $order['id'] . '/status')) ?>" class="status-form">
      <?= csrf_field() ?>
      <select name="status">
        <?php foreach (statuses() as $k => $label): ?>
          <option value="<?= e($k) ?>" <?= $order['status'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <input type="text" name="note" placeholder="ملاحظة (اختياري)">
      <button class="btn btn-sm btn-primary">حفظ</button>
    </form>

    <h3>سجل الحالة</h3>
    <ul class="hist">
      <?php foreach (array_reverse($history) as $h): ?>
        <li><b><?= e(status_label($h['status'])) ?></b> <small><?= e($h['created_at']) ?></small><?= $h['note'] !== '' ? '<br><small class="muted">' . e($h['note']) . '</small>' : '' ?></li>
      <?php endforeach; ?>
    </ul>
  </section>
</div>
