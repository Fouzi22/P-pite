<div class="w auth single">
  <section class="auth-card">
    <h1><?= e(t('auth.reset.title')) ?></h1>
    <?php if (!$valid): ?>
      <p class="lead"><?= e(t('auth.reset.invalid')) ?></p>
      <a class="btn p" href="<?= href('/mot-de-passe-oublie') ?>"><?= e(t('auth.reset.again')) ?></a>
    <?php else: ?>
      <p class="lead"><?= e(t('auth.reset.lead')) ?></p>
      <form class="form" method="post" action="<?= href('/reinitialiser/' . $token) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="field">
          <label for="password"><?= e(t('field.new_password')) ?></label>
          <div class="pw"><input class="inp" id="password" name="password" type="password" autocomplete="new-password" required minlength="10"<?= field_attrs($errors, 'password') ?>><button type="button" data-toggle-pw aria-label="<?= e(t('field.show_password')) ?>"><?= icon('eye') ?></button></div>
          <p class="hint"><?= e(t('field.password_hint')) ?></p>
          <?= field_error($errors, 'password') ?>
        </div>
        <div class="field">
          <label for="password_confirm"><?= e(t('field.password_confirm')) ?></label>
          <input class="inp" id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" required<?= field_attrs($errors, 'password_confirm') ?>>
          <?= field_error($errors, 'password_confirm') ?>
        </div>
        <button class="btn p" type="submit"><?= e(t('auth.reset.submit')) ?></button>
      </form>
    <?php endif; ?>
  </section>
</div>
