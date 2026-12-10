<?php
use Pepite\I18n;

$f = $edit ?: [];
$v = static fn(string $k, $d = '') => $old[$k] ?? ($f[$k] ?? $d);
$lang = I18n::lang();
?>
<div class="sm-head"><div><h1><?= e(t('menu.categories')) ?></h1><p><?= e(t('admin.cat.sub')) ?></p></div></div>
<section class="panel">
  <?php if (!$rows): ?>
    <div class="empty"><?= icon('tags') ?><span><?= e(t('admin.cat.none')) ?></span></div>
  <?php else: ?>
  <ol class="sel-list cat-list">
    <?php foreach ($rows as $i => $c): ?>
    <li class="<?= (int) $c['is_active'] ? '' : 'off' ?>">
      <span class="cat-ic"><?= icon($c['icon']) ?></span>
      <span class="sl-n"><b><?= e($c['name_' . $lang]) ?></b>
        <small><span lang="fr"><?= e($c['name_fr']) ?></span> · <span lang="ar" dir="rtl"><?= e($c['name_ar']) ?></span> · <span lang="en"><?= e($c['name_en']) ?></span></small>
        <small><?= ltr('/categorie/' . $c['slug'], 'ref') ?> · <?= e(tp('admin.cat.n_live', (int) $c['live'])) ?><?= (int) $c['is_active'] ? '' : ' · ' . e(t('admin.cat.hidden')) ?></small></span>
      <span class="sl-a">
        <form method="post" action="<?= href('/admin/categories/' . (int) $c['id'] . '/monter') ?>"><?= csrf_field() ?><button class="ib" type="submit"<?= $i === 0 ? ' disabled' : '' ?> aria-label="<?= e(t('admin.sel.up')) ?>">↑</button></form>
        <form method="post" action="<?= href('/admin/categories/' . (int) $c['id'] . '/descendre') ?>"><?= csrf_field() ?><button class="ib" type="submit"<?= $i === count($rows) - 1 ? ' disabled' : '' ?> aria-label="<?= e(t('admin.sel.down')) ?>">↓</button></form>
        <a class="btn s sm" href="<?= href('/admin/categories', ['modifier' => (int) $c['id']]) ?>#categorie"><?= e(t('common.edit')) ?></a>
        <?php if (!(int) $c['used']): ?>
        <form method="post" action="<?= href('/admin/categories/' . (int) $c['id'] . '/supprimer') ?>" data-confirm="<?= e(t('admin.cat.delete_confirm')) ?>"><?= csrf_field() ?><button class="ib" type="submit" aria-label="<?= e(t('admin.cat.delete')) ?>"><?= icon('close') ?></button></form>
        <?php endif; ?>
      </span>
    </li>
    <?php endforeach; ?>
  </ol>
  <?php endif; ?>
  <p class="pn" style="margin:12px 0 0"><?= e(t('admin.cat.note')) ?></p>
</section>

<form class="panel form offer-form" id="categorie" method="post" action="<?= href('/admin/categories') ?>" novalidate>
  <?= csrf_field() ?>
  <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int) $edit['id'] ?>"><?php endif; ?>
  <div class="ph"><h2><?= e(t($edit ? 'admin.cat.edit' : 'admin.cat.new')) ?></h2><?php if ($edit): ?><a href="<?= href('/admin/categories') ?>"><?= e(t('common.cancel')) ?></a><?php endif; ?></div>
  <div class="of-grid">
  <?php foreach (['fr' => 'Français', 'ar' => 'العربية', 'en' => 'English'] as $l => $lbl): ?>
    <div class="field"><label for="cn<?= $l ?>"><?= e(t('admin.offers.name')) ?> · <?= e($lbl) ?></label><input class="inp" id="cn<?= $l ?>" name="name_<?= $l ?>" maxlength="80" dir="<?= $l === 'ar' ? 'rtl' : 'ltr' ?>" lang="<?= $l ?>" value="<?= e($v('name_' . $l)) ?>"<?= field_attrs($errors, 'name_' . $l) ?>><?= field_error($errors, 'name_' . $l) ?></div>
  <?php endforeach; ?>
  </div>
  <div class="of-grid">
    <div class="field"><label for="cslug"><?= e(t('admin.cat.slug')) ?></label><input class="inp" id="cslug" name="slug" maxlength="60" dir="ltr" value="<?= e($v('slug')) ?>"<?= field_attrs($errors, 'slug') ?>><p class="hint"><?= e(t('admin.cat.slug_hint')) ?></p><?= field_error($errors, 'slug') ?></div>
    <fieldset class="field" style="grid-column:span 2"><legend class="lbl"><?= e(t('admin.cat.icon')) ?></legend>
      <div class="icon-pick">
        <?php foreach ($icons as $ic): ?><label title="<?= e($ic) ?>"><input type="radio" name="icon" value="<?= e($ic) ?>"<?= $v('icon', 'grid') === $ic ? ' checked' : '' ?>><span><?= icon($ic) ?></span></label><?php endforeach; ?>
      </div><?= field_error($errors, 'icon') ?></fieldset>
  </div>
  <div class="field"><label class="chk"><input type="checkbox" name="is_active" value="1"<?= (int) $v('is_active', 1) ? ' checked' : '' ?>> <span><?= e(t('admin.cat.active')) ?></span></label></div>
  <div class="acts"><button class="btn p" type="submit"><?= e(t('common.save')) ?></button></div>
</form>
