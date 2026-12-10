<section class="adm-card">
  <h2>العملاء</h2>
  <div class="adm-scroll"><table class="adm-table">
    <thead><tr><th>الاسم</th><th>الموبايل</th><th>عدد الطلبات</th><th>إجمالي الشراء</th><th>آخر طلب</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($items as $c): ?>
      <tr>
        <td><b><?= e($c['customer_name']) ?></b></td>
        <td dir="ltr"><?= e($c['phone']) ?></td>
        <td><?= (int)$c['orders'] ?></td>
        <td><?= e(money($c['spent'])) ?></td>
        <td><small><?= e($c['last_order']) ?></small></td>
        <td><a class="link-more" target="_blank" rel="noopener" href="https://wa.me/2<?= e(ltrim($c['phone'], '0')) ?>">واتساب</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$items): ?><tr><td colspan="6" class="muted">مفيش عملاء لسه.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>
