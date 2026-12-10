<?php use Pepite\I18n; ?>
<div class="sm-head"><div><h1><?= e(t('menu.reports')) ?></h1><p><?= e(t('mod.rep.sub')) ?></p></div></div>
<nav class="cat-chips" aria-label="<?= e(t('mod.rep.filter')) ?>">
  <?php foreach (['open' => (int) ($counts['open'] ?? 0), 'forwarded' => (int) ($counts['forwarded'] ?? 0), 'closed' => (int) ($counts['dismissed'] ?? 0) + (int) ($counts['resolved'] ?? 0)] as $k => $n): ?>
  <a href="<?= href('/moderation/signalements', ['statut' => $k]) ?>"<?= $tab === $k ? ' aria-current="true"' : '' ?>><?= e(t('mod.rep.tab.' . $k)) ?> · <?= e(I18n::number($n)) ?></a>
  <?php endforeach; ?>
</nav>

<?php if (!$rows): ?>
<div class="big-empty"><span class="ill"><?= icon('flag') ?></span><h2><?= e(t('mod.rep.empty.' . $tab)) ?></h2></div>
<?php else: ?>
<div class="rep-list">
  <?php foreach ($rows as $r): ?>
  <article class="panel rep-item">
    <div class="ri-head">
      <div><b><a href="<?= href('/projet/' . $r['slug']) ?>" target="_blank"><?= e($r['name']) ?></a></b>
        <?php if ((int) $r['is_suspended'] === 1): ?><span class="st-badge suspended"><?= e(t('dev.status.suspended')) ?></span><?php endif; ?>
        <?php if ((int) $r['open_count'] > 1): ?><span class="st-badge changes_requested"><?= e(tp('mod.n.reports', (int) $r['open_count'])) ?></span><?php endif; ?></div>
      <time><?= e(I18n::date($r['created_at'], 'datetime')) ?></time>
    </div>
    <p class="ri-reason"><span class="badge"><?= e(t('report.reason.' . $r['reason'])) ?></span> <?= $r['message'] ? '<bdi dir="auto">' . e($r['message']) . '</bdi>' : '<em>' . e(t('mod.rep.no_message')) . '</em>' ?></p>
    <p class="pn" style="margin:0"><?= e(t('mod.rep.by', ['who' => $r['reporter'] ?? t('mod.rep.visitor')])) ?></p>
    <?php if ($tab === 'closed' || ($tab === 'forwarded' && !$isAdmin)): ?>
      <p class="ri-done"><?= e(t('mod.rep.status.' . $r['status'])) ?><?= $r['handler'] ? ' · ' . e($r['handler']) : '' ?><?= $r['handling_note'] ? ' · « <bdi dir="auto">' . e($r['handling_note']) . '</bdi> »' : '' ?></p>
    <?php else: ?>
      <?php if ($tab === 'forwarded' && $r['handling_note']): ?><p class="ri-done"><?= e(t('mod.rep.forwarded_by', ['who' => $r['handler'] ?? ''])) ?> « <bdi dir="auto"><?= e($r['handling_note']) ?></bdi> »</p><?php endif; ?>
      <form class="ri-form" method="post" action="<?= href('/moderation/signalements/' . (int) $r['id']) ?>">
        <?= csrf_field() ?><input type="hidden" name="tab" value="<?= e($tab) ?>">
        <label class="sr" for="n<?= (int) $r['id'] ?>"><?= e(t('mod.dec.note')) ?></label>
        <textarea class="inp" dir="auto" id="n<?= (int) $r['id'] ?>" name="note" rows="2" maxlength="500" placeholder="<?= e(t('mod.rep.note_ph')) ?>"></textarea>
        <div class="acts">
          <button class="btn s sm" name="action" value="dismiss"><?= e(t('mod.rep.act.dismiss')) ?></button>
          <?php if ($r['live_revision_id']): ?><button class="btn k sm" name="action" value="correction"><?= e(t('mod.rep.act.correction')) ?></button><?php endif; ?>
          <?php if (!$isAdmin): ?><button class="btn s sm" name="action" value="forward"><?= e(t('mod.rep.act.forward')) ?></button><?php else: ?><button class="btn s sm" name="action" value="resolve"><?= e(t('mod.rep.act.resolve')) ?></button><?php endif; ?>
        </div>
      </form>
      <?php if ($isAdmin && $r['live_revision_id'] && (int) $r['is_suspended'] === 0): ?>
      <form class="ri-form" method="post" action="<?= href('/admin/projets/' . (int) $r['project_id'] . '/suspendre') ?>" data-confirm="<?= e(t('admin.project.suspend_confirm')) ?>">
        <?= csrf_field() ?><input type="hidden" name="back" value="/moderation/signalements?statut=<?= e($tab) ?>">
        <div class="acts"><input class="inp" name="reason" maxlength="255" required placeholder="<?= e(t('admin.project.reason_ph')) ?>" aria-label="<?= e(t('admin.user.reason')) ?>" style="height:38px;flex:1;min-width:180px"><button class="btn s sm" type="submit" style="color:var(--bad);border-color:#f0c4bf"><?= e(t('admin.project.suspend')) ?></button></div>
      </form>
      <?php elseif ($isAdmin && (int) $r['is_suspended'] === 1): ?>
      <form method="post" action="<?= href('/admin/projets/' . (int) $r['project_id'] . '/restaurer') ?>"><?= csrf_field() ?><input type="hidden" name="back" value="/moderation/signalements?statut=<?= e($tab) ?>"><button class="btn s sm" type="submit"><?= e(t('admin.project.restore')) ?></button></form>
      <?php endif; ?>
    <?php endif; ?>
  </article>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<p class="pn" style="margin-top:14px"><?= e(t($isAdmin ? 'mod.rep.help_admin' : 'mod.rep.help')) ?></p>
