<?php
$waText = function (string $phone, string $code): string {
    $msg = 'كود التحقق بتاع جولدن بيتس: ' . $code . "\n" . 'الكود صالح ١٠ دقايق. لو مش انت اللي طلبه تجاهله.';
    return 'https://wa.me/2' . ltrim($phone, '0') . '?text=' . rawurlencode($msg);
};
?>
<div class="adm-page-head">
  <div>
    <h1>أكواد التحقق (إرسال يدوي)</h1>
    <p class="muted">كل كود جديد بيظهر هنا. ابعتة واتساب من رقم المحل بضغطة، وبعدها علّم إنة اتبعت.</p>
  </div>
</div>

<section class="adm-card">
  <div class="adm-table is-cards">
    <table>
      <thead><tr><th>الوقت</th><th>الموبايل</th><th>الغرض</th><th>الكود</th><th>الحالة</th><th>ينتهي</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <?php
          $purpose = ['register' => 'تأكيد حساب', 'reset' => 'استعادة كلمة سر'][$r['purpose']] ?? $r['purpose'];
          $expired = strtotime((string)$r['expires_at']) < time();
          $state = $r['used_at'] ? 'اتستخدم' : ($expired ? 'منتهي' : ($r['status'] === 'sent' ? 'اتبعت' : 'مستني إرسال'));
        ?>
        <tr>
          <td data-label="الوقت"><small><?= e($r['created_at']) ?></small></td>
          <td data-label="الموبايل" dir="ltr"><?= e($r['phone']) ?></td>
          <td data-label="الغرض"><?= e($purpose) ?></td>
          <td data-label="الكود"><b class="otp-code" dir="ltr"><?= e($r['code_text']) ?></b></td>
          <td data-label="الحالة"><span class="status-pill <?= $r['used_at'] || $expired ? 'st-cancelled' : 'st-pending' ?>"><?= e($state) ?></span></td>
          <td data-label="ينتهي"><small><?= e($r['expires_at']) ?></small></td>
          <td class="row-actions" data-label="">
            <?php if (!$r['used_at'] && !$expired): ?>
              <a class="btn btn-sm btn-primary" target="_blank" rel="noopener" href="<?= e($waText((string)$r['phone'], (string)$r['code_text'])) ?>">واتساب</a>
              <form method="post" action="<?= e(url('/admin/otp/' . $r['otp_id'] . '/resend')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-ghost" type="submit">علّم كمرسل</button></form>
            <?php endif; ?>
            <form method="post" action="<?= e(url('/admin/otp/' . $r['otp_id'] . '/regenerate')) ?>"><?= csrf_field() ?><button class="link-danger" type="submit">كود جديد</button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="7" class="muted">مفيش أكواد لسه.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
