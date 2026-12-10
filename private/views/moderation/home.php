<?php
use Pepite\I18n;

$first = $queue[0] ?? null;
$rest = array_slice($queue, 1);
$wait = static function (string $since): string {
    $h = max(0, (int) floor((time() - strtotime($since)) / 3600));
    return $h < 1 ? t('mod.wait.less_hour') : ($h < 24 ? tp('mod.wait.hours', $h) : tp('mod.wait.days', (int) floor($h / 24)));
};
?>
<div class="sm-head"><div><h1><?= e(t('space.mod.queue')) ?></h1><p><?= e(t('space.mod.sub')) ?></p></div></div>

<div class="kpis" style="grid-template-columns:repeat(3,minmax(0,1fr))">
  <div class="kpi<?= $queue ? ' hot' : '' ?>"><span><?= e(t('mod.kpi.pending')) ?></span><b><?= e(I18n::number(count($queue))) ?></b><small><?= e($first ? t('mod.kpi.oldest', ['wait' => $wait($first['submitted_at'])]) : t('admin.kpi.pending_none')) ?></small></div>
  <a class="kpi<?= $stats['reports'] ? ' hot' : '' ?>" href="<?= href('/moderation/signalements') ?>"><span><?= e(t('admin.kpi.reports')) ?></span><b><?= e(I18n::number($stats['reports'])) ?></b><small><?= e(t('mod.kpi.reports_s')) ?></small></a>
  <a class="kpi" href="<?= href('/moderation/historique') ?>"><span><?= e(t('mod.kpi.today')) ?></span><b><?= e(I18n::number($stats['today'])) ?></b><small><?= e(t('mod.kpi.today_s')) ?></small></a>
</div>

<?php if (!$first): ?>
<div class="big-empty">
  <span class="ill"><?= icon('check') ?></span>
  <h2><?= e(t('space.mod.empty_title')) ?></h2>
  <p><?= e(t('space.mod.empty_text')) ?></p>
  <?php if ($stats['reports']): ?><a class="btn s" href="<?= href('/moderation/signalements') ?>"><?= e(t('mod.queue.see_reports')) ?></a><?php endif; ?>
</div>
<?php else: ?>
<section class="next-card" aria-labelledby="next-t" style="--c:<?= e($first['accent_color']) ?>">
  <div class="nc-l">
    <p class="nc-k" id="next-t"><?= e(t('mod.queue.next')) ?></p>
    <div class="cid"><?= project_logo(['name' => $first['name'], 'logo_path' => $first['logo_path'], 'accent_color' => $first['accent_color']], 56) ?>
      <div><h2><?= e($first['name']) ?></h2><small><?= e(t('project.by', ['s' => $first['studio']])) ?></small></div></div>
    <p class="nc-meta">
      <span class="st-badge <?= $first['is_edit'] ? 'live' : 'pending' ?>"><?= e(t($first['is_edit'] ? 'mod.type.edit' : 'mod.type.new')) ?></span>
      <?= e(t('mod.queue.waiting', ['wait' => $wait($first['submitted_at'])])) ?>
      <?php if ($first['open_reports']): ?> · <span class="st-badge changes_requested"><?= e(tp('mod.n.reports', (int) $first['open_reports'])) ?></span><?php endif; ?>
    </p>
  </div>
  <a class="btn p" href="<?= href('/moderation/fiches/' . (int) $first['rev_id']) ?>"><?= e(t('mod.queue.review')) ?><span class="fl"><?= icon('arrow') ?></span></a>
</section>

<?php if ($rest): ?>
<section class="panel">
  <div class="ph"><h2><?= e(t('mod.queue.then')) ?></h2></div>
  <div class="scroll"><table class="stack">
    <thead><tr><th><?= e(t('mod.col.project')) ?></th><th><?= e(t('mod.col.type')) ?></th><th><?= e(t('mod.col.submitted')) ?></th><th><span class="sr"><?= e(t('mod.queue.review')) ?></span></th></tr></thead>
    <tbody>
    <?php foreach ($rest as $r): ?>
      <tr>
        <td class="c-pj" data-l="<?= e(t('mod.col.project')) ?>"><div class="pj"><?= project_logo(['name' => $r['name'], 'logo_path' => $r['logo_path'], 'accent_color' => $r['accent_color']], 30) ?><span><?= e($r['name']) ?><small><?= e($r['studio']) ?></small></span></div></td>
        <td data-l="<?= e(t('mod.col.type')) ?>"><span class="st-badge <?= $r['is_edit'] ? 'live' : 'pending' ?>"><?= e(t($r['is_edit'] ? 'mod.type.edit' : 'mod.type.new')) ?></span></td>
        <td data-l="<?= e(t('mod.col.submitted')) ?>"><span class="nw"><?= e(I18n::date($r['submitted_at'], 'datetime')) ?></span><small><?= e($wait($r['submitted_at'])) ?></small></td>
        <td class="c-act"><a class="btn s sm" href="<?= href('/moderation/fiches/' . (int) $r['rev_id']) ?>"><?= e(t('mod.queue.review_short')) ?></a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php endif; ?>
<?php endif; ?>
