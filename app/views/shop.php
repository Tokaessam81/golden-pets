<section class="page-head wrap">
  <nav class="crumbs"><a href="<?= e(url('/')) ?>">الرئيسية</a> <span>/</span> <b>المتجر</b></nav>
  <h1><?php
    $catName = '';
    foreach ($cats as $c) { if ($c['slug'] === $active) { $catName = $c['name']; } }
    echo $catName !== '' ? e($catName) : 'كل المنتجات';
  ?></h1>
  <p class="muted"><?= (int)$result['total'] ?> منتج<?= $q !== '' ? ' · بحث عن «' . e($q) . '»' : '' ?></p>
</section>

<section class="wrap shop-layout">
  <aside class="filters">
    <h3>الأقسام</h3>
    <a class="filter-link <?= $active === '' ? 'is-active' : '' ?>" href="<?= e(url('/shop')) ?>">كل المنتجات</a>
    <?php foreach ($cats as $c): ?>
      <a class="filter-link <?= $active === $c['slug'] ? 'is-active' : '' ?>" href="<?= e(url('/shop?cat=' . $c['slug'])) ?>">
        <img src="<?= e(asset('img/' . $c['icon'] . '.svg')) ?>" alt="" width="22" height="22"> <?= e($c['name']) ?>
      </a>
    <?php endforeach; ?>
    <div class="filter-note">
      <b>مش لاقي حاجة؟</b>
      <p>كلمنا على واتساب وبنقولك متوفرة ولا لأ.</p>
      <a class="btn btn-wa btn-sm" href="<?= e(wa_link('أهلًا، بتوفرولكم ')) ?>" target="_blank" rel="noopener">اسأل</a>
    </div>
  </aside>

  <div class="shop-main">
    <div class="shop-toolbar">
      <form method="get" action="<?= e(url('/shop')) ?>" class="sort-form">
        <?php if ($active !== ''): ?><input type="hidden" name="cat" value="<?= e($active) ?>"><?php endif; ?>
        <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
        <label for="sort">ترتيب:</label>
        <select name="sort" id="sort" onchange="this.form.submit()">
          <option value="featured" <?= $sort === 'featured' ? 'selected' : '' ?>>الأكثر تميزًا</option>
          <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>الأحدث</option>
          <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>الأرخص</option>
          <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>الأغلى</option>
          <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>الأعلى تقييمًا</option>
        </select>
      </form>
      <form method="get" action="<?= e(url('/shop')) ?>" class="inline-search">
        <?php if ($active !== ''): ?><input type="hidden" name="cat" value="<?= e($active) ?>"><?php endif; ?>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="ابحث داخل النتائج">
        <button class="btn btn-sm btn-dark">ابحث</button>
      </form>
    </div>

    <?php if (!$result['items']): ?>
      <div class="empty-state">
        <span class="es-ic"><?= ui_icon('leaf', 44) ?></span>
        <h3>مفيش نتائج</h3>
        <p>جرب كلمة تانية أو اختار قسم مختلف.</p>
        <a class="btn btn-primary" href="<?= e(url('/shop')) ?>">كل المنتجات</a>
      </div>
    <?php else: ?>
      <div class="prod-grid">
        <?php foreach ($result['items'] as $p): ?>
          <?php require BASE_PATH . '/app/views/partials/product-card.php'; ?>
        <?php endforeach; ?>
      </div>

      <?php if ($result['pages'] > 1): ?>
        <nav class="pager">
          <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
            <a class="<?= $i === $result['page'] ? 'is-active' : '' ?>"
               href="<?= e(url('/shop?' . http_build_query(['cat' => $active, 'q' => $q, 'sort' => $sort, 'page' => $i]))) ?>"><?= $i ?></a>
          <?php endfor; ?>
        </nav>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>
