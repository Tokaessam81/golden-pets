<div class="adm-page-head">
  <div>
    <h1>العروض والخصومات</h1>
    <p class="muted">خصومات تلقائية بتتطبق لوحدها على السلة، وكوبونات بأكواد.</p>
  </div>
  <div class="adm-head-actions">
    <a class="btn btn-sm btn-ghost" href="<?= e(url('/admin/coupons')) ?>">الكوبونات</a>
    <a class="btn btn-sm btn-ghost" href="<?= e(url('/admin/homepage')) ?>">الرئيسية ←</a>
  </div>
</div>

<div class="adm-grid-2">
  <section class="adm-card">
    <h2><?= $edit ? 'تعديل عرض' : 'عرض جديد' ?></h2>
    <form method="post" action="<?= e(url('/admin/offers/save')) ?>" class="adm-form">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
      <label class="field"><span>اسم العرض</span><input type="text" name="title" value="<?= e($edit['title'] ?? '') ?>" required placeholder="خصم أول طلب ١٠٪"></label>
      <div class="field-row">
        <label class="field"><span>النوع</span>
          <?php $t = $edit['type'] ?? 'cart_total'; ?>
          <select name="type">
            <?php foreach ($types as $k => $label): ?>
              <option value="<?= e($k) ?>" <?= $t === $k ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="field"><span>طريقة الخصم</span>
          <?php $vt = $edit['value_type'] ?? 'percent'; ?>
          <select name="value_type">
            <option value="percent" <?= $vt === 'percent' ? 'selected' : '' ?>>نسبة %</option>
            <option value="fixed" <?= $vt === 'fixed' ? 'selected' : '' ?>>مبلغ ثابت</option>
          </select>
        </label>
      </div>
      <div class="field-row">
        <label class="field"><span>القيمة</span><input type="number" name="value" step="0.01" min="0" value="<?= e((string)($edit['value'] ?? 10)) ?>" required></label>
        <label class="field"><span>أقل إجمالي للسلة</span><input type="number" name="min_total" step="0.01" min="0" value="<?= e((string)($edit['min_total'] ?? 0)) ?>"></label>
      </div>
      <div class="field-row">
        <label class="field"><span>يبدأ</span><input type="datetime-local" name="starts_at" value="<?= e($edit['starts_at'] ? date('Y-m-d\TH:i', strtotime($edit['starts_at'])) : '') ?>"></label>
        <label class="field"><span>ينتهي</span><input type="datetime-local" name="ends_at" value="<?= e($edit['ends_at'] ? date('Y-m-d\TH:i', strtotime($edit['ends_at'])) : '') ?>"></label>
      </div>
      <?php $picked = array_map(fn($x) => (int)$x['target_id'], $edit['targets'] ?? []); ?>
      <label class="field"><span>المنتجات المشمولة (لنوع «منتج»)</span>
        <select name="targets_p[]" multiple size="5">
          <?php foreach ($products as $p): ?>
            <option value="<?= (int)$p['id'] ?>" <?= $t === 'product' && in_array((int)$p['id'], $picked, true) ? 'selected' : '' ?>><?= e($p['name']) ?> — <?= e(money($p['price'])) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field"><span>التصنيفات المشمولة (لنوع «تصنيف»)</span>
        <select name="targets_c[]" multiple size="4">
          <?php foreach ($cats as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= $t === 'category' && in_array((int)$c['id'], $picked, true) ? 'selected' : '' ?>><?= e($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <div class="field-row">
        <label class="field"><span>الأولوية</span><input type="number" name="priority" value="<?= (int)($edit['priority'] ?? 0) ?>"></label>
        <label class="check"><input type="checkbox" name="stackable" <?= (int)($edit['stackable'] ?? 0) === 1 ? 'checked' : '' ?>> يتجمع مع عروض تانية</label>
      </div>
      <label class="check"><input type="checkbox" name="active" <?= !$edit || (int)$edit['active'] === 1 ? 'checked' : '' ?>> شغال</label>
      <button class="btn btn-primary" type="submit">حفظ العرض</button>
      <?php if ($edit): ?><a class="btn btn-ghost" href="<?= e(url('/admin/offers')) ?>">إلغاء</a><?php endif; ?>
    </form>
    <p class="hint">القاعدة: أكبر خصم غير قابل للتجميع بيتطبق، وبعده الخصومات القابلة للتجميع. عرض «أول طلب» بيشتغل للعملاء المسجلين اللي مفيش لهم طلب مؤكد.</p>
  </section>

  <section class="adm-card">
    <h2>العروض (<?= count($offers) ?>)</h2>
    <div class="adm-table is-cards">
      <table>
        <thead><tr><th>العرض</th><th>النوع</th><th>الخصم</th><th>المدة</th><th>الحالة</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($offers as $o): ?>
          <tr>
            <td data-label="العرض"><b><?= e($o['title']) ?></b><?= (int)$o['stackable'] === 1 ? ' <small class="muted">يتجمع</small>' : '' ?></td>
            <td data-label="النوع"><?= e($types[$o['type']] ?? $o['type']) ?></td>
            <td data-label="الخصم"><?= $o['value_type'] === 'percent' ? (float)$o['value'] . '%' : e(money($o['value'])) ?></td>
            <td data-label="المدة"><small><?= e($o['starts_at'] ?: 'دلوقتي') ?> → <?= e($o['ends_at'] ?: 'مفتوح') ?></small></td>
            <td data-label="الحالة"><?= (int)$o['active'] === 1 ? '<span class="status-pill st-delivered">شغال</span>' : '<span class="status-pill st-cancelled">موقوف</span>' ?></td>
            <td class="row-actions" data-label="">
              <a class="link-more" href="<?= e(url('/admin/offers?edit=' . $o['id'])) ?>">تعديل</a>
              <form method="post" action="<?= e(url('/admin/offers/' . $o['id'] . '/delete')) ?>"><?= csrf_field() ?><button class="link-danger" type="submit">شيل</button></form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$offers): ?><tr><td colspan="6" class="muted">مفيش عروض لسه.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>
