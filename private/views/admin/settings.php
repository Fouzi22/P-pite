<?php
$v = static fn(string $k) => $old[$k] ?? $s[$k];
$field = static function (string $name, string $type = 'text', bool $ltr = false, string $extra = '') use ($v, $errors): string {
    return '<div class="field"><label for="' . e($name) . '">' . e(t('settings.' . $name)) . '</label>'
        . '<input class="inp" id="' . e($name) . '" name="' . e($name) . '" type="' . e($type) . '"' . ($ltr ? ' dir="ltr"' : '')
        . ' value="' . e($v($name)) . '"' . field_attrs($errors, $name) . $extra . '>'
        . (t('settings.' . $name . '.hint') !== 'settings.' . $name . '.hint' ? '<p class="hint">' . e(t('settings.' . $name . '.hint')) . '</p>' : '')
        . field_error($errors, $name) . '</div>';
};
$holder = trim($v('ccp_holder_last_name') . ' ' . $v('ccp_holder_first_name'));
?>
<div class="sm-head"><div><h1><?= e(t('admin.settings')) ?></h1><p><?= e(t('admin.settings.sub')) ?></p></div></div>
<form method="post" action="<?= href('/admin/parametres') ?>" novalidate>
  <?= csrf_field() ?>
  <div class="ugrid">
    <section class="panel">
      <div class="ph"><h2><?= e(t('admin.settings.site')) ?></h2></div>
      <div class="form">
        <?= $field('site_name', 'text', false, ' maxlength="80" required') ?>
        <?= $field('contact_email', 'email', true) ?>
        <?= $field('order_expiry_days', 'number', true, ' min="1" max="60" inputmode="numeric"') ?>
      </div>
    </section>
    <section class="panel">
      <div class="ph"><h2><?= e(t('admin.settings.payment')) ?></h2></div>
      <p class="pn"><?= e(t('admin.settings.payment_note')) ?></p>
      <div class="form">
        <div class="row2">
          <?= $field('ccp_holder_last_name', 'text', false, ' maxlength="80" autocomplete="off"') ?>
          <?= $field('ccp_holder_first_name', 'text', false, ' maxlength="80" autocomplete="off"') ?>
        </div>
        <?= $field('ccp_rib', 'text', true, ' inputmode="numeric" maxlength="40" autocomplete="off" placeholder="007 99999 0000000000 00"') ?>
        <?= $field('receipt_email', 'email', true) ?>
        <div class="preview">
          <h3><?= e(t('admin.settings.preview')) ?></h3>
          <dl class="kv" style="background:none;padding:0">
            <dt><?= e(t('settings.holder')) ?></dt><dd><?= $holder !== '' ? e($holder) : '<em>' . e(t('admin.settings.unset')) . '</em>' ?></dd>
            <dt><?= e(t('settings.ccp_rib')) ?></dt><dd><?= $v('ccp_rib') !== '' ? ltr($v('ccp_rib'), 'ref') : '<em>' . e(t('admin.settings.unset')) . '</em>' ?></dd>
            <dt><?= e(t('settings.receipt_email')) ?></dt><dd><?= $v('receipt_email') !== '' ? ltr($v('receipt_email'), 'ref') : '<em>' . e(t('admin.settings.unset')) . '</em>' ?></dd>
          </dl>
        </div>
      </div>
    </section>
  </div>
  <div class="acts" style="margin-top:18px;display:flex;gap:10px"><button class="btn p" type="submit"><?= e(t('common.save')) ?></button></div>
</form>
