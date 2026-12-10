<div class="adm-page-head">
  <div>
    <h1>الرسائل</h1>
    <p class="muted">قوالب قصيرة (٧٠ حرف للجزء) + طابور المانوال اللي بيتبعت واتساب من رقم المحل.</p>
  </div>
  <a class="btn btn-sm btn-ghost" href="<?= e(url('/admin/reports')) ?>">التقارير ←</a>
</div>

<div class="rep-kpis">
  <div class="rep-kpi"><span>مستنية إرسال</span><b><?= count($pending) ?></b><small>من الطابور</small></div>
  <div class="rep-kpi"><span>موافقين على العروض</span><b><?= (int)$optedIn ?></b><small>عميل</small></div>
  <div class="rep-kpi"><span>ألغوا الرسائل</span><b><?= (int)$optedOut ?></b><small>عميل</small></div>
</div>

<div class="adm-grid-2">
  <section class="adm-card">
    <h2>طابور الإرسال (<?= count($pending) ?>)</h2>
    <?php if (!$pending): ?><p class="muted">مفيش رسائل مستنية.</p><?php endif; ?>
    <ul class="sms-queue">
      <?php foreach ($pending as $m): ?>
        <li>
          <div class="sms-head">
            <b dir="ltr"><?= e($m['phone']) ?></b>
            <small><?= e($m['tkey']) ?> · <?= (int)$m['parts'] ?> جزء · <?= e($m['created_at']) ?></small>
          </div>
          <p class="sms-body"><?= e($m['body']) ?></p>
          <div class="sms-actions">
            <a class="btn btn-sm btn-ghost" target="_blank" rel="noopener" href="https://wa.me/2<?= e(ltrim($m['phone'], '0')) ?>?text=<?= rawurlencode($m['body']) ?>">واتساب</a>
            <form method="post" action="<?= e(url('/admin/messages/' . $m['id'] . '/sent')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-dark" type="submit">علّم كمرسل</button></form>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>

  <section class="adm-card">
    <h2>رسالة ترويجية</h2>
    <p class="hint">بتروح للعملاء اللي موافقين بس. اللي مش موافق بيتخطى أوتوماتيك.</p>
    <form method="post" action="<?= e(url('/admin/messages/marketing')) ?>" class="adm-form">
      <?= csrf_field() ?>
      <label class="field"><span>نص الرسالة</span><textarea name="body" rows="3" maxlength="300" placeholder="جولدن بيتس: خصم ١٠٪ على أكل القطط النهاردة بس. استخدم كود CAT10"></textarea></label>
      <button class="btn btn-primary" type="submit">ابعت للموافقين</button>
    </form>
    <h3>سجل آخر الرسائل</h3>
    <ul class="adm-simple-list">
      <?php foreach (array_slice($sent, 0, 8) as $m): ?>
        <li><b dir="ltr"><?= e($m['phone']) ?></b> <small><?= e($m['tkey']) ?> · <?= e($m['sent_at'] ?? $m['created_at']) ?></small></li>
      <?php endforeach; ?>
      <?php if (!$sent): ?><li class="muted">مفيش رسائل اتبعتت.</li><?php endif; ?>
    </ul>
  </section>
</div>

<section class="adm-card">
  <h2>القوالب</h2>
  <div class="tpl-grid">
    <?php foreach ($templates as $t): ?>
      <form class="tpl-card" method="post" action="<?= e(url('/admin/messages/template')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="tkey" value="<?= e($t['tkey']) ?>">
        <div class="tpl-head"><b dir="ltr"><?= e($t['tkey']) ?></b><span class="tpl-parts"><?= Messaging::parts($t['body']) ?> جزء</span></div>
        <textarea name="body" rows="3" maxlength="300"><?= e($t['body']) ?></textarea>
        <div class="tpl-foot">
          <label class="check"><input type="checkbox" name="active" <?= (int)$t['active'] === 1 ? 'checked' : '' ?>> شغال</label>
          <button class="btn btn-sm btn-primary" type="submit">حفظ</button>
        </div>
        <small class="muted">المتغيرات: {name} {code} {total} {shop}</small>
      </form>
    <?php endforeach; ?>
  </div>
</section>
