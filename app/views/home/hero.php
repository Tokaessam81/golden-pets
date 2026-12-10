<section class="hero">
  <div class="wrap hero-inner">
    <div class="hero-copy">
      <span class="eyebrow"><span class="dot"></span> محل مستلزمات حيوانات أليفة في شبين الكوم</span>
      <h1><?= strip_tags($s['title'] ?: 'كل حاجة بتاعتك <em>وبتاعة صحابك</em> اللي فروهم', '<em>') ?></h1>
      <p class="lead"><?= e($s['subtitle']) ?></p>
      <div class="hero-cta">
        <a class="btn btn-primary" href="<?= e(url('/shop')) ?>">تسوق دلوقتي
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
        </a>
        <a class="btn btn-ghost" href="<?= e(wa_link('أهلًا، محتاج مساعدة أختار')) ?>" target="_blank" rel="noopener">اسألنا على واتساب</a>
      </div>
      <ul class="hero-chips">
        <li><span class="tick">✓</span> دفع عند الاستلام</li>
        <li><span class="tick">✓</span> توصيل من يوم ليومين</li>
        <li><span class="tick">✓</span> استبدال ٣ أيام</li>
      </ul>
    </div>
    <div class="hero-art">
      <div class="blob"></div>
      <img class="hero-img" src="<?= e($heroImage) ?>" alt="جرو جولدن ريتريفر" width="520" height="520">
      <div class="float-card float-rating">
        <b>4.9</b><span>★★★★★</span><small>تقييم عملائنا</small>
      </div>
      <div class="float-card float-delivery">
        <span class="ic"><?= ui_icon('truck', 26) ?></span>
        <div><b>توصيل شبين الكوم</b><small>من ٢٥ ج.م</small></div>
      </div>
      <div class="float-card float-cod">
        <span class="ic"><?= ui_icon('cash', 26) ?></span>
        <div><b>كاش عند الاستلام</b><small>استلم واتأكد الأول</small></div>
      </div>
    </div>
  </div>
</section>

<div class="marquee" aria-hidden="true">
  <div class="marquee-track">
    <?php for ($i = 0; $i < 2; $i++): ?>
      <span>أكل قطط</span><span>•</span><span>دراي فود</span><span>•</span><span>أقفاص طيور</span><span>•</span>
      <span>أحواض أسماك</span><span>•</span><span>مستلزمات كلاب</span><span>•</span><span>توصيل لحد البيت</span><span>•</span>
    <?php endfor; ?>
  </div>
</div>
