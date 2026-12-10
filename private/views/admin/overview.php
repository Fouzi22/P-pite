<?php
use Pepite\I18n;

$active = array_sum($stats['byRole']);
$max = max(1, max($stats['byRole']));
?>
<div class="sm-head"><div><h1><?= e(t('admin.overview')) ?></h1><p><?= e(I18n::date(date('Y-m-d'), 'long')) ?></p></div></div>

<section class="find off" aria-labelledby="find-t">
  <label id="find-t" for="fq"><?= e(t('admin.find.title')) ?></label>
  <div class="row"><div class="srch"><?= icon('search') ?><input id="fq" type="search" disabled placeholder="<?= e(t('admin.find.placeholder')) ?>"></div></div>
  <small><?= e(t('admin.find.soon')) ?></small>
</section>

<?php if (!$paymentReady): ?>
<div class="flash warn" style="margin-bottom:18px"><?= icon('alert') ?><span><?= e(t('admin.payment_missing')) ?> <a href="<?= href('/admin/parametres') ?>" style="color:inherit;font-weight:700"><?= e(t('admin.payment_configure')) ?></a></span></div>
<?php endif; ?>

<div class="kpis">
  <a class="kpi" href="<?= href('/catalogue') ?>"><span><?= e(t('admin.kpi.live')) ?></span><b><?= e(I18n::number($catalog['live'])) ?></b><small><?= e(t('admin.kpi.live_s')) ?></small></a>
  <a class="kpi<?= $catalog['pending'] ? ' hot' : '' ?>" href="<?= href('/moderation') ?>"><span><?= e(t('admin.kpi.pending')) ?></span><b><?= e(I18n::number($catalog['pending'])) ?></b><small><?= e($catalog['oldest'] ? t('admin.kpi.pending_since', ['date' => I18n::date($catalog['oldest'], 'short')]) : t('admin.kpi.pending_none')) ?></small></a>
  <a class="kpi<?= $catalog['reports'] ? ' hot' : '' ?>" href="<?= href('/moderation') ?>"><span><?= e(t('admin.kpi.reports')) ?></span><b><?= e(I18n::number($catalog['reports'])) ?></b><small><?= e(t('admin.kpi.reports_s')) ?></small></a>
  <a class="kpi" href="<?= href('/admin/utilisateurs', ['status' => 'active']) ?>"><span><?= e(t('admin.kpi.active')) ?></span><b><?= e(I18n::number($active)) ?></b><small><?= e(t('admin.kpi.new_week', ['n' => $stats['newWeek']])) ?></small></a>
</div>

<section class="panel" style="margin-bottom:18px">
  <div class="ph"><h2><?= e(t('admin.top.title')) ?></h2><a href="<?= href('/catalogue', ['tri' => 'popular']) ?>"><?= e(t('common.see_all')) ?></a></div>
  <?php if (!$top): ?>
    <div class="empty"><?= icon('chart') ?><span><?= e(t('admin.top.empty')) ?></span></div>
  <?php else: $maxV = max(1, (int) $top[0]['views']); ?>
  <div class="tops">
    <?php foreach ($top as $tp): $clicks = (int) $tp['web'] + (int) $tp['android'] + (int) $tp['ios']; ?>
    <div class="top">
      <div class="pj"><?= project_logo($tp['p'], 30) ?><a href="<?= href('/projet/' . $tp['p']['slug']) ?>" style="color:inherit;text-decoration:none"><?= e($tp['p']['name']) ?></a></div>
      <div class="bars"><div class="bar1" style="width:<?= round((int) $tp['views'] / $maxV * 100) ?>%"></div>
        <div class="bar2" style="width:<?= $clicks ? max(3, round($clicks / $maxV * 100)) : 0 ?>%"><?php foreach ([[$tp['web'], '#7d8aa5'], [$tp['android'], '#0b7f57'], [$tp['ios'], '#0d1321']] as [$x, $col]): if ((int) $x): ?><i style="width:<?= round((int) $x / $clicks * 100, 1) ?>%;background:<?= $col ?>"></i><?php endif; endforeach; ?></div></div>
      <div class="v"><b><?= e(I18n::number((int) $tp['views'])) ?></b> <?= e(t('admin.top.views')) ?><br><?= e(I18n::number($clicks)) ?> <?= e(t('admin.top.clicks')) ?> · <?= e(I18n::number((int) $tp['favorites'])) ?> <?= e(t('admin.top.favs')) ?></div>
    </div>
    <?php endforeach; ?>
  </div>
  <div class="legend"><span><i style="background:var(--blue)"></i><?= e(t('admin.top.views')) ?></span><span><i style="background:#7d8aa5"></i><?= e(t('platform.web')) ?></span><span><i style="background:#0b7f57"></i>Google Play</span><span><i style="background:#0d1321"></i>App Store</span></div>
  <p class="pn" style="margin:10px 0 0"><?= e(t('admin.top.note')) ?></p>
  <?php endif; ?>
</section>

<div class="acols">
  <section class="panel">
    <div class="ph"><h2><?= e(t('admin.recent')) ?></h2><a href="<?= href('/admin/journal') ?>"><?= e(t('admin.log')) ?></a></div>
    <?php if (!$recent): ?>
      <div class="empty"><?= icon('inbox') ?><span><?= e(t('admin.recent_empty')) ?></span></div>
    <?php else: ?>
    <ul class="feed">
      <?php foreach ($recent as $r): ?>
      <li><time datetime="<?= e($r['created_at']) ?>"><?= e(I18n::date($r['created_at'], 'datetime')) ?></time><span><?= Pepite\View::partial('admin/audit-line', ['r' => $r]) ?></span></li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </section>
  <section class="panel">
    <div class="ph"><h2><?= e(t('admin.by_role')) ?></h2></div>
    <div class="roles-bars">
      <?php foreach (Pepite\Auth::ROLES as $role): $n = $stats['byRole'][$role]; ?>
      <a class="rb" href="<?= href('/admin/utilisateurs', ['role' => $role]) ?>" style="color:inherit;text-decoration:none"><span><?= e(role_label($role)) ?></span><i style="width:<?= $n ? max(4, round($n / $max * 100)) : 0 ?>%"></i><b><?= e(I18n::number($n)) ?></b></a>
      <?php endforeach; ?>
    </div>
    <p class="pn" style="margin:14px 0 0"><?= e(t('admin.by_role_note')) ?></p>
  </section>
</div>
