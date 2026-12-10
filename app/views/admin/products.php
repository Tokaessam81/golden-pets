<form class="adm-filters" method="get" action="<?= e(url('/admin/products')) ?>">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="اسم المنتج أو الكود">
  <button class="btn btn-sm btn-dark">بحث</button>
  <span class="muted"><?= (int)$total ?> منتج</span>
</form>

<section class="adm-card">
  <table class="adm-table is-cards">
    <thead><tr><th></th><th>المنتج</th><th>القسم</th><th>السعر</th><th>المخزون</th><th>الحالة</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($items as $p): ?>
      <tr>
        <td class="thumb-cell" data-label=""><img src="<?= e(asset('img/products/' . $p['image'])) ?>" alt="" width="46" height="46" class="adm-thumb"></td>
        <td data-label="المنتج"><span><b><?= e($p['name']) ?></b><br><small class="muted" dir="ltr"><?= e($p['sku']) ?></small></span></td>
        <td data-label="القسم"><?= e($p['category_name']) ?></td>
        <td data-label="السعر"><?= e(money($p['price'])) ?><?= $p['old_price'] ? '<br><small class="muted"><s>' . e(money($p['old_price'])) . '</s></small>' : '' ?></td>
        <td data-label="المخزون"><?= (int)$p['stock'] <= 5 ? '<b class="low-stock">' . (int)$p['stock'] . '</b>' : (int)$p['stock'] ?></td>
        <td data-label="الحالة"><?= (int)$p['active'] === 1 ? '<span class="status-pill st-delivered">ظاهر</span>' : '<span class="status-pill st-cancelled">مخفي</span>' ?></td>
        <td class="row-actions" data-label="">
          <a class="link-more" href="<?= e(url('/admin/products/' . $p['id'] . '/edit')) ?>">تعديل</a>
          <a class="link-more" href="<?= e(url('/admin/inventory/' . $p['id'])) ?>">المخزون</a>
          <form method="post" action="<?= e(url('/admin/products/' . $p['id'] . '/delete')) ?>" onsubmit="return confirm('تشيل المنتج من المتجر؟')">
            <?= csrf_field() ?><button class="link-danger" type="submit">شيل</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php if ($pages > 1): ?>
    <nav class="pager">
      <?php for ($i = 1; $i <= $pages; $i++): ?>
        <a class="<?= $i === $page ? 'is-active' : '' ?>" href="<?= e(url('/admin/products?' . http_build_query(['q' => $q, 'page' => $i]))) ?>"><?= $i ?></a>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>
</section>
