<?php
use Pepite\Catalog;
use Pepite\I18n;
use Pepite\Projects;
use Pepite\Uploads;

$isNew = $project === null;
$k = $state['key'];
$locked = in_array($k, ['pending', 'suspended'], true);
$action = $isNew ? href('/dev/projets/nouveau') : href('/dev/projets/' . (int) $project['id'] . '/modifier');
$txt = static fn(string $l, string $f) => (string) ($rev['texts'][$l][$f] ?? '');
$plangs = array_filter(explode(',', (string) $rev['product_langs']));
$check = $isNew ? null : Projects::submissionErrors($rev);
$has = static fn(array $keys) => $check !== null && !array_intersect_key($check, array_flip($keys));
$sections = [
    'identite' => [t('dev.sec.identity'), $has(['name', 'category_id', 'logo', 'product_langs'])],
    'textes' => [t('dev.sec.texts'), $has(['tagline_fr', 'tagline_ar', 'tagline_en', 'description_fr', 'description_ar', 'description_en'])],
    'liens' => [t('dev.sec.links'), $has(['website_url', 'android_url', 'ios_url', 'links'])],
    'visuels' => [t('dev.sec.visuals'), !$isNew && (!empty($rev['images']) || !empty($rev['cover_path']))],
];
$done = count(array_filter(array_column($sections, 1)));
$langName = static fn(string $l) => t('lang.' . $l);
$maxUp = Uploads::human(Uploads::maxBytes());
$fe = static fn(string $f) => field_error($errors, $f);
$fa = static fn(string $f) => field_attrs($errors, $f);
?>
<p style="margin:0 0 8px"><a href="<?= href('/dev') ?>" style="color:var(--mute);text-decoration:none"><span class="fl">←</span> <?= e(t('space.dev.dashboard')) ?></a></p>
<div class="sm-head">
  <div>
    <h1><?= e($isNew ? t('dev.new.title') : $rev['name']) ?></h1>
    <p><?php if (!$isNew): ?><span class="st-badge <?= e($k) ?>"><?= e(t('dev.status.' . $k)) ?></span> <?php endif; ?><?= e(t('dev.next.text.' . $k)) ?></p>
  </div>
</div>

<?php if (!empty($state['editing_live'])): ?>
<div class="flash info" style="margin-bottom:16px"><?= icon('info') ?><span><?= e(t('dev.form.live_kept')) ?></span></div>
<?php endif; ?>
<?php if (in_array($k, ['changes_requested', 'rejected'], true) && !empty($rev['decision_note'])): ?>
<div class="mod-note <?= e($k) ?>"><b><?= e(t('dev.form.mod_note.' . $k)) ?></b><blockquote dir="auto"><?= nl2br(e($rev['decision_note'])) ?></blockquote></div>
<?php endif; ?>
<?php if ($k === 'pending'): ?>
<div class="flash info" style="margin-bottom:16px"><?= icon('info') ?><span><?= e(t('dev.form.pending')) ?></span>
  <form method="post" action="<?= href('/dev/projets/' . (int) $project['id'] . '/retirer') ?>" style="margin-inline-start:auto"><?= csrf_field() ?><button class="btn s sm" type="submit"><?= e(t('dev.form.withdraw')) ?></button></form>
</div>
<?php elseif ($k === 'suspended'): ?>
<div class="flash error" style="margin-bottom:16px"><?= icon('alert') ?><span><?= e(t('dev.form.suspended')) ?></span></div>
<?php endif; ?>

<?php if ($errors): ?>
<div class="flash error err-sum" role="alert" tabindex="-1" style="margin-bottom:16px"><?= icon('alert') ?><span><b><?= e(t('dev.form.errors_title')) ?></b>
  <ul><?php foreach ($errors as $f => $er): ?><li><a href="#f-<?= e($f) ?>"><?= e(t('dev.field.' . preg_replace('/_(fr|ar|en)$/', '', $f), ['lang' => preg_match('/_(fr|ar|en)$/', $f, $mm) ? $langName($mm[1]) : ''])) ?></a> : <?= e(t($er['key'], $er['vars'] ?? [])) ?></li><?php endforeach; ?></ul></span></div>
<?php endif; ?>

