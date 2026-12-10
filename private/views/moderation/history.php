<?php use Pepite\I18n; ?>
<div class="sm-head"><div><h1><?= e(t('menu.history')) ?></h1><p><?= e(t($mine ? 'mod.hist.sub_mine' : 'mod.hist.sub_all')) ?></p></div></div>
<nav class="cat-chips" aria-label="<?= e(t('common.filter')) ?>">
  <?php if ($isAdmin): ?>
  <a href="<?= href('/moderation/historique', array_filter(['type' => $type])) ?>"<?= !$mine ? ' aria-current="true"' : '' ?>><?= e(t('mod.hist.everyone')) ?></a>
  <a href="<?= href('/moderation/historique', array_filter(['qui' => 'moi', 'type' => $type])) ?>"<?= $mine ? ' aria-current="true"' : '' ?>><?= e(t('mod.hist.me')) ?></a>
  <span style="width:12px"></span>
  <?php endif; ?>
  <a href="<?= href('/moderation/historique', array_filter(['qui' => $isAdmin && $mine ? 'moi' : null])) ?>"<?= $type === '' ? ' aria-current="true"' : '' ?>><?= e(t('common.all')) ?></a>
  <?php foreach (['approve', 'changes', 'reject'] as $d): ?>
  <a href="<?= href('/moderation/historique', array_filter(['qui' => $isAdmin && $mine ? 'moi' : null, 'type' => $d])) ?>"<?= $type === $d ? ' aria-current="true"' : '' ?>><?= e(t('mod.hist.moderation.' . $d)) ?></a>
  <?php endforeach; ?>
</nav>
<section class="panel">
<?php if (!$rows): ?>
  <div class="empty"><?= icon('history') ?><span><?= e(t('mod.hist.empty')) ?></span></div>
<?php else: ?>
  <div class="scroll"><table class="stack one">
    <thead><tr><th><?= e(t('admin.log.col_date')) ?></th><th><?= e(t('mod.col.project')) ?></th><th><?= e(t('mod.col.decision')) ?></th><?php if (!$mine): ?><th><?= e(t('mod.col.moderator')) ?></th><?php endif; ?><th><?= e(t('mod.dec.note')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $d = json_decode((string) $r['details'], true) ?: []; $kind = substr($r['action'], 11); ?>
      <tr>
        <td data-l="<?= e(t('admin.log.col_date')) ?>"><span class="nw"><?= e(I18n::date($r['created_at'], 'datetime')) ?></span></td>
        <td class="c-pj" data-l="<?= e(t('mod.col.project')) ?>"><?php if (!empty($r['slug']) && $r['live_revision_id']): ?><a class="u" href="<?= href('/projet/' . $r['slug']) ?>"><?= e($d['name'] ?? '#' . $r['target_id']) ?></a><?php else: ?><b><?= e($d['name'] ?? '#' . $r['target_id']) ?></b><?php endif; ?><small><?= e(t(!empty($d['edit']) ? 'mod.type.edit' : 'mod.type.new')) ?></small></td>
        <td data-l="<?= e(t('mod.col.decision')) ?>"><span class="st-badge <?= ['approve' => 'approved', 'changes' => 'changes_requested', 'reject' => 'rejected'][$kind] ?? '' ?>"><?= e(t('mod.hist.' . $r['action'])) ?></span></td>
        <?php if (!$mine): ?><td data-l="<?= e(t('mod.col.moderator')) ?>"><?= e($r['actor'] ?? '—') ?></td><?php endif; ?>
        <td data-l="<?= e(t('mod.dec.note')) ?>" dir="auto"><?= e($d['note'] ?? '') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</section>
