<section class="page-head wrap">
  <nav class="crumbs"><a href="<?= e(url('/')) ?>">الرئيسية</a> <span>/</span> <b><?= e($heading) ?></b></nav>
  <h1><?= e($heading) ?></h1>
</section>

<section class="wrap page-body">
  <?php if (!empty($blocks)): ?>
    <div class="prose">
      <?php foreach ($blocks as $b): ?>
        <h2><?= e($b['h']) ?></h2>
        <p><?= e($b['p']) ?></p>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if (!empty($faqs)): ?>
    <div class="faq-list wide">
      <?php foreach ($faqs as $q): ?>
        <details><summary><?= e($q[0]) ?></summary><p><?= e($q[1]) ?></p></details>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($page === 'contact'): ?>
    <div class="contact-grid">
      <form class="form-card" method="post" action="<?= e(url('/contact')) ?>">
        <?= csrf_field() ?>
        <h3>ابعت لنا رسالة</h3>
        <label class="field"><span>اسمك</span><input type="text" name="name" value="<?= e(old('name')) ?>" required minlength="3"></label>
        <label class="field"><span>رقم الموبايل</span><input type="tel" name="phone" value="<?= e(old('phone')) ?>" required dir="ltr" placeholder="01xxxxxxxxx"></label>
        <label class="field"><span>رسالتك</span><textarea name="message" rows="4" required><?= e(old('message')) ?></textarea></label>
        <button class="btn btn-primary btn-block">ابعت</button>
      </form>
      <div class="contact-info">
        <h3>بيانات المحل</h3>
        <ul>
          <li><span>الموبايل / واتساب</span><a href="tel:<?= e(setting('phone')) ?>" dir="ltr"><?= e(setting('phone')) ?></a></li>
          <li><span>العنوان</span><b><?= e(setting('address')) ?></b></li>
          <li><span>المواعيد</span><b><?= e(setting('hours')) ?></b></li>
          <li><span>فيسبوك</span><a href="<?= e(setting('facebook')) ?>" target="_blank" rel="noopener">صفحة جولدن بيتس</a></li>
        </ul>
        <a class="btn btn-wa btn-block" href="<?= e(wa_link('أهلًا، عايز أسأل')) ?>" target="_blank" rel="noopener">كلمنا على واتساب</a>
      </div>
    </div>
  <?php endif; ?>
</section>
