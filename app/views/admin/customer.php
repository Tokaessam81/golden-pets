<div class="adm-page-head">
  <div>
    <h1><?= e($customer['name']) ?></h1>
    <p class="muted" dir="ltr"><?= e($customer['phone']) ?></p>
  </div>
  <a class="btn btn-sm btn-ghost" href="<?= e(url('/admin/customers')) ?>">← كل العملاء</a>
</div>

<div class="adm-grid-2">
  <section class="adm-card">
    <h2>بيانات الحساب</h2>
    <p>الحالة: <?= $customer['verified_at'] ? '<span class="status-pill st-delivered">متأكد</span>' : '<span class="status-pill st-pending">لسه ما اتأكدش</span>' ?></p>
    <p class="muted">اتسجل: <?= e($customer['created_at']) ?></p>
    <a class="btn btn-sm btn-ghost" target="_blank" rel="noopener" href="https://wa.me/2<?= e(ltrim((string)$customer['phone'], '0')) ?>">واتساب العميل</a>
  </section>
  <section class="adm-card">
    <h2>نقاط الولاء</h2>
    <p class="points-big"><?= (int)($points ?? 0) ?> <small>نقطة</small></p>
    <?php if (!empty($ledger)): ?>
      <ul class="points-ledger">
        <?php foreach ($ledger as $l): ?>
          <li><span><?= e($l['reason']) ?></span><b class="<?= (int)$l['delta'] >= 0 ? 'is-plus' : 'is-minus' ?>"><?= (int)$l['delta'] > 0 ? '+' : '' ?><?= (int)$l['delta'] ?></b><small><?= (int)$l['balance_after'] ?></small></li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?><p class="muted">مفيش حركات نقاط.</p><?php endif; ?>
    <?php if (!empty($redemptions)): ?>
      <h3>مكافآت مستبدلة</h3>
      <ul class="adm-simple-list">
        <?php foreach ($redemptions as $rd): ?>
          <li><b><?= e($rd['title']) ?></b> <small><?= e($rd['status']) ?></small></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
  <section class="adm-card">
    <h2>العناوين (<?= count($addresses) ?>)</h2>
    <?php if (!$addresses): ?><p class="muted">مفيش عناوين محفوظة.</p><?php endif; ?>
    <ul class="adm-simple-list">
      <?php foreach ($addresses as $a): ?>
        <li>
          <b><?= e($a['label'] ?: 'عنوان') ?></b> <?= (int)$a['is_default'] === 1 ? '<span class="status-pill st-delivered">أساسي</span>' : '' ?>
          <div class="muted"><?= e($a['receiver']) ?> · <span dir="ltr"><?= e($a['phone']) ?></span></div>
          <div class="muted"><?= e($a['governorate']) ?> — <?= e($a['city']) ?>، <?= e($a['address']) ?></div>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
</div>

<section class="adm-card">
  <h2>طلبات العميل</h2>
  <div class="adm-table is-cards">
    <table>
      <thead><tr><th>الطلب</th><th>التاريخ</th><th>الإجمالي</th><th>الحالة</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($orders as $o): ?>
        <tr>
          <td data-label="الطلب"><b><?= e($o['code']) ?></b></td>
          <td data-label="التاريخ"><small><?= e($o['created_at']) ?></small></td>
          <td data-label="الإجمالي"><?= e(money($o['total'])) ?></td>
          <td data-label="الحالة"><span class="status-pill <?= e(status_class($o['status'])) ?>"><?= e(status_label($o['status'])) ?></span></td>
          <td class="row-actions" data-label=""><a class="link-more" href="<?= e(url('/admin/orders/' . $o['id'])) ?>">فتح ←</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$orders): ?><tr><td colspan="5" class="muted">مفيش طلبات.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
