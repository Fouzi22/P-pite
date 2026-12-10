<div class="w auth single">
  <section class="auth-card">
    <h1><?= e(t('auth.forgot.title')) ?></h1>
    <p class="lead"><?= e(t('auth.forgot.lead')) ?></p>
    <form class="form" method="post" action="<?= href('/mot-de-passe-oublie') ?>" novalidate>
      <?= csrf_field() ?>
      <div class="field">
        <label for="email"><?= e(t('field.email')) ?></label>
        <input class="inp" id="email" name="email" type="email" dir="ltr" autocomplete="email" required value="<?= e($old['email'] ?? '') ?>"<?= field_attrs($errors, 'email') ?>>
        <?= field_error($errors, 'email') ?>
      </div>
      <button class="btn p" type="submit"><?= e(t('auth.forgot.submit')) ?></button>
    </form>
    <p class="alt"><a href="<?= href('/connexion') ?>"><?= e(t('auth.forgot.back')) ?></a></p>
  </section>
</div>
