<div class="adm-page-head">
  <div>
    <h1>المكافآت والنقاط</h1>
    <p class="muted">العملاء بيكسبوا نقاط عند تأكيد الطلب، وبيستبدلوها بمكافآت.</p>
  </div>
  <a class="btn btn-sm btn-ghost" href="<?= e(url('/admin/suggestions')) ?>">أبسيل السلة ←</a>
</div>

<div class="adm-grid-2">
  <section class="adm-card">
    <h2>سياسة النقاط</h2>
    <form method="post" action="<?= e(url('/admin/settings')) ?>" class="adm-form">
      <?= csrf_field() ?>
      <div class="field-row">
        <label class="field"><span>نقاط لكل ١٠ جنيه</span><input type="number" name="points_per_10_egp" step="0.01" min="0" value="<?= e((string)$perEgp) ?>"></label>
        <label class="field"><span>صلاحية النقاط (شهور)</span><input type="number" name="points_expiry_months" min="0" value="<?= (int)$expiry ?>"></label>
      </div>
      <button class="btn btn-primary" type="submit">حفظ السياسة</button>
    </form>
  </section>

  <section class="adm-card">
    <h2><?= $edit ? 'تعديل مكافأة' : 'مكافأة جديدة' ?></h2>
    <form method="post" action="<?= e(url('/admin/rewards/save')) ?>" class="adm-form">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
      <label class="field"><span>اسم المكافأة</span><input type="text" name="title" value="<?= e($edit['title'] ?? '') ?>" required placeholder="خصم ١٠٪ على طلبك"></label>
      <div class="field-row">
        <label class="field"><span>النوع</span>
          <?php $t = $edit['type'] ?? 'fixed'; ?>
          <select name="type">
            <option value="fixed" <?= $t === 'fixed' ? 'selected' : '' ?>>خصم مبلغ ثابت</option>
            <option value="percent" <?= $t === 'percent' ? 'selected' : '' ?>>خصم نسبة</option>
            <option value="free_product" <?= $t === 'free_product' ? 'selected' : '' ?>>منتج مجاني</option>
          </select>
        </label>
        <label class="field"><span>القيمة (جنيه أو %)</span><input type="number" name="value" step="0.01" min="0" value="<?= e((string)($edit['value'] ?? 0)) ?>"></label>
      </div>
      <div class="field-row">
        <label class="field"><span>المنتج المجاني (لو النوع منتج)</span>
          <select name="product_id">
            <option value="0">—</option>
            <?php foreach ($products as $p): ?>
              <option value="<?= (int)$p['id'] ?>" <?= (int)($edit['product_id'] ?? 0) === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="field"><span>تكلفة النقاط</span><input type="number" name="points_cost" min="1" value="<?= (int)($edit['points_cost'] ?? 100) ?>" required></label>
      </div>
      <div class="field-row">
        <label class="field"><span>الترتيب</span><input type="number" name="sort" value="<?= (int)($edit['sort'] ?? 0) ?>"></label>
        <label class="check"><input type="checkbox" name="active" <?= !$edit || (int)$edit['active'] === 1 ? 'checked' : '' ?>> شغالة</label>
      </div>
      <button class="btn btn-primary" type="submit">حفظ المكافأة</button>
      <?php if ($edit): ?><a class="btn btn-ghost" href="<?= e(url('/admin/rewards')) ?>">إلغاء</a><?php endif; ?>
    </form>
  </section>
</div>

<section class="adm-card">
  <h2>المكافآت (<?= count($rewards) ?>)</h2>
  <div class="adm-table is-cards">
    <table>
      <thead><tr><th>المكافأة</th><th>النوع</th><th>القيمة</th><th>النقاط</th><th>الحالة</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rewards as $r): ?>
        <tr>
          <td data-label="المكافأة"><b><?= e($r['title']) ?></b></td>
          <td data-label="النوع"><?= e(['fixed' => 'مبلغ ثابت', 'percent' => 'نسبة', 'free_product' => 'منتج مجاني'][$r['type']] ?? $r['type']) ?></td>
          <td data-label="القيمة"><?= $r['type'] === 'percent' ? e((string)(float)$r['value']) . '%' : ($r['type'] === 'fixed' ? e(money($r['value'])) : '—') ?></td>
          <td data-label="النقاط"><?= (int)$r['points_cost'] ?></td>
          <td data-label="الحالة"><?= (int)$r['active'] === 1 ? '<span class="status-pill st-delivered">شغالة</span>' : '<span class="status-pill st-cancelled">مقفولة</span>' ?></td>
          <td class="row-actions" data-label="">
            <a class="link-more" href="<?= e(url('/admin/rewards?edit=' . $r['id'])) ?>">تعديل</a>
            <form method="post" action="<?= e(url('/admin/rewards/' . $r['id'] . '/delete')) ?>"><?= csrf_field() ?><button class="link-danger" type="submit">شيل</button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rewards): ?><tr><td colspan="6" class="muted">مفيش مكافآت لسه.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
