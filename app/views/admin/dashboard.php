<section class="kpi-grid">
  <div class="kpi"><span>طلبات النهاردة</span><b><?= (int)$stats['orders_today'] ?></b><small>إجمالي <?= (int)$stats['orders_total'] ?> طلب</small></div>
  <div class="kpi kpi-gold"><span>مبيعات الشهر</span><b><?= e(money($stats['revenue_month'])) ?></b><small>متوسط الطلب <?= e(money($stats['avg_order'])) ?></small></div>
  <div class="kpi kpi-warn"><span>مستنية تأكيد</span><b><?= (int)$stats['orders_pending'] ?></b><small>محتاجة متابعة</small></div>
  <div class="kpi"><span>عملاء</span><b><?= (int)$stats['customers'] ?></b><small><?= (int)$stats['products'] ?> منتج في المتجر</small></div>
</section>

<div class="adm-cols">
  <section class="adm-card">
    <div class="adm-card-head"><h2>آخر الطلبات</h2><a class="link-more" href="<?= e(url('/admin/orders')) ?>">كل الطلبات ←</a></div>
    <table class="adm-table is-cards">
      <thead><tr><th>الطلب</th><th>العميل</th><th>الإجمالي</th><th>الحالة</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($orders as $o): ?>
        <tr>
          <td dir="ltr" data-label="رقم الطلب"><b><?= e($o['code']) ?></b></td>
          <td data-label="العميل"><span><?= e($o['customer_name']) ?><br><small class="muted" dir="ltr"><?= e($o['phone']) ?></small></span></td>
          <td data-label="الإجمالي"><b><?= e(money($o['total'])) ?></b></td>
          <td data-label="الحالة"><span class="status-pill <?= e(status_class($o['status'])) ?>"><?= e(status_label($o['status'])) ?></span></td>
          <td class="row-actions" data-label=""><a class="link-more" href="<?= e(url('/admin/orders/' . $o['id'])) ?>">فتح ←</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$orders): ?><tr><td colspan="5" class="muted" data-label="">مفيش طلبات لسه.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </section>

  <section class="adm-card">
    <div class="adm-card-head"><h2>الأكثر مبيعًا</h2></div>
    <?php if ($top): ?>
      <ol class="adm-rank">
        <?php foreach ($top as $t): ?>
          <li><span><?= e($t['name']) ?></span><b><?= (int)$t['sold'] ?> قطعة</b></li>
        <?php endforeach; ?>
      </ol>
    <?php else: ?><p class="muted">لسه مفيش مبيعات.</p><?php endif; ?>
  </section>
</div>

<section class="adm-card">
  <div class="adm-card-head"><h2>مخزون قرب يخلص</h2><a class="link-more" href="<?= e(url('/admin/products')) ?>">كل المنتجات ←</a></div>
  <div class="low-grid">
    <?php foreach ($low as $p): if ((int)$p['stock'] > 5) { continue; } ?>
      <a class="low-item" href="<?= e(url('/admin/products/' . $p['id'] . '/edit')) ?>">
        <img src="<?= e(asset('img/products/' . $p['image'])) ?>" alt="" width="44" height="44">
        <div><b><?= e($p['name']) ?></b><small><?= (int)$p['stock'] ?> في المخزن</small></div>
      </a>
    <?php endforeach; ?>
  </div>
</section>
