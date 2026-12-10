<div class="w auth single">
  <section class="auth-card">
    <h1><?= e(t('install.title')) ?></h1>
    <p class="lead"><?= e(t('install.lead')) ?></p>
    <?php if (!$keyOk): ?>
      <div class="flash warn"><?= icon('alert') ?><span><?= e(t('install.key_missing')) ?></span></div>
    <?php else: ?>
    <form class="form" method="post" action="<?= href('/installation') ?>" novalidate>
      <?= csrf_field() ?>
      <div class="field">
        <label for="install_key"><?= e(t('install.key')) ?></label>
        <input class="inp" id="install_key" name="install_key" type="password" autocomplete="off" required<?= field_attrs($errors, 'install_key') ?>>
        <p class="hint"><?= e(t('install.key_hint')) ?></p>
        <?= field_error($errors, 'install_key') ?>
      </div>
      <div class="field">
        <label for="display_name"><?= e(t('field.display_name')) ?></label>
        <input class="inp" id="display_name" name="display_name" required maxlength="120" value="<?= e($old['display_name'] ?? '') ?>"<?= field_attrs($errors, 'display_name') ?>>
        <?= field_error($errors, 'display_name') ?>
      </div>
      <div class="field">
        <label for="email"><?= e(t('field.email')) ?></label>
        <input class="inp" id="email" name="email" type="email" dir="ltr" autocomplete="email" required value="<?= e($old['email'] ?? '') ?>"<?= field_attrs($errors, 'email') ?>>
        <?= field_error($errors, 'email') ?>
      </div>
      <div class="row2">
        <div class="field">
          <label for="password"><?= e(t('field.password')) ?></label>
          <div class="pw"><input class="inp" id="password" name="password" type="password" autocomplete="new-password" required minlength="10"<?= field_attrs($errors, 'password') ?>><button type="button" data-toggle-pw aria-label="<?= e(t('field.show_password')) ?>"><?= icon('eye') ?></button></div>
          <?= field_error($errors, 'password') ?>
        </div>
        <div class="field">
          <label for="password_confirm"><?= e(t('field.password_confirm')) ?></label>
          <input class="inp" id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" required<?= field_attrs($errors, 'password_confirm') ?>>
          <?= field_error($errors, 'password_confirm') ?>
        </div>
      </div>
      <button class="btn p" type="submit"><?= e(t('install.submit')) ?></button>
    </form>
    <?php endif; ?>
  </section>
</div>
