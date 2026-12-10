<?php
use Pepite\Boost;
use Pepite\I18n;
?>
<div class="sm-head"><div><h1><?= e(t('menu.orders')) ?></h1><p><?= e(t('boost.orders.sub')) ?></p></div>
  <a class="btn p sm" href="<?= href('/dev/boost') ?>"><?= icon('rocket') ?><span><?= e(t('menu.boost')) ?></span></a></div>
<section class="panel">
<?php if (!$rows): ?>
  <div class="empty"><?= icon('card') ?><span><?= e(t('boost.orders.none')) ?></span></div>
<?php else: ?>
  <div class="scroll"><table class="stack">
    <thead><tr><th><?= e(t('boost.col.ref')) ?></th><th><?= e(t('mod.col.project')) ?></th><th><?= e(t('boost.col.offer')) ?></th><th class="num"><?= e(t('boost.col.amount')) ?></th><th><?= e(t('boost.col.status')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $o): ?>
      <tr>
        <td class="c-ref" data-l="<?= e(t('boost.col.ref')) ?>"><a class="u" href="<?= href('/dev/commandes/' . $o['reference']) ?>"><?= ltr($o['reference'], 'ref') ?></a><small><?= e(I18n::date($o['created_at'])) ?></small></td>
        <td data-l="<?= e(t('mod.col.project')) ?>"><?= e($o['project_name']) ?></td>
        <td data-l="<?= e(t('boost.col.offer')) ?>"><span class="nw"><?= e(Boost::offerName($o)) ?></span><small><?= e(tp('boost.n.days', (int) $o['duration_days'])) ?></small></td>
        <td class="num" data-l="<?= e(t('boost.col.amount')) ?>"><b><?= da((int) $o['price_da']) ?></b></td>
        <td data-l="<?= e(t('boost.col.status')) ?>"><?= order_status($o['status']) ?><?php if ($o['status'] === 'paid' && $o['ends_at']): ?><small><?= e(t(strtotime($o['ends_at']) > time() && !$o['cancelled_at'] ? 'boost.camp.until' : 'boost.camp.ended_on', ['date' => I18n::date($o['ends_at'])])) ?></small><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</section>
