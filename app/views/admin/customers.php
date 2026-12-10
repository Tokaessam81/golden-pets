<div class="adm-page-head">
  <div>
    <h1>العملاء</h1>
    <p class="muted">حسابات العملاء المسجلين، وأكواد التحقق المستنية للإرسال.</p>
  </div>
  <a class="btn btn-sm btn-primary" href="<?= e(url('/admin/otp')) ?>">أكواد التحقق<?= (int)($otpPending ?? 0) > 0 ? ' (' . (int)$otpPending . ')' : '' ?></a>
</div>

<section class="adm-card">
  <h2>الحسابات (<?= count($accounts ?? []) ?>)</h2>
  <div class="adm-table is-cards">
    <table>
      <thead><tr><th>الاسم</th><th>الموبايل</th><th>الحالة</th><th>الطلبات</th><th>العناوين</th><th></th></tr></thead>
      <tbody>
      <?php foreach (($accounts ?? []) as $a): ?>
        <tr>
          <td data-label="الاسم"><b><?= e($a['name']) ?></b></td>
          <td data-label="الموبايل" dir="ltr"><?= e($a['phone']) ?></td>
          <td data-label="الحالة"><?= $a['verified_at'] ? '<span class="status-pill st-delivered">متأكد</span>' : '<span class="status-pill st-pending">لسه</span>' ?></td>
          <td data-label="الطلبات"><?= (int)$a['orders_count'] ?></td>
          <td data-label="العناوين"><?= (int)$a['addresses_count'] ?></td>
          <td class="row-actions" data-label=""><a class="link-more" href="<?= e(url('/admin/customers/' . $a['id'])) ?>">فتح ←</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($accounts)): ?><tr><td colspan="6" class="muted">مفيش حسابات لسه.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="adm-card">
  <h2>العملاء</h2>
  <div class="adm-scroll"><table class="adm-table">
    <thead><tr><th>الاسم</th><th>الموبايل</th><th>عدد الطلبات</th><th>إجمالي الشراء</th><th>آخر طلب</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($items as $c): ?>
      <tr>
        <td><b><?= e($c['customer_name']) ?></b></td>
        <td dir="ltr"><?= e($c['phone']) ?></td>
        <td><?= (int)$c['orders'] ?></td>
        <td><?= e(money($c['spent'])) ?></td>
        <td><small><?= e($c['last_order']) ?></small></td>
        <td><a class="link-more" target="_blank" rel="noopener" href="https://wa.me/2<?= e(ltrim($c['phone'], '0')) ?>">واتساب</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$items): ?><tr><td colspan="6" class="muted">مفيش عملاء لسه.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>
