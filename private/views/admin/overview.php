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
  <a class="kpi" href="<?= href('/admin/utilisateurs', ['status' => 'active']) ?>"><span><?= e(t('admin.kpi.active')) ?></span><b><?= e(I18n::number($active)) ?></b><small><?= e(t('admin.kpi.active_s')) ?></small></a>
  <a class="kpi" href="<?= href('/admin/utilisateurs') ?>"><span><?= e(t('admin.kpi.new')) ?></span><b><?= e(I18n::number($stats['newWeek'])) ?></b><small><?= e(t('admin.kpi.new_s')) ?></small></a>
  <a class="kpi<?= $stats['suspended'] ? ' hot' : '' ?>" href="<?= href('/admin/utilisateurs', ['status' => 'suspended']) ?>"><span><?= e(t('admin.kpi.suspended')) ?></span><b><?= e(I18n::number($stats['suspended'])) ?></b><small><?= e(t('admin.kpi.suspended_s')) ?></small></a>
  <a class="kpi" href="<?= href('/admin/utilisateurs', ['role' => 'moderator']) ?>"><span><?= e(t('admin.kpi.team')) ?></span><b><?= e(I18n::number($stats['byRole']['admin'] + $stats['byRole']['moderator'])) ?></b><small><?= e(t('admin.kpi.team_s', ['a' => $stats['byRole']['admin'], 'm' => $stats['byRole']['moderator']])) ?></small></a>
</div>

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
