<div class="adm-page-head">
  <div>
    <h1>أقسام الصفحة الرئيسية</h1>
    <p class="muted">عدّل العناوين، وقفل أي قسم، ورتّب ظهورهم بأسهم لفوق وتحت.</p>
  </div>
  <div class="adm-head-actions">
    <a class="btn btn-sm btn-ghost" href="<?= e(url('/admin/banners')) ?>">البانرات</a>
    <a class="btn btn-sm btn-ghost" href="<?= e(url('/')) ?>" target="_blank" rel="noopener">شوف الصفحة ↗</a>
  </div>
</div>

<form method="post" action="<?= e(url('/admin/homepage/save')) ?>">
  <?= csrf_field() ?>
  <div class="adm-table is-cards">
    <table>
      <thead><tr><th>الترتيب</th><th>القسم</th><th>العنوان</th><th>السطر التاني</th><th>ظاهر</th></tr></thead>
      <tbody>
      <?php foreach ($sections as $i => $s): ?>
        <tr>
          <td data-label="الترتيب" class="hp-order">
            <b><?= $i + 1 ?></b>
          </td>
          <td data-label="القسم"><b><?= e($labels[$s['skey']] ?? $s['skey']) ?></b></td>
          <td data-label="العنوان"><input type="text" name="title[<?= (int)$s['id'] ?>]" value="<?= e($s['title']) ?>"></td>
          <td data-label="السطر التاني"><input type="text" name="subtitle[<?= (int)$s['id'] ?>]" value="<?= e($s['subtitle']) ?>"></td>
          <td data-label="ظاهر"><input type="checkbox" name="active[<?= (int)$s['id'] ?>]" <?= (int)$s['active'] === 1 ? 'checked' : '' ?>></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="adm-form-actions">
    <button class="btn btn-primary" type="submit">حفظ الأقسام</button>
  </div>
</form>

<div class="adm-card" style="margin-top:18px">
  <h2>ترتيب الأقسام</h2>
  <ul class="adm-order-list">
    <?php foreach ($sections as $i => $s): ?>
      <li>
        <span><?= $i + 1 ?>. <?= e($labels[$s['skey']] ?? $s['skey']) ?></span>
        <form method="post" action="<?= e(url('/admin/homepage/' . $s['id'] . '/move')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="dir" value="up">
          <button class="btn btn-sm btn-ghost" type="submit" <?= $i === 0 ? 'disabled' : '' ?>>↑</button>
        </form>
        <form method="post" action="<?= e(url('/admin/homepage/' . $s['id'] . '/move')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="dir" value="down">
          <button class="btn btn-sm btn-ghost" type="submit" <?= $i === count($sections) - 1 ? 'disabled' : '' ?>>↓</button>
        </form>
      </li>
    <?php endforeach; ?>
  </ul>
</div>
