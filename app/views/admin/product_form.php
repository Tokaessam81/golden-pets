<?php $isEdit = $product !== null; ?>
<form class="adm-form" method="post" action="<?= e(url('/admin/products/save')) ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= $isEdit ? (int)$product['id'] : 0 ?>">
  <input type="hidden" name="existing_image" value="<?= e($isEdit ? $product['image'] : '') ?>">

  <div class="adm-cols">
    <section class="adm-card">
      <h2>بيانات المنتج</h2>
      <label class="field"><span>اسم المنتج</span><input type="text" name="name" value="<?= e($isEdit ? $product['name'] : '') ?>" required></label>
      <div class="field-row">
        <label class="field"><span>القسم</span>
          <select name="category_id" required>
            <?php foreach ($cats as $c): ?>
              <option value="<?= (int)$c['id'] ?>" <?= $isEdit && (int)$product['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="field"><span>كود المنتج (SKU)</span><input type="text" name="sku" value="<?= e($isEdit ? $product['sku'] : '') ?>" dir="ltr"></label>
      </div>
      <div class="field-row">
        <label class="field"><span>السعر (ج.م)</span><input type="number" name="price" step="0.01" min="0" value="<?= e($isEdit ? $product['price'] : '') ?>" required></label>
        <label class="field"><span>قبل الخصم (اختياري)</span><input type="number" name="old_price" step="0.01" min="0" value="<?= e($isEdit && $product['old_price'] ? $product['old_price'] : '') ?>"></label>
        <label class="field"><span>المخزون</span><input type="number" name="stock" min="0" value="<?= e($isEdit ? $product['stock'] : '20') ?>" required></label>
        <label class="field"><span>حد التنبيه للمخزون</span><input type="number" name="low_stock_threshold" min="0" value="<?= e($isEdit ? ($product['low_stock_threshold'] ?? 5) : 5) ?>"><small class="muted">لما المخزون يوصل للرقم ده المنتج يظهر في قائمة النواقص.</small></label>
      </div>
      <label class="field"><span>وصف قصير (يظهر في الكارت)</span><input type="text" name="short_desc" value="<?= e($isEdit ? $product['short_desc'] : '') ?>" maxlength="400"></label>
      <label class="field"><span>الوصف الكامل</span><textarea name="description" rows="6"><?= e($isEdit ? $product['description'] : '') ?></textarea></label>
      <div class="field-row">
        <label class="field"><span>لينك المنتج (إنجليزي)</span><input type="text" name="slug" value="<?= e($isEdit ? $product['slug'] : '') ?>" dir="ltr" placeholder="royal-canin-maxi"></label>
        <label class="field"><span>شارة (اختياري)</span><input type="text" name="badge" value="<?= e($isEdit ? $product['badge'] : '') ?>" placeholder="جديد / الأكثر مبيعًا"></label>
      </div>
      <div class="field-row">
        <label class="field"><span>التقييم (٠-٥)</span><input type="number" name="rating" step="0.1" min="0" max="5" value="<?= e($isEdit ? $product['rating'] : '4.5') ?>"></label>
        <label class="field"><span>عدد التقييمات</span><input type="number" name="reviews_count" min="0" value="<?= e($isEdit ? $product['reviews_count'] : '0') ?>"></label>
      </div>
      <div class="checks">
        <label><input type="checkbox" name="featured" <?= $isEdit && (int)$product['featured'] === 1 ? 'checked' : '' ?>> يظهر في «الأكثر طلبًا»</label>
        <label><input type="checkbox" name="active" <?= !$isEdit || (int)$product['active'] === 1 ? 'checked' : '' ?>> ظاهر في المتجر</label>
      </div>
    </section>

    <section class="adm-card">
      <h2>الصورة</h2>
      <div class="img-preview">
        <?php if ($isEdit && $product['image'] !== ''): ?>
          <img src="<?= e(asset('img/products/' . $product['image'])) ?>" alt="" width="160">
        <?php else: ?><span class="muted">مفيش صورة</span><?php endif; ?>
      </div>
      <label class="field"><span>ارفع صورة (JPG / PNG / WEBP، أقل من ٣ ميجا)</span><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>

      <h2>البيع بالوزن</h2>
      <p class="hint">سيبها «مقفول بس» لو المنتج بيتباع شكاير جاهزة. اختار «سايب» أو «الاتنين» لو بيتباع بالكيلو.</p>
      <div class="field-row">
        <label class="field"><span>طريقة البيع</span>
          <?php $sm = $isEdit ? ($product['sale_mode'] ?? 'sealed') : 'sealed'; ?>
          <select name="sale_mode">
            <option value="sealed" <?= $sm === 'sealed' ? 'selected' : '' ?>>مقفول بس</option>
            <option value="loose" <?= $sm === 'loose' ? 'selected' : '' ?>>سايب بالوزن بس</option>
            <option value="both" <?= $sm === 'both' ? 'selected' : '' ?>>الاتنين (مقفول وسايب)</option>
          </select>
        </label>
        <label class="field"><span>وزن الشيكارة (جرام)</span><input type="number" name="unit_weight_grams" min="0" step="1" value="<?= (int)($isEdit ? ($product['unit_weight_grams'] ?? 0) : 0) ?>" placeholder="10000"></label>
      </div>
      <div class="field-row">
        <label class="field"><span>سعر الكيلو (ج.م)</span><input type="number" name="price_per_kg" min="0" step="0.01" value="<?= e((string)($isEdit ? ($product['price_per_kg'] ?? 0) : 0)) ?>" placeholder="240"></label>
        <label class="field"><span>أقل وزن للطلب (جرام)</span><input type="number" name="min_weight_grams" min="0" step="1" value="<?= (int)($isEdit ? ($product['min_weight_grams'] ?? 0) : 250) ?>" placeholder="250"></label>
      </div>
      <div class="field-row">
        <label class="field"><span>خطوة الوزن (جرام)</span><input type="number" name="weight_step_grams" min="0" step="1" value="<?= (int)($isEdit ? ($product['weight_step_grams'] ?? 0) : 50) ?>" placeholder="50"></label>
        <label class="field"><span>أوزان جاهزة (جرام، بفاصلة)</span><input type="text" name="preset_weights" dir="ltr" value="<?= e($isEdit ? ($product['preset_weights'] ?? '') : '250,500,1000,2000') ?>" placeholder="250,500,1000,2000"></label>
      </div>

      <h2>نقاط الولاء</h2>
      <p class="hint">عدد النقاط اللي العميل بيكسبها على الوحدة. سيبها ٠ عشان تتحسب بالنظام العام (١ نقطة لكل ١٠ جنيه).</p>
      <div class="field-row">
        <label class="field"><span>نقاط لكل وحدة</span><input type="number" name="points_per_product" min="0" step="1" value="<?= (int)($isEdit ? ($product['points_per_product'] ?? 0) : 0) ?>" placeholder="0"></label>
        <label class="field"><span>&nbsp;</span><p class="hint">مثال: ٢٥٠ جرام بـ ٥ نقاط.</p></label>
      </div>

      <h2>الأحجام / الأنواع</h2>
      <p class="hint">سيبها فاضية لو المنتج بحجم واحد.</p>
      <div class="variants-editor" id="variantsEditor">
        <?php foreach ($variants as $v): ?>
          <div class="v-row">
            <input type="text" name="v_label[]" value="<?= e($v['label']) ?>" placeholder="4 كجم">
            <input type="number" name="v_price[]" value="<?= e($v['price']) ?>" step="0.01" min="0" placeholder="السعر">
            <input type="number" name="v_stock[]" value="<?= (int)$v['stock'] ?>" min="0" placeholder="المخزون">
            <input type="number" name="v_weight[]" value="<?= (int)($v['unit_weight_grams'] ?? 0) ?>" min="0" placeholder="وزن الشيكارة (جم)">
            <input type="number" name="v_kg[]" value="<?= e((string)($v['price_per_kg'] ?? 0)) ?>" min="0" step="0.01" placeholder="سعر الكيلو">
            <button type="button" class="link-danger js-del-variant">شيل</button>
          </div>
        <?php endforeach; ?>
      </div>
      <button type="button" class="btn btn-sm btn-ghost" id="addVariant">+ ضيف حجم</button>
    </section>
  </div>

  <div class="adm-form-actions">
    <button class="btn btn-primary" type="submit">حفظ المنتج</button>
    <a class="btn btn-ghost" href="<?= e(url('/admin/products')) ?>">إلغاء</a>
  </div>
</form>
