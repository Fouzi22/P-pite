<?php
use Pepite\I18n;
?>
<div class="sm-head"><div><h1><?= e(t('menu.moderators')) ?></h1><p><?= e(t('admin.mods.sub')) ?></p></div>
  <a class="btn s sm" href="<?= href('/moderation') ?>"><?= icon('inbox') ?><span><?= e(tp('admin.mods.pending', $pending)) ?></span></a></div>
<section class="panel">
  <div class="scroll"><table class="stack one lbl">
    <thead><tr><th><?= e(t('admin.users.col_user')) ?></th><th class="num"><?= e(t('admin.mods.d30')) ?></th><th class="num"><?= e(t('admin.mods.total')) ?></th><th><?= e(t('admin.mods.split')) ?></th><th class="num"><?= e(t('admin.mods.reports')) ?></th><th><?= e(t('admin.mods.last')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td class="c-pj" data-l="<?= e(t('admin.users.col_user')) ?>"><a class="u" href="<?= href('/admin/utilisateurs/' . (int) $r['id']) ?>"><?= e($r['display_name']) ?></a><small><span class="badge <?= e($r['role']) ?>"><?= e(role_label($r['role'])) ?></span><?= $r['status'] === 'suspended' ? ' · ' . e(t('status.suspended')) : '' ?></small></td>
        <td class="num" data-l="<?= e(t('admin.mods.d30')) ?>"><b><?= e(I18n::number((int) $r['decisions30'])) ?></b></td>
        <td class="num" data-l="<?= e(t('admin.mods.total')) ?>"><?= e(I18n::number((int) $r['decisions'])) ?></td>
        <td data-l="<?= e(t('admin.mods.split')) ?>"><?= e(t('admin.mods.split_v', ['a' => (int) $r['approved'], 'c' => (int) $r['changes'], 'r' => (int) $r['rejected']])) ?></td>
        <td class="num" data-l="<?= e(t('admin.mods.reports')) ?>"><?= e(I18n::number((int) $r['reports'])) ?></td>
        <td data-l="<?= e(t('admin.mods.last')) ?>"><span class="nw"><?= e($r['last_action'] ? I18n::date($r['last_action'], 'datetime') : t('common.never')) ?></span></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="pn" style="margin:12px 0 0"><?= e(t('admin.mods.note')) ?></p>
</section>
