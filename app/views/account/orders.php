<?php $cur = $_SERVER['REQUEST_URI'] ?? '/account/orders'; ?>
<section class="wrap acct-wrap">
  <h1>طلباتي</h1>
  <?php require __DIR__ . '/_nav.php'; ?>
  <?php if (!$orders): ?>
    <div class="acct-card"><p class="muted">مفيش طلبات لسه. <a href="<?= e(url('/shop')) ?>">تسوق دلوقتي</a></p></div>
  <?php else: ?>
    <div class="acct-orders">
      <?php foreach ($orders as $o): ?>
        <article class="acct-order-card">
          <div class="aoc-top">
            <b><?= e($o['code']) ?></b>
            <span class="status-pill <?= e(status_class($o['status'])) ?>"><?= e(status_label($o['status'])) ?></span>
          </div>
          <div class="aoc-mid">
            <span><?= e($o['created_at']) ?></span>
            <span><?= e($o['address_label'] ?: '—') ?></span>
            <b class="acct-money"><?= e(money($o['total'])) ?></b>
          </div>
          <div class="aoc-actions">
            <a class="btn btn-sm btn-ghost" href="<?= e(url('/account/orders/' . $o['id'])) ?>">تفاصيل الطلب</a>
            <form method="post" action="<?= e(url('/account/orders/' . $o['id'] . '/reorder')) ?>">
              <?= csrf_field() ?>
              <button class="btn btn-sm btn-primary" type="submit">اطلبه تاني</button>
            </form>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
