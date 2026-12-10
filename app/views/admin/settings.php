<div class="adm-cols">
  <section class="adm-card">
    <h2>بيانات المحل</h2>
    <form method="post" action="<?= e(url('/admin/settings')) ?>">
      <?= csrf_field() ?>
      <div class="field-row">
        <label class="field"><span>اسم المحل</span><input type="text" name="shop_name" value="<?= e($vals['shop_name']) ?>"></label>
        <label class="field"><span>الاسم بالإنجليزي</span><input type="text" name="shop_name_en" value="<?= e($vals['shop_name_en']) ?>" dir="ltr"></label>
      </div>
      <label class="field"><span>الجملة التعريفية</span><input type="text" name="tagline" value="<?= e($vals['tagline']) ?>"></label>
      <div class="field-row">
        <label class="field"><span>رقم الموبايل</span><input type="text" name="phone" value="<?= e($vals['phone']) ?>" dir="ltr"></label>
        <label class="field"><span>رقم واتساب (بصيغة دولية بدون +)</span><input type="text" name="whatsapp" value="<?= e($vals['whatsapp']) ?>" dir="ltr" placeholder="201025293240"></label>
      </div>
      <label class="field"><span>العنوان</span><input type="text" name="address" value="<?= e($vals['address']) ?>"></label>
      <label class="field"><span>المواعيد</span><input type="text" name="hours" value="<?= e($vals['hours']) ?>"></label>
      <label class="field"><span>الشريط العلوي</span><input type="text" name="announce" value="<?= e($vals['announce']) ?>"></label>
      <div class="field-row">
        <label class="field"><span>التوصيل مجاني فوق (ج.م)</span><input type="number" name="free_delivery_over" step="0.01" min="0" value="<?= e($vals['free_delivery_over']) ?>"></label>
        <label class="field"><span>فيسبوك</span><input type="text" name="facebook" value="<?= e($vals['facebook']) ?>" dir="ltr"></label>
      </div>
      <label class="field"><span>ملاحظة الدفع عند الاستلام</span><textarea name="cod_note" rows="2"><?= e($vals['cod_note']) ?></textarea></label>
      <button class="btn btn-primary">حفظ الإعدادات</button>
    </form>
  </section>

  <section class="adm-card">
    <h2>كلمة السر</h2>
    <form method="post" action="<?= e(url('/admin/password')) ?>">
      <?= csrf_field() ?>
      <label class="field"><span>كلمة السر الحالية</span><input type="password" name="current_password" required autocomplete="current-password"></label>
      <label class="field"><span>كلمة السر الجديدة</span><input type="password" name="new_password" required minlength="8" autocomplete="new-password"></label>
      <label class="field"><span>تأكيد كلمة السر</span><input type="password" name="confirm_password" required minlength="8" autocomplete="new-password"></label>
      <button class="btn btn-primary">تغيير كلمة السر</button>
    </form>
    <p class="hint">كلمة السر الافتراضية لازم تتغير قبل التشغيل الحقيقي.</p>
  </section>
</div>
