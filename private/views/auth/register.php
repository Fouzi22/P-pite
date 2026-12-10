<?php $sel = $old['role'] ?? $role; ?>
<div class="w auth">
  <section class="auth-card">
    <h1><?= e(t('auth.register.title')) ?></h1>
    <p class="lead"><?= e(t('auth.register.lead')) ?></p>
    <form class="form" method="post" action="<?= href('/inscription') ?>" novalidate>
      <?= csrf_field() ?>
      <fieldset class="field">
        <legend class="lbl"><?= e(t('auth.register.role')) ?></legend>
        <div class="roles">
          <label class="rc-card"><input type="radio" name="role" value="client"<?= $sel === 'client' ? ' checked' : '' ?>><?= icon('heart') ?><b><?= e(t('role.client')) ?></b><small><?= e(t('auth.register.client_text')) ?></small></label>
          <label class="rc-card"><input type="radio" name="role" value="developer"<?= $sel === 'developer' ? ' checked' : '' ?>><?= icon('code') ?><b><?= e(t('role.developer')) ?></b><small><?= e(t('auth.register.dev_text')) ?></small></label>
        </div>
        <?= field_error($errors, 'role') ?>
      </fieldset>
      <div class="field">
        <label for="display_name"><?= e(t('field.display_name')) ?></label>
        <input class="inp" id="display_name" name="display_name" autocomplete="name" required maxlength="120" value="<?= e($old['display_name'] ?? '') ?>"<?= field_attrs($errors, 'display_name') ?>>
        <p class="hint"><?= e(t('field.display_name_hint')) ?></p>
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
      <p class="hint" style="margin:-8px 0 0;font-size:13px;color:var(--mute)"><?= e(t('field.password_hint')) ?></p>
      <div class="field">
        <label class="chk"><input type="checkbox" name="terms" value="1"<?= !empty($old['terms']) ? ' checked' : '' ?><?= field_attrs($errors, 'terms') ?>> <span><?= e(t('auth.register.terms_before')) ?> <a href="<?= href('/confidentialite') ?>" target="_blank" rel="noopener"><?= e(t('auth.register.terms_link')) ?></a></span></label>
        <?= field_error($errors, 'terms') ?>
      </div>
      <button class="btn p" type="submit"><?= e(t('auth.register.submit')) ?></button>
    </form>
    <p class="alt"><?= e(t('auth.register.have_account')) ?> <a href="<?= href('/connexion') ?>"><?= e(t('auth.register.login')) ?></a></p>
  </section>
  <?= Pepite\View::partial('auth/side') ?>
</div>
