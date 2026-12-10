<?php $cur = $_SERVER['REQUEST_URI'] ?? '/account/rewards'; ?>
<section class="wrap acct-wrap">
  <h1>مكافآتي</h1>
  <?php require __DIR__ . '/_nav.php'; ?>

  <div class="rewards-hero">
    <span>رصيدك الحالي</span>
    <b><?= (int)$balance ?> نقطة</b>
    <small>بتكسب <?= e(rtrim(rtrim(number_format($perEgp, 2, '.', ''), '0'), '.')) ?> نقطة على كل ١٠ جنيه شراء، والنقاط بتنزل عند تأكيد الطلب.</small>
  </div>

  <div class="acct-card">
    <h2>تقدر تستبدلها دلوقتي</h2>
    <?php if (!$affordable): ?>
      <p class="muted">لسه مفيش مكافأة في متناول نقاطك. كمّل شراء وهتوصل.</p>
    <?php else: ?>
      <div class="reward-grid">
        <?php foreach ($affordable as $r): ?>
          <article class="reward-card is-on">
            <b><?= e($r['title']) ?></b>
            <small><?= e($r['type'] === 'percent' ? 'خصم ' . (float)$r['value'] . '%' : ($r['type'] === 'fixed' ? 'خصم ' . money($r['value']) : 'منتج مجاني')) ?></small>
            <span class="reward-cost"><?= (int)$r['points_cost'] ?> نقطة</span>
            <form method="post" action="<?= e(url('/account/rewards/redeem')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="reward_id" value="<?= (int)$r['id'] ?>">
              <button class="btn btn-primary btn-sm" type="submit">استبدل</button>
            </form>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <?php if ($short): ?>
  <div class="acct-card">
    <h2>فاضلك عليها</h2>
    <div class="reward-grid">
      <?php foreach ($short as $r): ?>
        <article class="reward-card">
          <b><?= e($r['title']) ?></b>
          <small><?= e($r['type'] === 'percent' ? 'خصم ' . (float)$r['value'] . '%' : ($r['type'] === 'fixed' ? 'خصم ' . money($r['value']) : 'منتج مجاني')) ?></small>
          <span class="reward-cost"><?= (int)$r['points_cost'] ?> نقطة</span>
          <span class="reward-missing">فاضلك <?= (int)$r['points_cost'] - (int)$balance ?> نقطة</span>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($redemptions): ?>
  <div class="acct-card">
    <h2>مكافآت عندك</h2>
    <ul class="acct-list">
      <?php foreach ($redemptions as $rd): ?>
        <li>
          <span><b><?= e($rd['title']) ?></b></span>
          <span class="status-pill <?= $rd['status'] === 'used' ? 'st-delivered' : 'st-pending' ?>"><?= $rd['status'] === 'used' ? 'اتستخدمت' : 'جاهزة للاستخدام' ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
    <p class="muted">بتتخصم أوتوماتيك على أول طلب.</p>
  </div>
  <?php endif; ?>

  <?php if ($ledger): ?>
  <div class="acct-card">
    <h2>سجل النقاط</h2>
    <ul class="points-ledger">
      <?php foreach ($ledger as $l): ?>
        <li>
          <span><?= e($l['reason']) ?></span>
          <b class="<?= (int)$l['delta'] >= 0 ? 'is-plus' : 'is-minus' ?>"><?= (int)$l['delta'] > 0 ? '+' : '' ?><?= (int)$l['delta'] ?></b>
          <small>الرصيد <?= (int)$l['balance_after'] ?></small>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>
</section>
