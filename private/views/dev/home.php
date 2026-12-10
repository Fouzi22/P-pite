<?php
use Pepite\I18n;

$fix = array_values(array_filter($rows, static fn($r) => $r['state']['key'] === 'changes_requested'));
?>
<div class="sm-head">
  <div><h1><?= e(t('space.dev.hello', ['name' => Pepite\Auth::user()['display_name']])) ?></h1><p><?= e(t('dev.home.sub')) ?></p></div>
  <a class="btn p" href="<?= href('/dev/projets/nouveau') ?>"><?= icon('plus') ?><span><?= e(t('dev.new.cta')) ?></span></a>
</div>

<?php if ($fix): ?>
<section class="fix-box" aria-labelledby="fix-t">
  <h2 id="fix-t"><?= icon('alert') ?><span><?= e(tp('dev.home.fix_title', count($fix))) ?></span></h2>
  <?php foreach ($fix as $r): ?>
  <div class="fix-item">
    <div><b><?= e($r['name']) ?></b><?php if ($r['decision_note']): ?><blockquote dir="auto"><?= nl2br(e($r['decision_note'])) ?></blockquote><?php endif; ?></div>
    <a class="btn k sm" href="<?= href('/dev/projets/' . (int) $r['id'] . '/modifier') ?>"><?= e(t('dev.next.fix')) ?></a>
  </div>
  <?php endforeach; ?>
</section>
<?php endif; ?>

<?php if (!$rows): ?>
<div class="big-empty">
  <span class="ill"><?= icon('folder') ?></span>
  <h2><?= e(t('space.dev.empty_title')) ?></h2>
  <p><?= e(t('dev.home.empty_text')) ?></p>
  <a class="btn p" href="<?= href('/dev/projets/nouveau') ?>"><?= e(t('dev.new.cta')) ?></a>
</div>
<div class="steps">
  <div class="step"><b>1</b><h3><?= e(t('space.dev.s1')) ?></h3><p><?= e(t('space.dev.s1t')) ?></p></div>
  <div class="step"><b>2</b><h3><?= e(t('space.dev.s2')) ?></h3><p><?= e(t('space.dev.s2t')) ?></p></div>
  <div class="step"><b>3</b><h3><?= e(t('space.dev.s3')) ?></h3><p><?= e(t('space.dev.s3t')) ?></p></div>
</div>
<?php else: ?>
<section class="panel">
  <div class="ph"><h2><?= e(t('dev.home.projects')) ?></h2><?php if ($studio): ?><a href="<?= href('/studio/' . $studio['slug']) ?>"><?= e(t('dev.home.public_page')) ?></a><?php endif; ?></div>
  <ul class="dprojects">
    <?php foreach ($rows as $r): $k = $r['state']['key']; ?>
    <li>
      <?= project_logo(['name' => $r['name'], 'logo_path' => $r['logo_path'], 'accent_color' => $r['accent_color']], 48) ?>
      <div class="dp-main">
        <div class="dp-t"><b><?= e($r['name']) ?></b>
          <span class="st-badge <?= e($k) ?>"><?= e(t('dev.status.' . $k)) ?></span>
          <?php if (!empty($r['state']['editing_live'])): ?><span class="st-badge live"><?= e(t('dev.status.live_kept')) ?></span><?php endif; ?>
        </div>
        <p class="dp-next"><?= e(t('dev.next.text.' . $k)) ?><?php if ($k === 'pending' && $r['submitted_at']): ?> · <?= e(t('dev.submitted_on', ['date' => I18n::date($r['submitted_at'], 'short')])) ?><?php endif; ?></p>
        <?php if ($k === 'rejected' && $r['decision_note']): ?><blockquote dir="auto"><?= nl2br(e($r['decision_note'])) ?></blockquote><?php endif; ?>
        <?php if ($r['live_revision_id']): ?><p class="dp-stats"><?= e(t('dev.home.stats30', ['v' => I18n::number((int) $r['v30']), 'f' => I18n::number((int) $r['f30']), 'c' => I18n::number((int) $r['c30'])])) ?></p><?php endif; ?>
      </div>
      <div class="dp-acts">
        <?php if ($k === 'suspended'): ?>
          <a class="btn s sm" href="<?= href('/contact') ?>"><?= e(t('dev.next.contact')) ?></a>
        <?php elseif ($k === 'pending'): ?>
          <a class="btn s sm" href="<?= href('/dev/projets/' . (int) $r['id'] . '/modifier') ?>"><?= e(t('dev.next.view')) ?></a>
        <?php elseif ($k === 'approved'): ?>
          <a class="btn s sm" href="<?= href('/projet/' . $r['slug']) ?>"><?= e(t('dev.next.see_live')) ?></a>
          <a class="btn k sm" href="<?= href('/dev/projets/' . (int) $r['id'] . '/modifier') ?>"><?= e(t('dev.next.edit')) ?></a>
        <?php else: ?>
          <a class="btn <?= $k === 'changes_requested' ? 'p' : 'k' ?> sm" href="<?= href('/dev/projets/' . (int) $r['id'] . '/modifier') ?>"><?= e(t('dev.next.' . ($k === 'changes_requested' ? 'fix' : ($k === 'rejected' ? 'rework' : 'complete')))) ?></a>
        <?php endif; ?>
        <?php if ($r['live_revision_id']): ?><a class="ib" href="<?= href('/dev/projets/' . (int) $r['id'] . '/statistiques') ?>" aria-label="<?= e(t('menu.stats')) ?>"><?= icon('chart') ?></a><?php endif; ?>
      </div>
    </li>
    <?php endforeach; ?>
  </ul>
</section>
<?php if ($campaigns): ?>
<section class="panel" style="margin-top:18px">
  <div class="ph"><h2><?= e(t('dev.home.campaigns')) ?></h2><a href="<?= href('/dev/commandes') ?>"><?= e(t('menu.orders')) ?></a></div>
  <?php foreach ($campaigns as $c):
      $live = $c['status'] === 'paid' && !$c['cancelled_at'] && strtotime($c['ends_at']) > time(); ?>
  <a class="camp" href="<?= href('/dev/commandes/' . $c['reference']) ?>" style="text-decoration:none;color:inherit">
    <?= project_logo($c, 34) ?>
    <div><b><?= e($c['name']) ?></b><small><?= e(Pepite\Boost::offerName($c)) ?> · <?= e(t('boost.place.' . $c['placement'])) ?></small></div>
    <?php if ($c['status'] === 'awaiting_payment'): ?>
      <span class="left soon"><?= e(t('dev.home.to_pay', ['date' => I18n::date($c['expires_at'], 'short')])) ?></span>
    <?php else: ?>
      <span class="left<?= $live ? '' : ' done' ?>"><?= e(t($live ? 'boost.camp.until' : 'boost.camp.ended_on', ['date' => I18n::date($c['cancelled_at'] ?: $c['ends_at'], 'short')])) ?></span>
    <?php endif; ?>
  </a>
  <?php endforeach; ?>
</section>
<?php endif; ?>
<?php endif; ?>