<form class="dform" method="post" action="<?= $action ?>" enctype="multipart/form-data" novalidate data-maxbytes="<?= Uploads::maxBytes() ?>">
  <?= csrf_field() ?>
  <div class="df-main">
  <fieldset class="df-fs"<?= $locked ? ' disabled' : '' ?>>

    <section class="panel df-sec" id="identite">
      <div class="ph"><h2><span class="n">1</span><?= e(t('dev.sec.identity')) ?></h2></div>
      <div class="form">
        <div class="field" id="f-name"><label for="name"><?= e(t('dev.field.name')) ?></label>
          <input class="inp" id="name" name="name" required maxlength="80" value="<?= e($old['name'] ?? $rev['name']) ?>"<?= $fa('name') ?>><?= $fe('name') ?></div>
        <div class="row2">
          <div class="field" id="f-category_id"><label for="category_id"><?= e(t('dev.field.category_id')) ?></label>
            <select class="inp" id="category_id" name="category_id"<?= $fa('category_id') ?>><option value=""><?= e(t('dev.choose')) ?></option>
              <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (int) $rev['category_id'] === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
            </select><?= $fe('category_id') ?></div>
          <div class="field"><label for="sector"><?= e(t('dev.field.sector')) ?></label>
            <input class="inp" id="sector" name="sector" maxlength="80" value="<?= e($rev['sector']) ?>" placeholder="<?= e(t('dev.ph.sector')) ?>"></div>
        </div>
        <div class="field"><label for="keywords"><?= e(t('dev.field.keywords')) ?></label>
          <input class="inp" id="keywords" name="keywords" maxlength="400" value="<?= e($rev['keywords']) ?>" placeholder="<?= e(t('dev.ph.keywords')) ?>"><p class="hint"><?= e(t('dev.hint.keywords')) ?></p></div>
        <div class="row2">
          <fieldset class="field"><legend class="lbl"><?= e(t('dev.field.price')) ?></legend>
            <div class="seg2">
              <label><input type="radio" name="is_free" value="1"<?= (int) $rev['is_free'] === 1 ? ' checked' : '' ?>><span><?= e(t('price.free')) ?></span></label>
              <label><input type="radio" name="is_free" value="0"<?= (int) $rev['is_free'] === 0 ? ' checked' : '' ?>><span><?= e(t('price.paid')) ?></span></label>
            </div></fieldset>
          <div class="field"><label for="accent_color"><?= e(t('dev.field.color')) ?></label>
            <div class="color-f"><input type="color" id="accent_color" name="accent_color" value="<?= e($rev['draft_color'] ?? '#405BD5') ?>"><span><?= e(t('dev.hint.color')) ?></span></div></div>
        </div>
        <fieldset class="field" id="f-product_langs"><legend class="lbl"><?= e(t('dev.field.product_langs')) ?></legend>
          <p class="hint" style="margin:-2px 0 8px"><?= e(t('dev.hint.product_langs')) ?></p>
          <div class="chk-grid">
            <?php foreach (Catalog::PRODUCT_LANGS as $l): ?><label class="opt-r"><input type="checkbox" name="product_langs[]" value="<?= e($l) ?>"<?= in_array($l, $plangs, true) ? ' checked' : '' ?>><span><?= e(product_lang_label($l)) ?></span></label><?php endforeach; ?>
          </div><?= $fe('product_langs') ?></fieldset>
        <div class="field" id="f-logo"><span class="lbl"><?= e(t('dev.field.logo')) ?></span>
          <div class="upl">
            <?php if (!empty($rev['logo_path'])): ?><img class="upl-logo" src="<?= upload_url($rev['logo_path']) ?>" alt="" width="72" height="72"><?php else: ?><span class="upl-logo empty"><?= icon('sparkle') ?></span><?php endif; ?>
            <div><label class="btn s sm file-btn"><?= icon('plus') ?><span><?= e(t(empty($rev['logo_path']) ? 'dev.upload.choose' : 'dev.upload.replace')) ?></span><input type="file" name="logo" accept="image/png,image/jpeg,image/webp" data-file></label>
              <p class="hint"><?= e(t('dev.hint.logo', ['max' => $maxUp])) ?></p></div>
          </div><?= $fe('logo') ?></div>
      </div>
    </section>

    <section class="panel df-sec" id="textes">
      <div class="ph"><h2><span class="n">2</span><?= e(t('dev.sec.texts')) ?></h2></div>
      <p class="pn"><?= e(t('dev.texts.note')) ?></p>
      <div class="field" style="margin-bottom:14px"><label for="original_lang"><?= e(t('dev.field.original_lang')) ?></label>
        <select class="inp" id="original_lang" name="original_lang" data-orig>
          <?php foreach (Projects::LISTING_LANGS as $l): ?><option value="<?= e($l) ?>"<?= $rev['original_lang'] === $l ? ' selected' : '' ?>><?= e($langName($l)) ?></option><?php endforeach; ?>
        </select></div>
      <?php foreach (Projects::LISTING_LANGS as $l): $isOrig = $rev['original_lang'] === $l; $dir = $l === 'ar' ? 'rtl' : 'ltr'; ?>
      <details class="lang-box" data-lang="<?= e($l) ?>"<?= $isOrig || $txt($l, 'tagline') !== '' || isset($errors['tagline_' . $l]) || isset($errors['description_' . $l]) ? ' open' : '' ?>>
        <summary><b><?= e($langName($l)) ?></b> <span class="lb-orig"<?= $isOrig ? '' : ' hidden' ?>><?= e(t('dev.texts.original')) ?></span><span class="lb-opt"<?= $isOrig ? ' hidden' : '' ?>><?= e(t('dev.texts.optional')) ?></span>
          <?php if ($txt($l, 'tagline') !== ''): ?><span class="badge active"><?= e(t('dev.texts.filled')) ?></span><?php endif; ?></summary>
        <div class="form">
          <div class="field" id="f-tagline_<?= $l ?>"><label for="tagline_<?= $l ?>"><?= e(t('dev.field.tagline', ['lang' => $langName($l)])) ?></label>
            <input class="inp" id="tagline_<?= $l ?>" name="tagline_<?= $l ?>" maxlength="160" lang="<?= $l ?>" dir="<?= $dir ?>" value="<?= e($txt($l, 'tagline')) ?>" placeholder="<?= e(t('dev.ph.tagline')) ?>" data-count<?= $fa('tagline_' . $l) ?>>
            <p class="hint"><?= e(t('dev.hint.tagline')) ?> <span class="cnt" aria-live="polite"></span></p><?= $fe('tagline_' . $l) ?></div>
          <div class="field" id="f-description_<?= $l ?>"><label for="description_<?= $l ?>"><?= e(t('dev.field.description', ['lang' => $langName($l)])) ?></label>
            <textarea class="inp" id="description_<?= $l ?>" name="description_<?= $l ?>" rows="7" maxlength="5000" lang="<?= $l ?>" dir="<?= $dir ?>"<?= $fa('description_' . $l) ?>><?= e($txt($l, 'description')) ?></textarea>
            <p class="hint"><?= e(t('dev.hint.description')) ?></p><?= $fe('description_' . $l) ?></div>
          <div class="field"><label for="features_<?= $l ?>"><?= e(t('dev.field.features', ['lang' => $langName($l)])) ?></label>
            <textarea class="inp" id="features_<?= $l ?>" name="features_<?= $l ?>" rows="4" maxlength="2000" lang="<?= $l ?>" dir="<?= $dir ?>" placeholder="<?= e(t('dev.ph.features')) ?>"><?= e($txt($l, 'features')) ?></textarea>
            <p class="hint"><?= e(t('dev.hint.features')) ?></p></div>
        </div>
      </details>
      <?php endforeach; ?>
    </section>

    <section class="panel df-sec" id="liens">
      <div class="ph"><h2><span class="n">3</span><?= e(t('dev.sec.links')) ?></h2></div>
      <p class="pn"><?= e(t('dev.links.note')) ?></p>
      <?= $fe('links') ?>
      <div class="form" id="f-links">
        <?php foreach (['website_url' => ['web', 'https://www.exemple.dz'], 'android_url' => ['android', 'https://play.google.com/store/apps/details?id=dz.exemple.app'], 'ios_url' => ['ios', 'https://apps.apple.com/dz/app/exemple/id1234567890']] as $col => [$ic, $ph]): ?>
        <div class="field" id="f-<?= $col ?>"><label for="<?= $col ?>"><?= icon($ic) ?> <?= e(t('dev.field.' . $col)) ?></label>
          <input class="inp" id="<?= $col ?>" name="<?= $col ?>" type="url" dir="ltr" inputmode="url" maxlength="500" value="<?= e((string) $rev[$col]) ?>" placeholder="<?= e($ph) ?>"<?= $fa($col) ?>><?= $fe($col) ?></div>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="panel df-sec" id="visuels">
      <div class="ph"><h2><span class="n">4</span><?= e(t('dev.sec.visuals')) ?></h2></div>
      <p class="pn"><?= e(t('dev.visuals.note', ['n' => Projects::MAX_SHOTS, 'max' => $maxUp])) ?></p>
      <div class="field"><span class="lbl"><?= e(t('dev.field.cover')) ?></span>
        <?php if (!empty($rev['cover_path'])): ?>
        <div class="cover-prev"><img src="<?= upload_url($rev['cover_path']) ?>" alt=""><label class="chk"><input type="checkbox" name="remove_cover" value="1"> <span><?= e(t('dev.upload.remove')) ?></span></label></div>
        <?php endif; ?>
        <label class="btn s sm file-btn"><?= icon('plus') ?><span><?= e(t(empty($rev['cover_path']) ? 'dev.upload.choose' : 'dev.upload.replace')) ?></span><input type="file" name="cover" accept="image/png,image/jpeg,image/webp" data-file></label>
        <p class="hint"><?= e(t('dev.hint.cover')) ?></p></div>
      <div class="field"><span class="lbl"><?= e(t('dev.field.shots')) ?></span>
        <?php if ($rev['images']): ?>
        <ol class="shots">
          <?php foreach ($rev['images'] as $i => $im): ?>
          <li>
            <img src="<?= upload_url($im['path']) ?>" alt="<?= e(t('project.shot_alt', ['n' => $i + 1, 'name' => $rev['name']])) ?>" loading="lazy">
            <div class="sh-acts">
              <button class="ib" type="submit" name="action" value="img_up_<?= (int) $im['id'] ?>"<?= $i === 0 ? ' disabled' : '' ?> aria-label="<?= e(t('dev.img.before')) ?>"><span class="fl">←</span></button>
              <button class="ib" type="submit" name="action" value="img_down_<?= (int) $im['id'] ?>"<?= $i === count($rev['images']) - 1 ? ' disabled' : '' ?> aria-label="<?= e(t('dev.img.after')) ?>"><span class="fl">→</span></button>
              <label class="chk rm"><input type="checkbox" name="remove_img[]" value="<?= (int) $im['id'] ?>"> <span><?= e(t('dev.upload.remove')) ?></span></label>
            </div>
          </li>
          <?php endforeach; ?>
        </ol>
        <?php endif; ?>
        <?php if (count($rev['images']) < Projects::MAX_SHOTS): ?>
        <label class="btn s sm file-btn"><?= icon('plus') ?><span><?= e(t('dev.upload.add_shots')) ?></span><input type="file" name="shots[]" accept="image/png,image/jpeg,image/webp" multiple data-file></label>
        <?php endif; ?>
        <p class="hint"><?= e(t('dev.hint.shots')) ?></p></div>
    </section>
  </fieldset>
  </div>

  <aside class="df-side">
    <div class="panel">
      <div class="ph"><h2><?= e(t('dev.side.title')) ?></h2></div>
      <div class="prog-ring" aria-hidden="true"><i style="width:<?= $done * 25 ?>%"></i></div>
      <p class="pn"><?= e(t('dev.side.progress', ['n' => $done])) ?></p>
      <ol class="checklist">
        <?php foreach ($sections as $id => [$label, $ok]): ?><li class="<?= $ok ? 'ok' : '' ?>"><a href="#<?= $id ?>"><i><?= $ok ? icon('check') : '' ?></i><?= e($label) ?></a></li><?php endforeach; ?>
      </ol>
      <?php if (!$locked): ?>
      <div class="side-acts">
        <button class="btn s" type="submit" name="action" value="draft"><?= e(t('dev.act.draft')) ?></button>
        <button class="btn s" type="submit" name="action" value="preview"><?= icon('eye') ?><span><?= e(t('dev.act.preview')) ?></span></button>
        <button class="btn p" type="submit" name="action" value="submit"><?= e(t(!empty($state['live']) ? 'dev.act.submit_edit' : 'dev.act.submit')) ?></button>
      </div>
      <p class="pn" style="margin:10px 0 0"><?= e(t('dev.side.note')) ?></p>
      <?php elseif ($k === 'pending'): ?>
      <a class="btn s" href="<?= href('/dev/projets/' . (int) $project['id'] . '/apercu') ?>" style="width:100%"><?= icon('eye') ?><span><?= e(t('dev.act.preview')) ?></span></a>
      <?php endif; ?>
    </div>
  </aside>
</form>

<?php if (!$isNew && empty($project['live_revision_id']) && $k !== 'pending'): ?>
<section class="panel danger" style="margin-top:18px">
  <div class="ph"><h2><?= e(t('dev.delete.title')) ?></h2></div>
  <p class="pn"><?= e(t('dev.delete.note')) ?></p>
  <form method="post" action="<?= href('/dev/projets/' . (int) $project['id'] . '/supprimer') ?>" data-confirm="<?= e(t('dev.delete.confirm')) ?>"><?= csrf_field() ?><button class="btn s sm" type="submit" style="color:var(--bad);border-color:#f0c4bf"><?= e(t('dev.delete.submit')) ?></button></form>
</section>
<?php endif; ?>
