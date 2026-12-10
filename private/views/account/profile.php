<?php
use Pepite\I18n;

$val = static fn(string $k, $default) => $old[$k] ?? $default;
?>
<div class="sm-head"><div><h1><?= e(t('profile.title')) ?></h1><p><?= e(t('profile.sub', ['role' => role_label($u['role']), 'date' => I18n::date($u['created_at'])])) ?></p></div></div>
<div class="ugrid">
  <section class="panel">
    <div class="ph"><h2><?= e(t('profile.info')) ?></h2></div>
    <form class="form" method="post" action="<?= href('/compte/profil') ?>" novalidate>
      <?= csrf_field() ?>
      <div class="field">
        <label for="display_name"><?= e(t('field.display_name')) ?></label>
        <input class="inp" id="display_name" name="display_name" required maxlength="120" value="<?= e($val('display_name', $u['display_name'])) ?>"<?= field_attrs($errors, 'display_name') ?>>
        <?= field_error($errors, 'display_name') ?>
      </div>
      <div class="field">
        <label for="email"><?= e(t('field.email')) ?></label>
        <input class="inp" id="email" name="email" type="email" dir="ltr" autocomplete="email" required value="<?= e($val('email', $u['email'])) ?>"<?= field_attrs($errors, 'email') ?>>
        <?= field_error($errors, 'email') ?>
      </div>
      <div class="field">
        <label for="preferred_lang"><?= e(t('field.preferred_lang')) ?></label>
        <select class="inp" id="preferred_lang" name="preferred_lang">
          <?php foreach (I18n::LANGS as $code => $l): ?>
          <option value="<?= e($code) ?>" lang="<?= e($code) ?>"<?= $val('preferred_lang', $u['preferred_lang']) === $code ? ' selected' : '' ?>><?= e($l['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <p class="hint"><?= e(t('field.preferred_lang_hint')) ?></p>
      </div>
      <div class="field">
        <label for="current_password_p"><?= e(t('field.current_password')) ?></label>
        <input class="inp" id="current_password_p" name="current_password" type="password" autocomplete="current-password"<?= field_attrs($errors, 'current_password') ?>>
        <p class="hint"><?= e(t('profile.email_needs_password')) ?></p>
        <?= field_error($errors, 'current_password') ?>
      </div>
      <div class="acts"><button class="btn p" type="submit"><?= e(t('common.save')) ?></button></div>
    </form>
  </section>
  <section class="panel">
    <div class="ph"><h2><?= e(t('profile.password')) ?></h2></div>
    <p class="pn"><?= e(t('profile.password_note')) ?></p>
    <form class="form" method="post" action="<?= href('/compte/mot-de-passe') ?>" novalidate>
      <?= csrf_field() ?>
      <div class="field">
        <label for="current_password"><?= e(t('field.current_password')) ?></label>
        <input class="inp" id="current_password" name="current_password" type="password" autocomplete="current-password" required>
      </div>
      <div class="field">
        <label for="new_password"><?= e(t('field.new_password')) ?></label>
        <div class="pw"><input class="inp" id="new_password" name="new_password" type="password" autocomplete="new-password" required minlength="10"<?= field_attrs($errors, 'new_password') ?>><button type="button" data-toggle-pw aria-label="<?= e(t('field.show_password')) ?>"><?= icon('eye') ?></button></div>
        <p class="hint"><?= e(t('field.password_hint')) ?></p>
        <?= field_error($errors, 'new_password') ?>
      </div>
      <div class="field">
        <label for="password_confirm"><?= e(t('field.password_confirm')) ?></label>
        <input class="inp" id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" required<?= field_attrs($errors, 'password_confirm') ?>>
        <?= field_error($errors, 'password_confirm') ?>
      </div>
      <div class="acts"><button class="btn k" type="submit"><?= e(t('profile.password_submit')) ?></button></div>
    </form>
  </section>
</div>
