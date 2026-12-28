<div class="auth-card">
  <a class="brand auth-brand" href="/"><?= brand_mark() ?><span>ear<span class="brand-light">log</span></span></a>
  <p class="eyebrow"><?= e(t('YOUR MUSIC, YOUR HISTORY')) ?></p>
  <h1><?= e($mode === 'register' ? t('Create your account') : t('Welcome back')) ?></h1>
  <p class="muted"><?= e($mode === 'register' ? t('Start keeping track of everything you listen to.') : t('Sign in to your listening dashboard.')) ?></p>
  <form method="post" action="<?= e($mode === 'register' ? '/register' : login_path()) ?>">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <?php if ($mode === 'register'): ?>
      <label><?= e(t('Username')) ?><input name="username" autocomplete="username" minlength="2" maxlength="32" pattern="<?= e(USERNAME_PATTERN) ?>" title="<?= e(t(USERNAME_RULE)) ?>" spellcheck="false" autocapitalize="off" required></label>
      <p class="muted small-text field-hint"><?= e(t(USERNAME_RULE)) ?> <?= e(t('It is part of your profile address (/u/name).')) ?></p>
      <label><?= e(t('Email')) ?><input type="email" name="email" autocomplete="email" required></label>
    <?php else: ?>
      <label><?= e(t('Username or email')) ?><input name="login" autocomplete="username" required></label>
    <?php endif; ?>
    <label><?= e(t('Password')) ?><input type="password" name="password" autocomplete="<?= $mode === 'register' ? 'new-password' : 'current-password' ?>" minlength="<?= $mode === 'register' ? PASSWORD_MIN : 1 ?>"<?= $mode === 'register' ? ' maxlength="' . PASSWORD_MAX . '"' : '' ?> required></label>
    <button class="button primary full" type="submit"><?= e($mode === 'register' ? t('Create account') : t('Sign in')) ?></button>
  </form>
  <?php if (($mode === 'register' && !login_hidden()) || ($mode !== 'register' && !empty($registration))): ?>
  <p class="auth-switch"><?= e($mode === 'register' ? t('Already have an account?') : t('New here?')) ?> <a href="<?= $mode === 'register' ? '/login' : '/register' ?>"><?= e($mode === 'register' ? t('Sign in') : t('Create an account')) ?></a></p>
  <?php endif; ?>
</div>
