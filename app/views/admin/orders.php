<form class="adm-filters" method="get" action="<?= e(url('/admin/orders')) ?>">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="رقم الطلب / موبايل / اسم">
  <select name="status" onchange="this.form.submit()">
    <option value="">كل الحالات</option>
    <?php foreach (statuses() as $k => $label): ?>
      <option value="<?= e($k) ?>" <?= $status === $k ? 'selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn btn-sm btn-dark">بحث</button>
  <span class="muted"><?= (int)$result['total'] ?> طلب</span>
</form>

<section class="adm-card">
  <table class="adm-table is-cards">
    <thead><tr><th>الطلب</th><th>التاريخ</th><th>العميل</th><th>المحافظة</th><th>الإجمالي</th><th>الحالة</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($result['items'] as $o): ?>
      <tr>
        <td dir="ltr" data-label="رقم الطلب"><b><?= e($o['code']) ?></b></td>
        <td data-label="التاريخ"><small><?= e($o['created_at']) ?></small></td>
        <td data-label="العميل"><span><?= e($o['customer_name']) ?><br><small class="muted" dir="ltr"><?= e($o['phone']) ?></small></span></td>
        <td data-label="المحافظة"><?= e($o['governorate']) ?></td>
        <td data-label="الإجمالي"><b><?= e(money($o['total'])) ?></b></td>
        <td data-label="الحالة"><span class="status-pill <?= e(status_class($o['status'])) ?>"><?= e(status_label($o['status'])) ?></span></td>
        <td class="row-actions" data-label=""><a class="link-more" href="<?= e(url('/admin/orders/' . $o['id'])) ?>">فتح الطلب ←</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$result['items']): ?><tr><td colspan="7" class="muted" data-label="">مفيش طلبات بالفلتر ده.</td></tr><?php endif; ?>
    </tbody>
  </table>
  <?php if ($result['pages'] > 1): ?>
    <nav class="pager">
      <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
        <a class="<?= $i === $result['page'] ? 'is-active' : '' ?>" href="<?= e(url('/admin/orders?' . http_build_query(['status' => $status, 'q' => $q, 'page' => $i]))) ?>"><?= $i ?></a>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>
</section>
