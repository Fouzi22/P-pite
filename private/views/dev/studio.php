<?php use Pepite\Projects; ?>
<div class="sm-head"><div><h1><?= e(t('dev.studio.title')) ?></h1><p><?= e(t('dev.studio.sub')) ?></p></div>
  <a class="btn s sm" href="<?= href('/studio/' . $s['slug']) ?>"><?= icon('external') ?><span><?= e(t('dev.home.public_page')) ?></span></a></div>
<section class="panel" style="max-width:720px">
  <form class="form" method="post" action="<?= href('/dev/studio') ?>" novalidate>
    <?= csrf_field() ?>
    <div class="field"><span class="lbl"><?= e(t('field.display_name')) ?></span><p style="margin:0"><b><?= e(Pepite\Auth::user()['display_name']) ?></b> · <a href="<?= href('/compte/profil') ?>" style="color:var(--blue-d)"><?= e(t('dev.studio.edit_name')) ?></a></p></div>
    <div class="field"><span class="lbl"><?= e(t('dev.studio.address')) ?></span><p style="margin:0"><?= ltr(rtrim((string) Pepite\App::config('base_url', ''), '/') . lurl('/studio/' . $s['slug']), 'ref wrap') ?></p></div>
    <div class="field"><label for="bio"><?= e(t('dev.studio.bio')) ?></label>
      <textarea class="inp" id="bio" name="bio" rows="4" maxlength="500" data-count><?= e($old['bio'] ?? (string) $s['bio']) ?></textarea><p class="hint"><?= e(t('dev.studio.bio_hint')) ?> <span class="cnt"></span></p></div>
    <div class="field"><label for="bio_lang"><?= e(t('dev.field.original_lang')) ?></label>
      <select class="inp" id="bio_lang" name="bio_lang"><?php foreach (Projects::LISTING_LANGS as $l): ?><option value="<?= $l ?>"<?= ($old['bio_lang'] ?? $s['bio_lang']) === $l ? ' selected' : '' ?>><?= e(t('lang.' . $l)) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="website_url"><?= e(t('dev.studio.website')) ?></label>
      <input class="inp" id="website_url" name="website_url" type="url" dir="ltr" maxlength="500" placeholder="https://" value="<?= e($old['website_url'] ?? (string) $s['website_url']) ?>"<?= field_attrs($errors, 'website_url') ?>><?= field_error($errors, 'website_url') ?></div>
    <div class="acts"><button class="btn p" type="submit"><?= e(t('common.save')) ?></button></div>
  </form>
</section>
