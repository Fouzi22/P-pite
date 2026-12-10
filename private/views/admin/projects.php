<?php
use Pepite\I18n;

$qs = static fn(array $extra = []) => array_filter($extra + $filters + ['page' => null], static fn($v) => $v !== '' && $v !== null);
$bq = http_build_query($qs(['page' => $page > 1 ? $page : null]), '', '&', PHP_QUERY_RFC3986);
$back = '/admin/projets' . ($bq !== '' ? '?' . $bq : '');
?>
<div class="sm-head"><div><h1><?= e(t('admin.projects.title')) ?></h1><p><?= e(t('admin.projects.sub', ['n' => I18n::number((int) $counts['total'])])) ?></p></div></div>
<nav class="stabs" aria-label="<?= e(t('admin.users.status')) ?>">
  <a href="<?= href('/admin/projets', $qs(['statut' => null])) ?>"<?= $filters['statut'] === '' ? ' aria-current="page"' : '' ?>><?= e(t('common.all')) ?> <b><?= e(I18n::number((int) $counts['total'])) ?></b></a>
  <?php foreach (['live', 'pending', 'changes_requested', 'draft', 'rejected', 'suspended'] as $s): ?>
  <a href="<?= href('/admin/projets', $qs(['statut' => $s])) ?>"<?= $filters['statut'] === $s ? ' aria-current="page"' : '' ?>><?= e(t('admin.projects.st.' . $s)) ?> <b><?= e(I18n::number((int) $counts[$s])) ?></b></a>
  <?php endforeach; ?>
</nav>
<form class="filters" method="get" action="<?= href('/admin/projets') ?>">
  <?php if ($filters['statut'] !== ''): ?><input type="hidden" name="statut" value="<?= e($filters['statut']) ?>"><?php endif; ?>
  <div class="field grow"><label for="pq"><?= e(t('admin.projects.search')) ?></label><input class="inp" id="pq" name="q" type="search" value="<?= e($filters['q']) ?>" placeholder="<?= e(t('admin.projects.search_ph')) ?>"></div>
  <div class="field"><label for="pc"><?= e(t('catalogue.f.category')) ?></label>
    <select class="inp" id="pc" name="cat"><option value=""><?= e(t('common.all')) ?></option>
      <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (string) $filters['cat'] === (string) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
    </select></div>
  <button class="btn k" type="submit" style="min-height:44px"><?= e(t('common.filter')) ?></button>
</form>
<section class="panel">
<?php if (!$rows): ?>
  <div class="empty"><?= icon('folder') ?><span><?= e(t('admin.projects.none')) ?></span></div>
<?php else: ?>
  <div class="scroll"><table class="stack">
    <thead><tr><th><?= e(t('mod.col.project')) ?></th><th><?= e(t('admin.users.status')) ?></th><th><?= e(t('catalogue.f.category')) ?></th><th class="num"><?= e(t('admin.projects.v30')) ?></th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r):
        $live = $r['live_revision_id'] !== null;
        $key = (int) $r['is_suspended'] ? 'suspended' : ($live ? 'approved' : $r['cur_status']);
        $editing = $live && !(int) $r['is_suspended'] && (int) $r['current_revision_id'] !== (int) $r['live_revision_id'] && in_array($r['cur_status'], ['pending', 'changes_requested', 'rejected'], true); ?>
      <tr>
        <td class="c-pj" data-l="<?= e(t('mod.col.project')) ?>"><div class="cid"><?= project_logo($r, 36) ?><div><b><?= e($r['name']) ?></b><small><a href="<?= href('/admin/utilisateurs/' . (int) $r['owner_id']) ?>" style="color:inherit"><?= e($r['owner']) ?></a><?= (int) $r['is_demo'] ? ' · ' . e(t('admin.projects.demo')) : '' ?></small></div></div></td>
        <td data-l="<?= e(t('admin.users.status')) ?>"><span class="st-badge <?= e($key) ?>"><?= e(t('dev.status.' . $key)) ?></span>
          <?php if ($editing): ?><small><?= e(t('admin.projects.update', ['status' => t('dev.status.' . $r['cur_status'])])) ?></small><?php endif; ?>
          <?php if ($r['sponsored']): ?><small><span class="tag sp"><?= e(t('home.sponsored')) ?></span></small><?php endif; ?>
          <?php if ((int) $r['open_reports']): ?><small><a href="<?= href('/moderation/signalements') ?>" style="color:var(--warn)"><?= e(tp('mod.n.reports', (int) $r['open_reports'])) ?></a></small><?php endif; ?></td>
        <td data-l="<?= e(t('catalogue.f.category')) ?>"><?= e($r['cat_name'] ?? '—') ?></td>
        <td class="num" data-l="<?= e(t('admin.projects.v30')) ?>"><?= e(I18n::number((int) $r['v30'])) ?></td>
        <td class="p-acts">
          <a class="btn s sm" href="<?= href('/moderation/fiches/' . (int) $r['current_revision_id']) ?>"><?= e(t('admin.projects.review')) ?></a>
          <?php if ($live && !(int) $r['is_suspended']): ?><a class="btn t sm" href="<?= href('/projet/' . $r['slug']) ?>" target="_blank"><?= e(t('common.open')) ?></a><?php endif; ?>
          <?php if ((int) $r['is_suspended']): ?>
            <form method="post" action="<?= href('/admin/projets/' . (int) $r['id'] . '/restaurer') ?>"><?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>"><button class="btn p sm" type="submit"><?= e(t('admin.project.restore')) ?></button></form>
          <?php elseif ($live): ?>
            <details class="camp-stop"><summary><?= e(t('admin.project.suspend')) ?></summary>
              <form class="form" method="post" action="<?= href('/admin/projets/' . (int) $r['id'] . '/suspendre') ?>" data-confirm="<?= e(t('admin.project.suspend_confirm')) ?>"><?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
                <div class="field"><label for="sr<?= (int) $r['id'] ?>"><?= e(t('admin.user.reason')) ?></label><input class="inp" id="sr<?= (int) $r['id'] ?>" name="reason" maxlength="255" required></div>
                <button class="btn s sm" type="submit" style="color:var(--bad);border-color:#f0c4bf"><?= e(t('admin.project.suspend')) ?></button></form>
            </details>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php if ($pages > 1): ?>
  <div class="pager">
    <?php if ($page > 1): ?><a class="btn s sm" href="<?= href('/admin/projets', $qs(['page' => $page - 1 > 1 ? $page - 1 : null])) ?>"><span class="fl">←</span> <?= e(t('common.prev')) ?></a><?php else: ?><span></span><?php endif; ?>
    <span><?= e(t('common.page_of', ['a' => $page, 'b' => $pages])) ?></span>
    <?php if ($page < $pages): ?><a class="btn s sm" href="<?= href('/admin/projets', $qs(['page' => $page + 1])) ?>"><?= e(t('common.next')) ?> <span class="fl">→</span></a><?php else: ?><span></span><?php endif; ?>
  </div>
  <?php endif; ?>
<?php endif; ?>
</section>
