<?php $cur = $_SERVER['REQUEST_URI'] ?? '/account/addresses'; ?>
<section class="wrap acct-wrap">
  <h1>عناويني</h1>
  <?php require __DIR__ . '/_nav.php'; ?>

  <div class="acct-grid">
    <div class="acct-card">
      <h2>العناوين المحفوظة</h2>
      <?php if (!$addresses): ?>
        <p class="muted">مفيش عناوين. ضيف أول عنوان من الفورم.</p>
      <?php else: ?>
        <ul class="acct-addresses">
          <?php foreach ($addresses as $a): ?>
            <li>
              <div>
                <b><?= e($a['label'] ?: 'عنوان') ?></b>
                <?php if ((int)$a['is_default'] === 1): ?><span class="status-pill st-delivered">أساسي</span><?php endif; ?>
                <div class="muted"><?= e($a['receiver']) ?> · <span dir="ltr"><?= e($a['phone']) ?></span></div>
                <div class="muted"><?= e($a['governorate']) ?> — <?= e($a['city']) ?>، <?= e($a['address']) ?></div>
              </div>
              <div class="addr-actions">
                <a class="btn btn-sm btn-ghost" href="<?= e(url('/account/addresses?edit=' . $a['id'])) ?>">تعديل</a>
                <?php if ((int)$a['is_default'] !== 1): ?>
                  <form method="post" action="<?= e(url('/account/addresses/default')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="btn btn-sm btn-ghost" type="submit">خليه أساسي</button></form>
                <?php endif; ?>
                <form method="post" action="<?= e(url('/account/addresses/delete')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="link-danger" type="submit">شيل</button></form>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>

    <div class="acct-card">
      <h2><?= $edit ? 'تعديل عنوان' : 'عنوان جديد' ?></h2>
      <form method="post" action="<?= e(url('/account/addresses/save')) ?>" class="acct-form">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
        <div class="field-row">
          <label class="field"><span>اسم العنوان</span><input type="text" name="label" value="<?= e($edit['label'] ?? ($old['label'] ?? '')) ?>" placeholder="البيت / الشغل"></label>
          <label class="field"><span>اسم المستلم</span><input type="text" name="receiver" value="<?= e($edit['receiver'] ?? ($old['receiver'] ?? ($customer['name']))) ?>" required></label>
        </div>
        <div class="field-row">
          <label class="field"><span>موبايل المستلم</span><input type="tel" name="phone" value="<?= e($edit['phone'] ?? ($old['phone'] ?? ($customer['phone']))) ?>" required dir="ltr"></label>
          <label class="field"><span>المحافظة</span>
            <select name="governorate" required>
              <?php foreach ($governorates as $g): ?>
                <option value="<?= e($g) ?>" <?= ($edit['governorate'] ?? ($old['governorate'] ?? '')) === $g ? 'selected' : '' ?>><?= e($g) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
        </div>
        <label class="field"><span>المدينة / المركز</span><input type="text" name="city" value="<?= e($edit['city'] ?? ($old['city'] ?? '')) ?>" required></label>
        <label class="field"><span>العنوان بالتفصيل</span><textarea name="address" rows="3" required><?= e($edit['address'] ?? ($old['address'] ?? '')) ?></textarea></label>
        <label class="field"><span>ملاحظات (اختياري)</span><input type="text" name="notes" value="<?= e($edit['notes'] ?? ($old['notes'] ?? '')) ?>"></label>
        <button class="btn btn-primary" type="submit">حفظ العنوان</button>
        <?php if ($edit): ?><a class="btn btn-ghost" href="<?= e(url('/account/addresses')) ?>">إلغاء</a><?php endif; ?>
      </form>
    </div>
  </div>
</section>
