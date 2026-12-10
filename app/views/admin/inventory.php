<?php
$unit = Inventory::unitWeight($inv);
$totalKg = Inventory::totalGrams($inv) / 1000;
$looseKg = (int)$inv['loose_grams'] / 1000;
$reservedKg = (int)($reservedGrams ?? $inv['reserved_grams']) / 1000;
?>
<div class="adm-page-head">
  <p class="muted" style="margin:0">الشكاير المقفولة والسايب بيتخصموا من نفس الرصيد.</p>
  <a class="btn btn-sm btn-ghost" href="<?= e(url('/admin/products/' . $product['id'] . '/edit')) ?>">تعديل المنتج</a>
</div>

<div class="kpi-grid">
  <div class="kpi"><span>شكاير مقفولة</span><b><?= (int)$inv['sealed_units'] ?></b><small><?= e(format_grams((int)$inv['unit_weight_grams'])) ?> للشيكارة</small></div>
  <div class="kpi"><span>سايب</span><b><?= e(number_format($looseKg, 3, '.', '')) ?> كجم</b><small><?= e(format_grams((int)$inv['loose_grams'])) ?></small></div>
  <div class="kpi"><span>إجمالي المخزون</span><b><?= e(number_format($totalKg, 3, '.', '')) ?> كجم</b><small><?= (int)$inv['sealed_units'] ?> شيكارة + سايب</small></div>
  <div class="kpi"><span>محجوز (٢٤ ساعة)</span><b><?= e(number_format($reservedKg, 3, '.', '')) ?> كجم</b><small>طلبات لسه ما اتأكدتش</small></div>
</div>

<div class="adm-grid-2">
  <section class="adm-card">
    <h2>تعديل يدوي</h2>
    <form method="post" action="<?= e(url('/admin/inventory/adjust')) ?>" class="adm-form">
      <?= csrf_field() ?>
      <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
      <div class="field-row">
        <label class="field"><span>المتغير</span>
          <select name="variant_id">
            <option value="0">المنتج الأساسي</option>
            <?php foreach ($variants as $row): ?>
              <option value="<?= (int)$row['v']['id'] ?>"><?= e($row['v']['label']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="field"><span>وزن الشيكارة (جرام)</span><input type="number" name="unit_weight_grams" min="0" value="<?= (int)$inv['unit_weight_grams'] ?>"></label>
      </div>
      <div class="field-row">
        <label class="field"><span>زوّد/نقّص شكاير</span><input type="number" name="sealed_units" step="1" value="0"></label>
        <label class="field"><span>زوّد/نقّص سايب (كجم)</span><input type="number" name="loose_kg" step="0.05" value="0"></label>
      </div>
      <label class="field"><span>السبب (يتسجل في الحركات)</span><input type="text" name="note" placeholder="استلام من المورد / جرد / تالف"></label>
      <button class="btn btn-primary" type="submit">سجّل التعديل</button>
    </form>
  </section>

  <section class="adm-card">
    <h2>المتغيرات</h2>
    <?php if (!$variants): ?>
      <p class="muted">المنتج ده مالهوش متغيرات.</p>
    <?php else: ?>
      <div class="adm-table is-cards">
        <table>
          <thead><tr><th>المتغير</th><th>شكاير</th><th>سايب</th><th>الإجمالي</th></tr></thead>
          <tbody>
          <?php foreach ($variants as $row): ?>
            <?php $vi = $row['inv']; ?>
            <tr>
              <td data-label="المتغير"><?= e($row['v']['label']) ?></td>
              <td data-label="شكاير"><?= (int)$vi['sealed_units'] ?></td>
              <td data-label="سايب"><?= e(format_grams((int)$vi['loose_grams'])) ?></td>
              <td data-label="الإجمالي"><?= e(number_format(Inventory::totalGrams($vi) / 1000, 3, '.', '')) ?> كجم</td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</div>

<section class="adm-card">
  <h2>سجل الحركات</h2>
  <div class="adm-table is-cards">
    <table>
      <thead><tr><th>الوقت</th><th>الحركة</th><th>شكاير</th><th>جرامات</th><th>بعد الحركة</th><th>ملاحظة</th></tr></thead>
      <tbody>
      <?php foreach ($moves as $m): ?>
        <tr>
          <td data-label="الوقت"><?= e($m['created_at']) ?></td>
          <td data-label="الحركة"><span class="status-pill"><?= e(Inventory::kindLabel($m['kind'])) ?></span></td>
          <td data-label="شكاير"><?= (int)$m['units_delta'] ?></td>
          <td data-label="جرامات"><?= (int)$m['grams_delta'] ?></td>
          <td data-label="بعد الحركة"><?= (int)$m['sealed_after'] ?> شيكارة · <?= e(format_grams((int)$m['loose_after'])) ?></td>
          <td data-label="ملاحظة"><?= e($m['note']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$moves): ?>
        <tr><td colspan="6" class="muted">مفيش حركات لسه.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
