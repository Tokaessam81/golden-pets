<section class="hero">
  <div class="wrap hero-inner">
    <div class="hero-copy">
      <span class="eyebrow"><span class="dot"></span> محل مستلزمات حيوانات أليفة في شبين الكوم</span>
      <h1>كل حاجة بتاعتك <em>وبتاعة صحابك</em> اللي فروهم</h1>
      <p class="lead">أكل مختار بعناية، مستلزمات أصلية، ونصيحة من ناس بتربي حيوانات فعلًا. اطلب وادفع كاش لما تستلم.</p>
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
      <img class="hero-img" src="<?= e(asset('img/products/hero-puppy.jpg')) ?>" alt="جرو جولدن ريتريفر" width="520" height="520">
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

<section class="section wrap">
  <div class="section-head">
    <div>
      <span class="eyebrow">اختار قسمك</span>
      <h2>بتدور على حاجة لمين؟</h2>
    </div>
    <a class="link-more" href="<?= e(url('/shop')) ?>">شوف كل المنتجات ←</a>
  </div>
  <div class="cat-rail">
    <?php foreach ($cats as $c): ?>
      <a class="cat-chip reveal" href="<?= e(url('/shop?cat=' . $c['slug'])) ?>">
        <span class="cat-ic">
          <img src="<?= e(asset('img/' . $c['icon'] . '.svg')) ?>" alt="" width="40" height="40">
        </span>
        <b><?= e($c['name']) ?></b>
        <small><?= e($c['tagline']) ?></small>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<section class="section wrap">
  <div class="section-head">
    <div>
      <span class="eyebrow">الأكثر طلبًا</span>
      <h2>حاجات الكل بياخدها</h2>
    </div>
    <a class="link-more" href="<?= e(url('/shop?sort=rating')) ?>">كل الأكثر مبيعًا ←</a>
  </div>
  <div class="prod-grid">
    <?php foreach ($featured as $p): ?>
      <?php require BASE_PATH . '/app/views/partials/product-card.php'; ?>
    <?php endforeach; ?>
  </div>
</section>

<section class="band-deals">
  <div class="wrap band-inner">
    <div class="band-copy">
      <span class="eyebrow light">عروض الأسبوع</span>
      <h2>أسعار أقل، ونفس الجودة</h2>
      <p>خصومات على أكتر الحاجات اللي بتتطلب. العرض ساري لحد ما الكمية تخلص.</p>
      <a class="btn btn-dark" href="<?= e(url('/shop?sort=price_asc')) ?>">شوف العروض</a>
    </div>
    <div class="band-cards">
      <?php foreach (array_slice($deals, 0, 2) as $p): ?>
        <a class="mini-card" href="<?= e(url('/product/' . $p['slug'])) ?>">
          <img src="<?= e(asset('img/products/' . $p['image'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy" width="120" height="120">
          <div><b><?= e($p['name']) ?></b><span><?= e(money($p['price'])) ?></span></div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section wrap">
  <div class="section-head">
    <div>
      <span class="eyebrow">ليه جولدن بيتس</span>
      <h2>مش بس محل، ده حد بيفهم في اللي بتربيه</h2>
    </div>
  </div>
  <div class="why-grid">
    <div class="why-card reveal"><span class="why-ic"><?= ui_icon('cash', 30) ?></span><h3>دفع عند الاستلام</h3><p>بتستلم، تتأكد من طلبك، وبعدين تدفع. مفيش دفع أونلاين ولا بيانات كارت.</p></div>
    <div class="why-card reveal"><span class="why-ic"><?= ui_icon('truck', 30) ?></span><h3>توصيل سريع</h3><p>شبين الكوم في نفس اليوم لو الطلب بدري، وباقي المنوفية من يوم ليومين.</p></div>
    <div class="why-card reveal"><span class="why-ic"><?= ui_icon('vet', 30) ?></span><h3>نصيحة قبل ما تشتري</h3><p>قول لنا نوع الحيوان وعمره ومشكلته، وهنرشح لك الأنسب بدل ما تشتري حاجة مش هتنفع.</p></div>
    <div class="why-card reveal"><span class="why-ic"><?= ui_icon('swap', 30) ?></span><h3>استبدال ٣ أيام</h3><p>لو المنتج مقفول ووصل فيه مشكلة، بنستبدله من غير لف ودوران.</p></div>
  </div>
</section>

<section class="section wrap gallery-section">
  <div class="section-head">
    <div>
      <span class="eyebrow">من المحل</span>
      <h2>حاجات بتفرّح صحابنا</h2>
    </div>
  </div>
  <div class="gallery">
    <figure class="g1 reveal"><img src="<?= e(asset('img/products/hero-cat.jpg')) ?>" alt="قطة صغيرة" loading="lazy"><figcaption>قطط</figcaption></figure>
    <figure class="g2 reveal"><img src="<?= e(asset('img/products/hero-pets.jpg')) ?>" alt="قطة وكلب" loading="lazy"><figcaption>صحاب من نوع مختلف</figcaption></figure>
    <figure class="g3 reveal"><img src="<?= e(asset('img/products/about-vet.jpg')) ?>" alt="قطة عند الدكتور" loading="lazy"><figcaption>متابعة صحية</figcaption></figure>
    <figure class="g4 reveal"><img src="<?= e(asset('img/products/dog-bed.jpg')) ?>" alt="كلب نايم في سريره" loading="lazy"><figcaption>راحة</figcaption></figure>
  </div>
</section>

<section class="section wrap">
  <div class="faq-teaser">
    <div class="faq-copy">
      <span class="eyebrow">أسئلة بتتكرر</span>
      <h2>محتاج تعرف حاجة؟</h2>
      <p>أغلب اللي بيسألونا عليه لقيته هنا. ولو مش لاقي إجابة، واتساب مفتوح.</p>
      <a class="btn btn-primary" href="<?= e(url('/faq')) ?>">كل الأسئلة</a>
    </div>
    <div class="faq-list">
      <details><summary>الدفع إزاي؟</summary><p>كاش عند الاستلام بس. بتدفع للمندوب لما تستلم.</p></details>
      <details><summary>بتوصلوا بره المنوفية؟</summary><p>أيوه، لكل المحافظات، والرسوم بتظهر قبل تأكيد الطلب.</p></details>
      <details><summary>الاستبدال إزاي؟</summary><p>لو المنتج مقفول ووصل فيه مشكلة، استبدله خلال ٣ أيام.</p></details>
      <details><summary>بتساعدوني أختار أكل مناسب؟</summary><p>أيوه، كلمنا واتساب وقول لنا عمر الحيوان وأي حساسية عنده.</p></details>
    </div>
  </div>
</section>

<section class="cta-band">
  <div class="wrap cta-inner">
    <div>
      <h2>مش عارف تختار إيه لصاحبك اللي فرو؟</h2>
      <p>ابعت لنا صورة أو قول لنا نوعه وعمره، وهنرشح لك الأكل والمستلزمات المناسبة.</p>
    </div>
    <a class="btn btn-wa" href="<?= e(wa_link('أهلًا، محتاج ترشيح لمنتج')) ?>" target="_blank" rel="noopener">كلمنا على واتساب</a>
  </div>
</section>
