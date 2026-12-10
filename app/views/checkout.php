<section class="page-head wrap">
  <nav class="crumbs"><a href="<?= e(url('/cart')) ?>">السلة</a> <span>/</span> <b>إتمام الطلب</b></nav>
  <h1>إتمام الطلب</h1>
  <p class="muted">محتاجين اسمك ورقمك وعنوانك. الدفع كاش عند الاستلام.</p>
</section>

<section class="wrap checkout-layout">
  <form class="checkout-form" method="post" action="<?= e(url('/checkout')) ?>" novalidate>
    <?= csrf_field() ?>
    <?php if (!empty($addresses)): ?>
    <div class="form-card">
      <h3>عنوان التوصيل</h3>
      <div class="addr-pick">
        <?php foreach ($addresses as $a): ?>
          <label class="addr-opt">
            <input type="radio" name="address_id" value="<?= (int)$a['id'] ?>" <?= (int)$a['is_default'] === 1 ? 'checked' : '' ?>>
            <span>
              <b><?= e($a['label'] ?: 'عنوان') ?></b>
              <small><?= e($a['governorate']) ?> — <?= e($a['city']) ?>، <?= e($a['address']) ?></small>
            </span>
          </label>
        <?php endforeach; ?>
        <label class="addr-opt">
          <input type="radio" name="address_id" value="0">
          <span><b>عنوان جديد</b><small>اكتبه تحت</small></span>
        </label>
      </div>
      <p class="muted">اختر عنوان محفوظ، أو اكتب عنوان جديد تحت.</p>
    </div>
    <?php endif; ?>
    <div class="form-card">
      <h3>بيانات الاستلام</h3>
      <div class="field-grid">
        <label class="field">
          <span>الاسم بالكامل *</span>
          <input type="text" name="customer_name" value="<?= e(old('customer_name')) ?>" required minlength="3" autocomplete="name">
        </label>
        <label class="field">
          <span>رقم الموبايل *</span>
          <input type="tel" name="phone" value="<?= e(old('phone')) ?>" required inputmode="tel" placeholder="01xxxxxxxxx" dir="ltr" autocomplete="tel">
        </label>
        <label class="field">
          <span>رقم بديل (اختياري)</span>
          <input type="tel" name="phone_alt" value="<?= e(old('phone_alt')) ?>" inputmode="tel" dir="ltr">
        </label>
        <label class="field">
          <span>المحافظة *</span>
          <select name="governorate" required>
            <option value="">اختار المحافظة</option>
            <?php foreach ($governorates as $g): ?>
              <option value="<?= e($g) ?>" <?= old('governorate') === $g ? 'selected' : '' ?>><?= e($g) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="field">
          <span>المدينة / المركز *</span>
          <input type="text" name="city" value="<?= e(old('city')) ?>" required placeholder="شبين الكوم">
        </label>
        <label class="field field-wide">
          <span>العنوان بالتفصيل *</span>
          <textarea name="address" rows="3" required placeholder="الشارع، رقم العمارة، الدور، علامة مميزة"><?= e(old('address')) ?></textarea>
        </label>
        <label class="field field-wide">
          <span>ملاحظات للمندوب (اختياري)</span>
          <textarea name="notes" rows="2" placeholder="مثال: كلمني قبل ما توصل"><?= e(old('notes')) ?></textarea>
        </label>
        <input type="text" name="company" value="" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
      </div>
    </div>

    <div class="form-card pay-card">
      <h3>طريقة الدفع</h3>
      <div class="pay-option is-active">
        <span class="radio-dot"></span>
        <div>
          <b>كاش عند الاستلام</b>
          <p><?= e(setting('cod_note')) ?></p>
        </div>
        <span class="pay-badge">الوحيدة المتاحة</span>
      </div>
      <p class="hint">مفيش دفع أونلاين ومش بنطلب بيانات كارت. بتدفع للمندوب عند التسليم.</p>
    </div>

    <?php if (!empty($customer)): ?>
      <label class="consent-check">
        <input type="checkbox" name="marketing_optin" value="1" <?= !empty($marketingOptIn) ? 'checked' : '' ?>>
        <span>موافق أوصلني رسائل وعروض على واتساب/SMS من جولدن بيتس. تقدر تلغي في أي وقت.</span>
      </label>
    <?php else: ?>
      <p class="hint">عايز عروض على رقمك؟ سجّل حسابك بعد الطلب وفعّل الموافقة من صفحة حسابك.</p>
    <?php endif; ?>
    <button class="btn btn-primary btn-lg btn-block" type="submit">أكد الطلب</button>
    <p class="terms">بتأكيد الطلب، إنت موافق على سياسة التوصيل والاستبدال.</p>
  </form>

  <aside class="checkout-summary">
    <h3>طلبك</h3>
    <ul class="mini-list">
      <?php foreach ($items as $it): ?>
        <li>
          <img src="<?= e(asset('img/products/' . $it['image'])) ?>" alt="" width="56" height="56">
          <div>
            <b><?= e($it['name']) ?></b>
            <span><?= (int)$it['qty'] ?> × <?= e(money($it['price'])) ?><?= $it['variant'] !== '' ? ' · ' . e($it['variant']) : '' ?></span>
          </div>
          <em><?= e(money($it['total'])) ?></em>
        </li>
      <?php endforeach; ?>
    </ul>
    <div class="sum-row"><span>المجموع</span><b><?= e(money($subtotal)) ?></b></div>
    <?php foreach (($offers['lines'] ?? []) as $ln): ?>
      <div class="sum-row discount"><span><?= e($ln['title']) ?><?= ($ln['kind'] ?? '') === 'coupon' ? ' (' . e($ln['code'] ?? '') . ')' : '' ?></span><b>-<?= e(money($ln['amount'])) ?></b></div>
    <?php endforeach; ?>
    <?php if (!empty($redemption)): ?>
      <div class="sum-row discount"><span>مكافأة: <?= e($redemption['title']) ?></span><b>-<?= e(money($redemption['amount'])) ?></b></div>
    <?php endif; ?>
    <div class="sum-row"><span>التوصيل</span><b>بيتحسب بعد ما تختار المحافظة</b></div>
    <div class="sum-row total"><span>الإجمالي</span><b><?= e(money($subtotal - ($offers['total'] ?? 0) - (!empty($redemption) ? (float)$redemption['amount'] : 0))) ?> + التوصيل</b></div>
    <div class="delivery-note">
      <b>مصاريف التوصيل</b>
      <ul>
        <li>المنوفية: ٤٠ ج.م</li>
        <li>القاهرة والجيزة: ٦٠ ج.م</li>
        <li>باقي المحافظات: ٧٥ ج.م</li>
        <li>مجاني فوق <?= e(money(setting('free_delivery_over', '1500'))) ?></li>
      </ul>
    </div>
  </aside>
</section>
