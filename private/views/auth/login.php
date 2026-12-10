<div class="w auth">
  <section class="auth-card">
    <h1><?= e(t('auth.login.title')) ?></h1>
    <p class="lead"><?= e(t('auth.login.lead')) ?></p>
    <form class="form" method="post" action="<?= href('/connexion') ?>" novalidate>
      <?= csrf_field() ?>
      <div class="field">
        <label for="email"><?= e(t('field.email')) ?></label>
        <input class="inp" id="email" name="email" type="email" dir="ltr" autocomplete="email" required value="<?= e($old['email'] ?? '') ?>"<?= field_attrs($errors, 'email') ?>>
        <?= field_error($errors, 'email') ?>
      </div>
      <div class="field">
        <label for="password"><?= e(t('field.password')) ?></label>
        <div class="pw"><input class="inp" id="password" name="password" type="password" autocomplete="current-password" required<?= field_attrs($errors, 'password') ?>><button type="button" data-toggle-pw aria-label="<?= e(t('field.show_password')) ?>"><?= icon('eye') ?></button></div>
        <?= field_error($errors, 'password') ?>
      </div>
      <div class="acts" style="justify-content:space-between">
        <label class="chk"><input type="checkbox" name="remember" value="1"<?= !empty($old['remember']) ? ' checked' : '' ?>> <span><?= e(t('auth.login.remember')) ?></span></label>
        <a class="lnk" href="<?= href('/mot-de-passe-oublie') ?>"><?= e(t('auth.login.forgot')) ?></a>
      </div>
      <button class="btn p" type="submit"><?= e(t('auth.login.submit')) ?></button>
    </form>
    <p class="alt"><?= e(t('auth.login.no_account')) ?> <a href="<?= href('/inscription') ?>"><?= e(t('auth.login.create')) ?></a></p>
  </section>
  <?= Pepite\View::partial('auth/side') ?>
</div>
