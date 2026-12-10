<?php
/** الصفحة الرئيسية: الأقسام بتيجي من قاعدة البيانات بترتيبها، وكل قسم في partial لوحده. */
$heroImage = !empty($banners) ? asset('img/' . $banners[0]['image']) : asset('img/products/hero-puppy.jpg');
$allowed = ['hero', 'categories', 'featured', 'deals', 'trust', 'gallery', 'faq', 'cta'];
foreach (($sections ?? []) as $sec):
    if ((int)$sec['active'] !== 1 || !in_array($sec['skey'], $allowed, true)) {
        continue;
    }
    $s = $sec;
    require BASE_PATH . '/app/views/home/' . $sec['skey'] . '.php';
    if ($sec['skey'] === 'hero' && !empty($banners)):
        ?>
        <section class="wrap home-banners">
          <?php foreach ($banners as $b): ?>
            <a class="home-banner" href="<?= e($b['link'] !== '' ? url($b['link']) : '#') ?>">
              <img src="<?= e(asset('img/' . $b['image'])) ?>" alt="<?= e($b['title']) ?>" loading="lazy">
              <div class="hb-copy">
                <b><?= e($b['title']) ?></b>
                <?php if ($b['subtitle'] !== ''): ?><small><?= e($b['subtitle']) ?></small><?php endif; ?>
                <?php if ($b['cta'] !== ''): ?><span class="hb-cta"><?= e($b['cta']) ?></span><?php endif; ?>
              </div>
            </a>
          <?php endforeach; ?>
        </section>
        <?php
    endif;
endforeach;
