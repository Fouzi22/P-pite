<?php
use Pepite\Boost;
use Pepite\I18n;

$tabs = ['awaiting_payment', 'paid', 'refused', 'expired', 'cancelled'];
?>
<div class="sm-head"><div><h1><?= e(t('admin.orders.title')) ?></h1><p><?= e(t('admin.orders.sub')) ?></p></div></div>
<form class="filters" method="get" action="<?= href('/admin/boost/commandes') ?>" role="search">
  <div class="field grow"><label for="oq"><?= e(t('admin.find.label')) ?></label><input class="inp ltr-in" id="oq" name="q" type="search" dir="ltr" value="<?= e($q) ?>" placeholder="PEP-XXXX-XXXX"></div>
  <button class="btn k" type="submit" style="min-height:44px"><?= icon('search') ?><span><?= e(t('common.search')) ?></span></button>
</form>
<nav class="stabs" aria-label="<?= e(t('boost.col.status')) ?>">
  <?php foreach ($tabs as $s): ?>
  <a href="<?= href('/admin/boost/commandes', ['statut' => $s]) ?>"<?= $status === $s ? ' aria-current="page"' : '' ?>><?= e(t('boost.status.' . $s)) ?> <b><?= e(I18n::number((int) ($counts[$s] ?? 0))) ?></b></a>
  <?php endforeach; ?>
</nav>
<?php if ($status === 'awaiting_payment'): ?><p class="pn" style="margin:0 0 12px"><?= icon('alert') ?> <?= e(t('admin.orders.pending_note')) ?></p><?php endif; ?>
<section class="panel">
<?php if (!$rows): ?>
  <div class="empty"><?= icon('card') ?><span><?= e(t($q !== '' ? 'admin.orders.not_found' : 'admin.orders.none')) ?></span></div>
<?php else: ?>
  <div class="scroll"><table class="stack">
    <thead><tr><th><?= e(t('boost.col.ref')) ?></th><th><?= e(t('mod.col.project')) ?></th><th><?= e(t('boost.col.offer')) ?></th><th class="num"><?= e(t('boost.col.amount')) ?></th><th><?= e(t('boost.col.status')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $o): ?>
      <tr>
        <td class="c-ref" data-l="<?= e(t('boost.col.ref')) ?>"><a class="u" href="<?= href('/admin/boost/commandes/' . $o['reference']) ?>"><?= ltr($o['reference'], 'ref') ?></a><small><?= e(I18n::date($o['created_at'], 'datetime')) ?></small></td>
        <td data-l="<?= e(t('mod.col.project')) ?>"><?= e($o['project_name']) ?><small><?= e($o['developer']) ?></small></td>
        <td data-l="<?= e(t('boost.col.offer')) ?>"><span class="nw"><?= e(Boost::offerName($o)) ?></span><small><?= e(tp('boost.n.days', (int) $o['duration_days'])) ?></small></td>
        <td class="num" data-l="<?= e(t('boost.col.amount')) ?>"><b><?= da((int) $o['price_da']) ?></b></td>
        <td data-l="<?= e(t('boost.col.status')) ?>"><?= order_status($o['status']) ?>
          <?php if ($o['status'] === 'awaiting_payment'): ?><small><?= e(t($o['receipt_noted_at'] ? 'admin.orders.receipt_yes' : 'admin.orders.receipt_no')) ?></small><?php endif; ?>
          <?php if ($o['transfer_ref']): ?><small><?= ltr($o['transfer_ref'], 'ref') ?></small><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</section>
