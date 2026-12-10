<?php use Pepite\Boost; ?>
<div class="sm-head"><div><h1><?= e(t('menu.boost')) ?></h1><p><?= e(t('boost.choose.sub')) ?></p></div>
  <a class="btn s sm" href="<?= href('/dev/commandes') ?>"><?= icon('card') ?><span><?= e(t('menu.orders')) ?></span></a></div>

<?php if (!$paymentReady): ?>
<div class="flash warn" style="margin-bottom:16px"><?= icon('alert') ?><span><?= e(t('boost.err.no_payment')) ?></span></div>
<?php endif; ?>

<?php if (!$projects): ?>
<div class="big-empty">
  <span class="ill"><?= icon('rocket') ?></span>
  <h2><?= e(t('boost.choose.none_title')) ?></h2>
  <p><?= e(t('boost.choose.none_text')) ?></p>
  <a class="btn p" href="<?= href('/dev') ?>"><?= e(t('space.dev.dashboard')) ?></a>
</div>
<?php else: ?>
<section class="panel" style="margin-bottom:18px">
  <div class="ph"><h2><span class="n-step">1</span><?= e(t('boost.choose.project')) ?></h2></div>
  <div class="pick-projects">
    <?php foreach ($projects as $p): $on = $project && (int) $project['id'] === (int) $p['id']; ?>
    <a class="pp<?= $on ? ' on' : '' ?>" href="<?= href('/dev/boost', ['projet' => (int) $p['id']]) ?>"<?= $on ? ' aria-current="true"' : '' ?>><?= project_logo($p, 36) ?><span><b><?= e($p['name']) ?></b><small><?= e($p['cat_name'] ?? '') ?></small></span><?php if ($on): ?><?= icon('check') ?><?php endif; ?></a>
    <?php endforeach; ?>
  </div>
</section>

<section aria-labelledby="offers-t">
  <h2 id="offers-t" class="step-h"><span class="n-step">2</span><?= e(t('boost.choose.offer')) ?></h2>
  <div class="offers">
    <?php foreach ($offers as $o): ?>
    <article class="offer<?= $o['blocker'] ? ' off' : '' ?>">
      <div class="of-place"><?= Pepite\View::partial('boost/placement-ill', ['placement' => $o['placement']]) ?></div>
      <h3><?= e(Boost::offerName($o)) ?></h3>
      <p class="of-price"><?= da((int) $o['price_da']) ?></p>
      <ul class="of-facts">
        <li><?= icon('clock') ?><span><?= e(tp('boost.n.days', (int) $o['duration_days'])) ?></span></li>
        <li><?= icon('megaphone') ?><span><?= e(t('boost.place.' . $o['placement'])) ?></span></li>
      </ul>
      <p class="of-desc"><?= e(t('boost.place_desc.' . $o['placement'])) ?></p>
      <p class="of-slots"><?= e(tp('boost.n.slots', (int) $o['free_slots'])) ?></p>
      <?php if ($o['blocker']): ?>
        <p class="of-block"><?= e(t($o['blocker'])) ?></p>
      <?php elseif ($paymentReady): ?>
        <a class="btn p" href="<?= href('/dev/boost/' . (int) $project['id'] . '/' . (int) $o['id']) ?>"><?= e(t('boost.choose.cta')) ?></a>
      <?php endif; ?>
    </article>
    <?php endforeach; ?>
  </div>
  <p class="pn" style="margin-top:14px"><?= e(t('boost.choose.rules')) ?></p>
</section>
<?php endif; ?>
