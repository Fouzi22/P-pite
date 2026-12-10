<?php
use Pepite\I18n;

$backUrl = href('/admin/traductions') . (preg_match('/^[a-z0-9_=&%.+-]*$/i', $back) && $back !== '' ? '?' . $back : '');
$names = ['fr' => 'Français', 'ar' => 'العربية', 'en' => 'English'];
?>
<p style="margin:0 0 8px"><a href="<?= e($backUrl) ?>" style="color:var(--mute);text-decoration:none"><span class="fl">←</span> <?= e(t('menu.translations')) ?></a></p>
<div class="sm-head"><div><h1><?= e(t('admin.tr.edit_title')) ?></h1><p><code class="ref"><?= e($key) ?></code></p></div></div>
<?php if ($plural): ?>
<section class="panel"><p class="pn" style="margin:0"><?= e(t('admin.tr.err.plural')) ?></p></section>
<?php else: ?>
<form class="panel form" method="post" action="<?= href('/admin/traductions/modifier') ?>" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="cle" value="<?= e($key) ?>">
  <?php if ($vars): ?><p class="notice"><?= icon('info') ?><span><?= e(t('admin.tr.vars_note', ['vars' => '{' . implode('}, {', $vars) . '}'])) ?></span></p><?php endif; ?>
  <?php foreach ($names as $l => $lbl):
      $cur = $old['value_' . $l] ?? ($over[$l] ?? (string) $files[$l]);
      $long = mb_strlen((string) $files[$l]) > 90 || str_contains((string) $files[$l], "\n"); ?>
  <div class="field tr-field">
    <label for="tv<?= $l ?>"><?= e($lbl) ?><?php if ($over[$l] !== null): ?> <span class="st-badge pending"><?= e(t('admin.tr.edited')) ?></span><?php endif; ?></label>
    <textarea class="inp" id="tv<?= $l ?>" name="value_<?= $l ?>" rows="<?= $long ? 8 : 2 ?>" maxlength="5000" lang="<?= $l ?>" dir="<?= $l === 'ar' ? 'rtl' : 'ltr' ?>"<?= field_attrs($errors, 'value_' . $l) ?>><?= e($cur) ?></textarea>
    <?php if ($over[$l] !== null): ?>
      <p class="hint"><?= e(t('admin.tr.original')) ?> <bdi lang="<?= $l ?>" dir="<?= $l === 'ar' ? 'rtl' : 'ltr' ?>"><?= e(mb_strimwidth((string) $files[$l], 0, 300, '…')) ?></bdi></p>
      <label class="chk"><input type="checkbox" name="reset_<?= $l ?>" value="1"> <span><?= e(t('admin.tr.reset')) ?></span></label>
    <?php endif; ?>
    <?= field_error($errors, 'value_' . $l) ?>
  </div>
  <?php endforeach; ?>
  <p class="pn"><?= e(t('admin.tr.save_note')) ?></p>
  <div class="acts"><button class="btn p" type="submit"><?= e(t('common.save')) ?></button></div>
</form>
<?php if ($history): ?>
<section class="panel" style="margin-top:18px">
  <div class="ph"><h2><?= e(t('admin.tr.history')) ?></h2></div>
  <ul class="feed"><?php foreach ($history as $h): $d = json_decode((string) $h['details'], true) ?: []; ?>
    <li><time><?= e(I18n::date($h['created_at'], 'datetime')) ?></time><span><?= e(t('admin.tr.history_line', ['actor' => $h['actor'] ?? t('audit.system'), 'langs' => strtoupper(implode(', ', $d['langs'] ?? []))])) ?></span></li>
  <?php endforeach; ?></ul>
</section>
<?php endif; ?>
<?php endif; ?>
