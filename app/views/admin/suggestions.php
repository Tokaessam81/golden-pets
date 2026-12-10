<div class="adm-page-head">
  <div>
    <h1>أبسيل السلة</h1>
    <p class="muted">المنتجات دي بتظهر للعميل جوه السلة كاقتراحات بضغطة إضافة.</p>
  </div>
  <a class="btn btn-sm btn-ghost" href="<?= e(url('/admin/rewards')) ?>">المكافآت ←</a>
</div>

<div class="adm-grid-2">
  <section class="adm-card">
    <h2>ضيف منتج للأبسيل</h2>
    <form method="post" action="<?= e(url('/admin/suggestions/save')) ?>" class="adm-form">
      <?= csrf_field() ?>
      <label class="field"><span>المنتج</span>
        <select name="product_id" required>
          <option value="0">اختار منتج</option>
          <?php foreach ($products as $p): ?>
            <option value="<?= (int)$p['id'] ?>"><?= e($p['name']) ?> — <?= e(money($p['price'])) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field"><span>الترتيب</span><input type="number" name="sort" value="0"></label>
      <button class="btn btn-primary" type="submit">ضيف</button>
    </form>
  </section>

  <section class="adm-card">
    <h2>الاقتراحات الحالية (<?= count($rows) ?>)</h2>
    <?php if (!$rows): ?><p class="muted">مفيش اقتراحات.</p><?php endif; ?>
    <ul class="adm-simple-list">
      <?php foreach ($rows as $r): ?>
        <li>
          <b><?= e($r['name'] ?? 'منتج محذوف') ?></b> <small><?= e(money($r['price'] ?? 0)) ?></small>
          <form method="post" action="<?= e(url('/admin/suggestions/' . $r['id'] . '/delete')) ?>"><?= csrf_field() ?><button class="link-danger" type="submit">شيل</button></form>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
</div>
