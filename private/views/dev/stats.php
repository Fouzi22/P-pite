<?php
use Pepite\I18n;

$tot = ['views' => 0, 'favorites' => 0, 'clicks_web' => 0, 'clicks_android' => 0, 'clicks_ios' => 0];
foreach ($days as $d) {
    foreach ($tot as $k => $_) {
        $tot[$k] += $d[$k];
    }
}
$max = max(1, max(array_column($days, 'views')));
?>
<p style="margin:0 0 8px"><a href="<?= href('/dev/statistiques') ?>" style="color:var(--mute);text-decoration:none"><span class="fl">←</span> <?= e(t('menu.stats')) ?></a></p>
<div class="sm-head"><div><h1><?= e($name) ?></h1><p><?= e(t('dev.stats.sub')) ?></p></div>
  <?php if ($p['live_revision_id']): ?><a class="btn s sm" href="<?= href('/projet/' . $p['slug']) ?>"><?= e(t('dev.next.see_live')) ?></a><?php endif; ?></div>

<div class="kpis">
  <div class="kpi"><span><?= e(t('dev.stats.views')) ?></span><b><?= e(I18n::number($tot['views'])) ?></b><small><?= e(t('dev.stats.30d')) ?></small></div>
  <div class="kpi"><span><?= e(t('dev.stats.favorites')) ?></span><b><?= e(I18n::number($tot['favorites'])) ?></b><small><?= e(t('dev.stats.30d')) ?></small></div>
  <div class="kpi"><span><?= e(t('dev.stats.web')) ?></span><b><?= e(I18n::number($tot['clicks_web'])) ?></b><small><?= e(t('dev.stats.departures')) ?></small></div>
  <div class="kpi"><span><?= e(t('dev.stats.stores')) ?></span><b><?= e(I18n::number($tot['clicks_android'] + $tot['clicks_ios'])) ?></b><small>Google Play <?= e(I18n::number($tot['clicks_android'])) ?> · App Store <?= e(I18n::number($tot['clicks_ios'])) ?></small></div>
</div>

<section class="panel">
  <div class="ph"><h2><?= e(t('dev.stats.daily')) ?></h2></div>
  <?php if (!$tot['views'] && !$tot['clicks_web'] && !$tot['clicks_android'] && !$tot['clicks_ios']): ?>
    <div class="empty"><?= icon('chart') ?><span><?= e(t($p['live_revision_id'] ? 'dev.stats.empty' : 'dev.stats.not_live')) ?></span></div>
  <?php else: ?>
  <div class="spark" role="img" aria-label="<?= e(t('dev.stats.chart_label', ['n' => I18n::number($tot['views'])])) ?>">
    <?php foreach ($days as $day => $d): ?><i style="height:<?= max(2, round($d['views'] / $max * 100)) ?>%" title="<?= e(I18n::date($day, 'short') . ' : ' . $d['views']) ?>"></i><?php endforeach; ?>
  </div>
  <div class="scroll" style="margin-top:14px"><table class="stack">
    <thead><tr><th><?= e(t('admin.log.col_date')) ?></th><th class="num"><?= e(t('dev.stats.views')) ?></th><th class="num"><?= e(t('dev.stats.favorites')) ?></th><th class="num"><?= e(t('platform.web')) ?></th><th class="num">Google Play</th><th class="num">App Store</th></tr></thead>
    <tbody>
    <?php foreach (array_reverse($days, true) as $day => $d): if (!array_sum($d)) { continue; } ?>
      <tr><td data-l="<?= e(t('admin.log.col_date')) ?>"><span class="nw"><?= e(I18n::date($day, 'short')) ?></span></td>
        <td class="num" data-l="<?= e(t('dev.stats.views')) ?>"><?= e(I18n::number($d['views'])) ?></td>
        <td class="num" data-l="<?= e(t('dev.stats.favorites')) ?>"><?= e(I18n::number($d['favorites'])) ?></td>
        <td class="num" data-l="<?= e(t('platform.web')) ?>"><?= e(I18n::number($d['clicks_web'])) ?></td>
        <td class="num" data-l="Google Play"><?= e(I18n::number($d['clicks_android'])) ?></td>
        <td class="num" data-l="App Store"><?= e(I18n::number($d['clicks_ios'])) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
  <p class="pn" style="margin:12px 0 0"><?= e(t('admin.top.note')) ?></p>
</section>
