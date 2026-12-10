<section class="page-head wrap">
  <nav class="crumbs"><a href="<?= e(url('/')) ?>">الرئيسية</a> <span>/</span> <b>تتبع طلبك</b></nav>
  <h1>تتبع طلبك</h1>
  <p class="muted">اكتب رقم الطلب ورقم الموبايل اللي طلبت بيه.</p>
</section>

<section class="wrap track-layout">
  <form class="form-card track-form" method="post" action="<?= e(url('/track')) ?>">
    <?= csrf_field() ?>
    <label class="field"><span>رقم الطلب</span><input type="text" name="code" placeholder="GP-000000-XXXX" dir="ltr" required></label>
    <label class="field"><span>رقم الموبايل</span><input type="tel" name="phone" placeholder="01xxxxxxxxx" dir="ltr" required></label>
    <button class="btn btn-primary btn-block">اعرض الطلب</button>
    <?php if (!empty($error)): ?><p class="form-error"><?= e($error) ?></p><?php endif; ?>
  </form>

  <?php if ($order): ?>
    <div class="track-result">
      <div class="track-head">
        <div>
          <span class="muted">طلب رقم</span>
          <b dir="ltr"><?= e($order['code']) ?></b>
        </div>
        <div class="status-pill <?= e(status_class($order['status'])) ?>"><?= e(status_label($order['status'])) ?></div>
      </div>
      <ol class="timeline">
        <?php
          $steps = ['pending' => 'اتسجل', 'confirmed' => 'اتأكد', 'shipped' => 'في الطريق', 'delivered' => 'اتسلم'];
          $order_idx = array_search($order['status'], array_keys($steps), true);
          $i = 0;
          foreach ($steps as $key => $label):
            $done = $order['status'] !== 'cancelled' && $order_idx !== false && $i <= $order_idx;
        ?>
          <li class="<?= $done ? 'is-done' : '' ?>"><span class="dot"></span><b><?= e($label) ?></b></li>
        <?php $i++; endforeach; ?>
      </ol>
      <?php if ($order['status'] === 'cancelled'): ?><p class="form-error">الطلب اتلغى. لو ده مش متوقع كلمنا على واتساب.</p><?php endif; ?>

      <ul class="mini-list">
        <?php foreach ($items as $it): ?>
          <li>
            <img src="<?= e(asset('img/products/' . $it['image'])) ?>" alt="" width="56" height="56">
            <div><b><?= e($it['name']) ?></b><span><?= (int)$it['qty'] ?> × <?= e(money($it['price'])) ?><?= $it['variant_label'] !== '' ? ' · ' . e($it['variant_label']) : '' ?></span></div>
            <em><?= e(money($it['line_total'])) ?></em>
          </li>
        <?php endforeach; ?>
      </ul>
      <div class="sum-row total"><span>الإجمالي</span><b><?= e(money($order['total'])) ?></b></div>
      <p class="hint">اتعمل في <?= e($order['created_at']) ?></p>
    </div>
  <?php endif; ?>
</section>
