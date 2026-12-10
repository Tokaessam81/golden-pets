<div class="adm-page-head">
  <div>
    <h1>المستخدمين والأدوار</h1>
    <p class="muted">المالك بكل الصلاحيات، المدير بيدير كل حاجة ما عدا المستخدمين والإعدادات، والمشاهدة للعرض بس.</p>
  </div>
</div>

<div class="adm-grid-2">
  <section class="adm-card">
    <h2>مستخدم جديد</h2>
    <form method="post" action="<?= e(url('/admin/users/save')) ?>" class="adm-form">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="0">
      <div class="field-row">
        <label class="field"><span>اسم المستخدم</span><input type="text" name="username" dir="ltr" required placeholder="sara"></label>
        <label class="field"><span>الاسم الظاهر</span><input type="text" name="display_name" required placeholder="سارة"></label>
      </div>
      <div class="field-row">
        <label class="field"><span>الدور</span>
          <select name="role">
            <?php foreach ($roles as $k => $label): ?><option value="<?= e($k) ?>"><?= e($label) ?></option><?php endforeach; ?>
          </select>
        </label>
        <label class="field"><span>كلمة السر</span><input type="password" name="password" minlength="8" required></label>
      </div>
      <button class="btn btn-primary" type="submit">ضيف المستخدم</button>
    </form>
  </section>

  <section class="adm-card">
    <h2>الحسابات (<?= count($users) ?>)</h2>
    <div class="adm-table is-cards">
      <table>
        <thead><tr><th>المستخدم</th><th>الدور</th><th>آخر دخول</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td data-label="المستخدم"><b><?= e($u['display_name']) ?></b><br><small dir="ltr"><?= e($u['username']) ?></small></td>
            <td data-label="الدور">
              <?php if ((int)$u['id'] === (int)$me['id']): ?>
                <?= e($roles[$u['role']] ?? $u['role']) ?>
              <?php else: ?>
                <form method="post" action="<?= e(url('/admin/users/save')) ?>" class="role-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                  <input type="hidden" name="username" value="<?= e($u['username']) ?>">
                  <input type="hidden" name="display_name" value="<?= e($u['display_name']) ?>">
                  <select name="role" onchange="this.form.submit()">
                    <?php foreach ($roles as $k => $label): ?><option value="<?= e($k) ?>" <?= $u['role'] === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                  </select>
                </form>
              <?php endif; ?>
            </td>
            <td data-label="آخر دخول"><small><?= e($u['last_login_at'] ?: '—') ?></small></td>
            <td class="row-actions" data-label="">
              <?php if ((int)$u['id'] !== (int)$me['id']): ?>
                <form method="post" action="<?= e(url('/admin/users/' . $u['id'] . '/delete')) ?>"><?= csrf_field() ?><button class="link-danger" type="submit">شيل</button></form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>
