<?php $cur = $_SERVER['REQUEST_URI'] ?? '/account'; ?>
<section class="wrap acct-wrap">
  <div class="acct-head">
    <div>
      <h1>أهلًا <?= e($customer['name']) ?></h1>
      <p class="muted" dir="ltr"><?= e($customer['phone']) ?></p>
      <form class="acct-consent" method="post" action="<?= e(url('/account/marketing')) ?>">
        <?= csrf_field() ?>
        <label class="consent-check">
          <input type="checkbox" name="marketing_optin" value="1" <?= !empty($marketingOptIn) ? 'checked' : '' ?> onchange="this.form.submit()">
          <span>موافق أوصلني رسائل وعروض على رقمي. تقدر تلغي في أي وقت.</span>
        </label>
      </form>
      <p class="acct-points"><?= (int)($customer['points_balance'] ?? 0) ?> نقطة · <a href="<?= e(url('/account/rewards')) ?>">مكافآتي</a></p>
    </div>
  </div>
  <?php require __DIR__ . '/_nav.php'; ?>

  <div class="acct-grid">
    <div class="acct-card">
      <h2>آخر طلباتك</h2>
      <?php if (!$orders): ?>
        <p class="muted">لسه مفيش طلبات. <a href="<?= e(url('/shop')) ?>">ابدأ من المتجر</a></p>
      <?php else: ?>
        <ul class="acct-list">
          <?php foreach (array_slice($orders, 0, 5) as $o): ?>
            <li>
              <a href="<?= e(url('/account/orders/' . $o['id'])) ?>">
                <b><?= e($o['code']) ?></b>
                <span class="status-pill <?= e(status_class($o['status'])) ?>"><?= e(status_label($o['status'])) ?></span>
                <span class="acct-money"><?= e(money($o['total'])) ?></span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
    <div class="acct-card">
      <h2>عناوينك</h2>
      <p class="muted"><?= count($addresses) ?> عنوان محفوظ.</p>
      <a class="btn btn-sm btn-ghost" href="<?= e(url('/account/addresses')) ?>">إدارة العناوين</a>
    </div>
  </div>
</section>
