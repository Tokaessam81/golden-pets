<?php /* partial: $title, $sub, $body */ ?>
<section class="wrap acct-wrap">
  <div class="acct-card">
    <h1><?= e($heading) ?></h1>
    <?php if (!empty($sub)): ?><p class="acct-sub"><?= e($sub) ?></p><?php endif; ?>
    <?= $body ?>
  </div>
</section>
