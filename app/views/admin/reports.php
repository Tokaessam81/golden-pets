<div class="adm-page-head">
  <div>
    <h1>التقارير</h1>
    <p class="muted">مبيعات، مخزون، نقاط، وأفضل العملاء.</p>
  </div>
  <a class="btn btn-sm btn-ghost" href="<?= e(url('/admin')) ?>">← اللوحة</a>
</div>

<div class="rep-kpis">
  <div class="rep-kpi"><span>مخزون حالي</span><b><?= (int)$stock['units'] ?> قطعة</b><small><?= (int)$stock['items'] ?> منتج · قيمة <?= e(money($stock['value'])) ?></small></div>
  <div class="rep-kpi"><span>نقاط اتصدرت</span><b><?= (int)$points['issued'] ?></b><small>اتستبدل <?= (int)$points['redeemed'] ?> · متاح <?= (int)$points['outstanding'] ?></small></div>
  <div class="rep-kpi"><span>مكافآت اتستبدلت</span><b><?= (int)$points['redemptions'] ?></b><small>مرة</small></div>
  <div class="rep-kpi"><span>أقل من الحد</span><b><?= count($low) ?></b><small>منتج محتاج تزويد</small></div>
</div>

<section class="adm-card">
  <h2>مبيعات آخر ١٤ يوم</h2>
  <div class="adm-table is-cards">
    <table>
      <thead><tr><th>اليوم</th><th>عدد الطلبات</th><th>الإجمالي</th></tr></thead>
      <tbody>
      <?php foreach ($days as $d): ?>
        <tr><td data-label="اليوم"><?= e($d['d']) ?></td><td data-label="الطلبات"><?= (int)$d['orders'] ?></td><td data-label="الإجمالي"><?= e(money($d['total'])) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$days): ?><tr><td colspan="3" class="muted">مفيش مبيعات في الفترة دي.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<div class="adm-grid-2">
  <section class="adm-card">
    <h2>الأكثر مبيعًا</h2>
    <div class="adm-table is-cards">
      <table>
        <thead><tr><th>المنتج</th><th>قطع</th><th>قيمة</th></tr></thead>
        <tbody>
        <?php foreach ($products as $p): ?>
          <tr><td data-label="المنتج"><?= e($p['name']) ?></td><td data-label="قطع"><?= (int)$p['qty'] ?></td><td data-label="قيمة"><?= e(money($p['total'])) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$products): ?><tr><td colspan="3" class="muted">مفيش مبيعات لسه.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="adm-card">
    <h2>مخزون قرب يخلص</h2>
    <?php if (!$low): ?><p class="muted">كل حاجة فوق الحد.</p><?php endif; ?>
    <ul class="adm-simple-list">
      <?php foreach ($low as $p): ?>
        <li><b><?= e($p['name']) ?></b> <small>باقي <?= (int)$p['stock'] ?> (الحد <?= (int)$p['low_stock_threshold'] ?>)</small>
          <a class="link-more" href="<?= e(url('/admin/inventory/' . (int)($p['id'] ?? 0))) ?>">المخزون</a></li>
      <?php endforeach; ?>
    </ul>
  </section>
</div>

<section class="adm-card">
  <h2>أفضل العملاء</h2>
  <div class="adm-table is-cards">
    <table>
      <thead><tr><th>العميل</th><th>الموبايل</th><th>طلبات</th><th>إجمالي</th></tr></thead>
      <tbody>
      <?php foreach ($top as $c): ?>
        <tr><td data-label="العميل"><?= e($c['customer_name']) ?></td><td data-label="الموبايل" dir="ltr"><?= e($c['phone']) ?></td><td data-label="طلبات"><?= (int)$c['orders'] ?></td><td data-label="إجمالي"><?= e(money($c['total'])) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$top): ?><tr><td colspan="4" class="muted">مفيش عملاء لسه.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
