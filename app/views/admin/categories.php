<div class="adm-cols">
  <section class="adm-card">
    <h2>الأقسام</h2>
    <div class="adm-scroll"><table class="adm-table">
      <thead><tr><th>الاسم</th><th>اللينك</th><th>الترتيب</th><th>الحالة</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($items as $c): ?>
        <tr>
          <td><b><?= e($c['name']) ?></b><br><small class="muted"><?= e($c['tagline']) ?></small></td>
          <td dir="ltr"><small><?= e($c['slug']) ?></small></td>
          <td><?= (int)$c['sort'] ?></td>
          <td><?= (int)$c['active'] === 1 ? '<span class="status-pill st-delivered">ظاهر</span>' : '<span class="status-pill st-cancelled">مخفي</span>' ?></td>
          <td class="row-actions">
            <form method="post" action="<?= e(url('/admin/categories/' . $c['id'] . '/delete')) ?>" onsubmit="return confirm('تشيل القسم؟')">
              <?= csrf_field() ?><button class="link-danger" type="submit">شيل</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </section>

  <section class="adm-card">
    <h2>ضيف / عدّل قسم</h2>
    <form method="post" action="<?= e(url('/admin/categories/save')) ?>">
      <?= csrf_field() ?>
      <label class="field"><span>اسم القسم</span><input type="text" name="name" required></label>
      <label class="field"><span>اللينك (إنجليزي)</span><input type="text" name="slug" dir="ltr" placeholder="dogs" required></label>
      <label class="field"><span>وصف قصير</span><input type="text" name="tagline" placeholder="أكل، ألعاب، ومستلزمات"></label>
      <label class="field"><span>الأيقونة</span>
        <select name="icon">
          <?php foreach (['icon-dog', 'icon-cat', 'icon-bird', 'icon-fish', 'icon-rodent', 'icon-paw'] as $ic): ?>
            <option value="<?= e($ic) ?>"><?= e($ic) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field"><span>الترتيب</span><input type="number" name="sort" value="0"></label>
      <label class="check"><input type="checkbox" name="active" checked> ظاهر</label>
      <button class="btn btn-primary btn-block">حفظ القسم</button>
    </form>
  </section>
</div>
