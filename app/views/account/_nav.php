<nav class="acct-tabs">
  <a class="<?= str_starts_with($cur ?? '', '/account/orders') || ($cur ?? '') === '/account' ? 'is-on' : '' ?>" href="<?= e(url('/account')) ?>">حسابي</a>
  <a class="<?= str_starts_with($cur ?? '', '/account/orders') ? 'is-on' : '' ?>" href="<?= e(url('/account/orders')) ?>">طلباتي</a>
  <a class="<?= str_starts_with($cur ?? '', '/account/rewards') ? 'is-on' : '' ?>" href="<?= e(url('/account/rewards')) ?>">مكافآتي</a>
  <a class="<?= str_starts_with($cur ?? '', '/account/addresses') ? 'is-on' : '' ?>" href="<?= e(url('/account/addresses')) ?>">عناويني</a>
  <form method="post" action="<?= e(url('/account/logout')) ?>" class="acct-logout"><?= csrf_field() ?><button type="submit" class="link-danger">خروج</button></form>
</nav>
