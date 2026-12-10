<div class="adm-cols">
  <section class="adm-card">
    <h2>الكوبونات</h2>
    <div class="adm-scroll"><table class="adm-table">
      <thead><tr><th>الكود</th><th>النوع</th><th>القيمة</th><th>أقل مبلغ</th><th>استخدام</th><th>الحالة</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($items as $c): ?>
        <tr>
          <td dir="ltr"><b><?= e($c['coupon_code']) ?></b></td>
          <td><?= $c['value_type'] === 'percent' ? 'نسبة' : 'مبلغ ثابت' ?></td>
          <td><?= $c['value_type'] === 'percent' ? (float)$c['value'] . '%' : e(money($c['value'])) ?></td>
          <td><?= e(money($c['min_total'])) ?></td>
          <td><?= (int)$c['uses'] ?><?= (int)$c['max_uses'] > 0 ? ' / ' . (int)$c['max_uses'] : '' ?></td>
          <td><?= (int)$c['active'] === 1 ? '<span class="status-pill st-delivered">مفعّل</span>' : '<span class="status-pill st-cancelled">موقوف</span>' ?></td>
          <td class="row-actions">
            <form method="post" action="<?= e(url('/admin/coupons/' . $c['id'] . '/delete')) ?>" onsubmit="return confirm('تشيل الكوبون؟')">
              <?= csrf_field() ?><button class="link-danger" type="submit">شيل</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$items): ?><tr><td colspan="7" class="muted">مفيش كوبونات.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </section>

  <section class="adm-card">
    <h2>كوبون جديد</h2>
    <form method="post" action="<?= e(url('/admin/coupons/save')) ?>">
      <?= csrf_field() ?>
      <label class="field"><span>الكود</span><input type="text" name="code" dir="ltr" placeholder="WELCOME10" required></label>
      <label class="field"><span>النوع</span>
        <select name="type"><option value="percent">نسبة %</option><option value="fixed">مبلغ ثابت</option></select>
      </label>
      <label class="field"><span>القيمة</span><input type="number" name="value" step="0.01" min="0" required></label>
      <label class="field"><span>أقل مبلغ للطلب</span><input type="number" name="min_total" step="0.01" min="0" value="0"></label>
      <label class="field"><span>أقصى عدد استخدام (٠ = مفتوح)</span><input type="number" name="max_uses" min="0" value="0"></label>
      <label class="field"><span>ينتهي في (اختياري)</span><input type="datetime-local" name="expires_at"></label>
      <label class="check"><input type="checkbox" name="active" checked> مفعّل</label>
      <button class="btn btn-primary btn-block">حفظ الكوبون</button>
    </form>
  </section>
</div>
