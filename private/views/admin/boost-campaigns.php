<?php
use Pepite\Boost;
use Pepite\I18n;
?>
<div class="sm-head"><div><h1><?= e(t('menu.campaigns')) ?></h1><p><?= e(t('admin.camp.sub')) ?></p></div></div>
<nav class="stabs" aria-label="<?= e(t('menu.campaigns')) ?>">
  <a href="<?= href('/admin/boost/campagnes') ?>"<?= $tab === 'active' ? ' aria-current="page"' : '' ?>><?= e(t('admin.camp.active')) ?></a>
  <a href="<?= href('/admin/boost/campagnes', ['statut' => 'ended']) ?>"<?= $tab === 'ended' ? ' aria-current="page"' : '' ?>><?= e(t('admin.camp.ended')) ?></a>
</nav>
<?php if (!$rows): ?>
<section class="panel"><div class="empty"><?= icon('megaphone') ?><span><?= e(t($tab === 'active' ? 'admin.camp.none_active' : 'admin.camp.none_ended')) ?></span></div></section>
<?php else: ?>
<div class="camp-list">
<?php foreach ($rows as $c): $active = $tab === 'active'; $notStarted = strtotime($c['starts_at']) > time(); ?>
  <article class="panel camp-card">
    <div class="cid"><?= project_logo($c, 44) ?><div><a class="u" href="<?= href('/projet/' . $c['slug']) ?>"><b><?= e($c['project_name']) ?></b></a><small><?= e(Boost::offerName($c)) ?> · <?= e(t('boost.place.' . $c['placement'])) ?></small></div></div>
    <dl class="kv">
      <dt><?= e(t('admin.camp.period')) ?></dt><dd><?= e(I18n::date($c['starts_at'], 'short')) ?> → <?= e(I18n::date($c['cancelled_at'] ?: $c['ends_at'], 'short')) ?><?= $notStarted ? ' · ' . e(t('admin.camp.queued')) : '' ?></dd>
      <dt><?= e(t('boost.col.ref')) ?></dt><dd><a class="u" href="<?= href('/admin/boost/commandes/' . $c['reference']) ?>"><?= ltr($c['reference'], 'ref') ?></a> · <?= da((int) $c['price_da']) ?></dd>
      <dt><?= e(t('dev.stats.views')) ?></dt><dd><?= e(I18n::number((int) $c['views'])) ?> · <?= e(tp('admin.camp.clicks', (int) $c['clicks'])) ?></dd>
      <?php if ($c['cancelled_at']): ?><dt><?= e(t('admin.camp.stopped')) ?></dt><dd dir="auto"><?= e((string) $c['cancel_reason']) ?></dd><?php endif; ?>
    </dl>
    <?php if ($active): ?>
    <details class="camp-stop"><summary><?= e(t('admin.camp.stop')) ?></summary>
      <form class="form" method="post" action="<?= href('/admin/boost/campagnes/' . (int) $c['id'] . '/arreter') ?>" data-confirm="<?= e(t('admin.camp.stop_confirm')) ?>"><?= csrf_field() ?>
        <div class="field"><label for="cr<?= (int) $c['id'] ?>"><?= e(t('admin.user.reason')) ?></label><input class="inp" id="cr<?= (int) $c['id'] ?>" name="reason" maxlength="255" required></div>
        <button class="btn s sm" type="submit" style="color:var(--bad);border-color:#f0c4bf"><?= e(t('admin.camp.stop')) ?></button></form>
    </details>
    <?php endif; ?>
  </article>
<?php endforeach; ?>
</div>
<?php endif; ?>
