<?php use Pepite\Boost; ?>
<p style="margin:0 0 8px"><a href="<?= href('/dev/boost', ['projet' => (int) $project['id']]) ?>" style="color:var(--mute);text-decoration:none"><span class="fl">←</span> <?= e(t('menu.boost')) ?></a></p>
<div class="sm-head"><div><h1><?= e(t('boost.recap.title')) ?></h1><p><?= e(t('boost.recap.sub')) ?></p></div></div>
<div class="recap">
  <section class="panel">
    <div class="cid" style="margin-bottom:14px"><?= project_logo($project, 52) ?><div><h2 style="margin:0;font-size:22px"><?= e($project['name']) ?></h2><small><?= e(Boost::offerName($offer)) ?></small></div></div>
    <div class="recap-grid">
      <div class="rc-ill"><?= Pepite\View::partial('boost/placement-ill', ['placement' => $offer['placement']]) ?></div>
      <dl class="kv" style="background:none;padding:0">
        <dt><?= e(t('boost.recap.where')) ?></dt><dd><?= e(t('boost.place.' . $offer['placement'])) ?></dd>
        <dt><?= e(t('boost.recap.how_long')) ?></dt><dd><?= e(tp('boost.n.days', (int) $offer['duration_days'])) ?> · <?= e(t('boost.recap.from_confirm')) ?></dd>
        <dt><?= e(t('boost.recap.price')) ?></dt><dd><?= da((int) $offer['price_da']) ?></dd>
        <dt><?= e(t('boost.recap.payment')) ?></dt><dd><?= e(t('boost.recap.payment_how', ['n' => $pay['expiry_days'] ?? 7])) ?></dd>
      </dl>
    </div>
    <p class="pn" style="margin-top:12px"><?= e(t('boost.place_desc.' . $offer['placement'])) ?></p>
  </section>
  <aside class="panel">
    <?php if ($blocker): ?>
      <div class="flash error"><?= icon('alert') ?><span><?= e(t($blocker)) ?></span></div>
    <?php elseif (!$pay): ?>
      <div class="flash warn"><?= icon('alert') ?><span><?= e(t('boost.err.no_payment')) ?></span></div>
    <?php else: ?>
    <form class="form" method="post" action="<?= href('/dev/boost/' . (int) $project['id'] . '/' . (int) $offer['id']) ?>">
      <?= csrf_field() ?>
      <p class="recap-total"><span><?= e(t('boost.recap.total')) ?></span><b><?= da((int) $offer['price_da']) ?></b></p>
      <ol class="recap-steps">
        <li><?= e(t('boost.recap.s1')) ?></li>
        <li><?= e(t('boost.recap.s2')) ?></li>
        <li><?= e(t('boost.recap.s3')) ?></li>
      </ol>
      <div class="field"><label class="chk"><input type="checkbox" name="understood" value="1"<?= field_attrs($errors, 'understood') ?>> <span><?= e(t('boost.recap.understood')) ?></span></label><?= field_error($errors, 'understood') ?></div>
      <button class="btn p" type="submit"><?= e(t('boost.recap.submit')) ?></button>
    </form>
    <?php endif; ?>
  </aside>
</div>
