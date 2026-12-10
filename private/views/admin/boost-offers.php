<?php
use Pepite\Boost;

$f = $edit ?: [];
$v = static fn(string $k, $d = '') => $old[$k] ?? ($f[$k] ?? $d);
?>
<div class="sm-head"><div><h1><?= e(t('menu.offers')) ?></h1><p><?= e(t('admin.offers.sub')) ?></p></div></div>
    <section class="panel">
      <?php if (!$rows): ?>
        <div class="empty"><?= icon('rocket') ?><span><?= e(t('admin.offers.none')) ?></span></div>
      <?php else: ?>
      <div class="scroll"><table class="stack">
        <thead><tr><th><?= e(t('boost.col.offer')) ?></th><th><?= e(t('boost.recap.where')) ?></th><th class="num"><?= e(t('boost.col.amount')) ?></th><th><?= e(t('admin.offers.slots')) ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $o): ?>
          <tr>
            <td data-l="<?= e(t('boost.col.offer')) ?>"><b><?= e(Boost::offerName($o)) ?></b><small><?= e(tp('boost.n.days', (int) $o['duration_days'])) ?> · <?= e(t((int) $o['is_active'] ? 'admin.offers.on' : 'admin.offers.off')) ?></small></td>
            <td data-l="<?= e(t('boost.recap.where')) ?>"><?= e(t('boost.place.' . $o['placement'])) ?></td>
            <td class="num" data-l="<?= e(t('boost.col.amount')) ?>"><?= da((int) $o['price_da']) ?></td>
            <td data-l="<?= e(t('admin.offers.slots')) ?>"><?= e(t('admin.offers.used', ['a' => (int) $o['used'], 'b' => (int) $o['max_slots']])) ?><small><?= e(tp('boost.n.paid', (int) $o['sold'])) ?></small></td>
            <td><a class="btn s sm" href="<?= href('/admin/boost/offres', ['modifier' => (int) $o['id']]) ?>#offre"><?= e(t('common.edit')) ?></a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php endif; ?>
      <p class="pn" style="margin:12px 0 0"><?= e(t('admin.offers.note')) ?></p>
    </section>
    <form class="panel form offer-form" id="offre" method="post" action="<?= href('/admin/boost/offres') ?>" novalidate>
      <?= csrf_field() ?>
      <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int) $edit['id'] ?>"><?php endif; ?>
      <div class="ph"><h2><?= e(t($edit ? 'admin.offers.edit' : 'admin.offers.new')) ?></h2><?php if ($edit): ?><a href="<?= href('/admin/boost/offres') ?>"><?= e(t('common.cancel')) ?></a><?php endif; ?></div>
      <div class="of-grid">
      <?php foreach (['fr' => 'Français', 'ar' => 'العربية', 'en' => 'English'] as $l => $lbl): ?>
      <div class="field"><label for="on<?= $l ?>"><?= e(t('admin.offers.name')) ?> · <?= e($lbl) ?></label><input class="inp" id="on<?= $l ?>" name="name_<?= $l ?>" maxlength="60" dir="<?= $l === 'ar' ? 'rtl' : 'ltr' ?>" lang="<?= $l ?>" value="<?= e($v('name_' . $l)) ?>"<?= field_attrs($errors, 'name_' . $l) ?>><?= field_error($errors, 'name_' . $l) ?></div>
      <?php endforeach; ?>
      </div>
      <div class="of-grid four">
      <div class="field"><label for="opr"><?= e(t('admin.offers.price')) ?></label><input class="inp" id="opr" name="price_da" inputmode="numeric" dir="ltr" value="<?= e($v('price_da')) ?>"<?= field_attrs($errors, 'price_da') ?>><?= field_error($errors, 'price_da') ?></div>
      <div class="field"><label for="odu"><?= e(t('admin.offers.duration')) ?></label><input class="inp" id="odu" name="duration_days" inputmode="numeric" dir="ltr" value="<?= e($v('duration_days')) ?>"<?= field_attrs($errors, 'duration_days') ?>><?= field_error($errors, 'duration_days') ?></div>
      <div class="field"><label for="opl"><?= e(t('boost.recap.where')) ?></label>
        <select class="inp" id="opl" name="placement"><?php foreach (Boost::PLACEMENTS as $p): ?><option value="<?= e($p) ?>"<?= $v('placement') === $p ? ' selected' : '' ?>><?= e(t('boost.place.' . $p)) ?></option><?php endforeach; ?></select><?= field_error($errors, 'placement') ?></div>
      <div class="field"><label for="osl"><?= e(t('admin.offers.slots')) ?></label><input class="inp" id="osl" name="max_slots" inputmode="numeric" dir="ltr" value="<?= e($v('max_slots', '3')) ?>"<?= field_attrs($errors, 'max_slots') ?>><p class="hint"><?= e(t('admin.offers.slots_hint')) ?></p><?= field_error($errors, 'max_slots') ?></div>
      </div>
      <div class="field"><label class="chk"><input type="checkbox" name="is_active" value="1"<?= (int) $v('is_active', 1) ? ' checked' : '' ?>> <span><?= e(t('admin.offers.active')) ?></span></label></div>
      <div class="acts"><button class="btn p" type="submit"><?= e(t('common.save')) ?></button></div>
    </form>
