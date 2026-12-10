<div class="adm-page-head">
  <div>
    <h1>بانرات الصفحة الرئيسية</h1>
    <p class="muted">أول بانر شغال بياخد مكان صورة الهيدر، وكلهم بيظهروا تحت الهيدر.</p>
  </div>
  <a class="btn btn-sm btn-ghost" href="<?= e(url('/admin/homepage')) ?>">أقسام الرئيسية ←</a>
</div>

<div class="adm-grid-2">
  <section class="adm-card">
    <h2><?= $edit ? 'تعديل بانر' : 'بانر جديد' ?></h2>
    <form method="post" action="<?= e(url('/admin/banners/save')) ?>" class="adm-form" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
      <input type="hidden" name="existing_image" value="<?= e($edit['image'] ?? '') ?>">
      <label class="field"><span>العنوان</span><input type="text" name="title" value="<?= e($edit['title'] ?? '') ?>" required></label>
      <label class="field"><span>سطر تحت العنوان</span><input type="text" name="subtitle" value="<?= e($edit['subtitle'] ?? '') ?>"></label>
      <div class="field-row">
        <label class="field"><span>اللينك</span><input type="text" name="link" dir="ltr" value="<?= e($edit['link'] ?? '/shop') ?>" placeholder="/shop"></label>
        <label class="field"><span>نص الزرار</span><input type="text" name="cta" value="<?= e($edit['cta'] ?? '') ?>" placeholder="شوف العروض"></label>
      </div>
      <label class="field"><span>الصورة</span><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
      <?php if (!empty($edit['image'])): ?><img class="adm-thumb" src="<?= e(asset('img/' . $edit['image'])) ?>" alt=""><?php endif; ?>
      <div class="field-row">
        <label class="field"><span>الترتيب</span><input type="number" name="sort" value="<?= (int)($edit['sort'] ?? 0) ?>"></label>
        <label class="check"><input type="checkbox" name="active" <?= !$edit || (int)$edit['active'] === 1 ? 'checked' : '' ?>> شغال</label>
      </div>
      <button class="btn btn-primary" type="submit">حفظ البانر</button>
      <?php if ($edit): ?><a class="btn btn-ghost" href="<?= e(url('/admin/banners')) ?>">إلغاء</a><?php endif; ?>
    </form>
  </section>

  <section class="adm-card">
    <h2>البانرات (<?= count($banners) ?>)</h2>
    <?php if (!$banners): ?><p class="muted">مفيش بانرات. الهيدر شغال بالصورة الافتراضية.</p><?php endif; ?>
    <ul class="adm-simple-list">
      <?php foreach ($banners as $b): ?>
        <li>
          <img class="adm-thumb-sm" src="<?= e(asset('img/' . $b['image'])) ?>" alt="">
          <b><?= e($b['title']) ?></b>
          <small><?= (int)$b['active'] === 1 ? 'شغال' : 'موقوف' ?></small>
          <a class="link-more" href="<?= e(url('/admin/banners?edit=' . $b['id'])) ?>">تعديل</a>
          <form method="post" action="<?= e(url('/admin/banners/' . $b['id'] . '/delete')) ?>"><?= csrf_field() ?><button class="link-danger" type="submit">شيل</button></form>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
</div>
