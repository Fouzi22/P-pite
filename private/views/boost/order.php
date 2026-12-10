<?php
use Pepite\Boost;
use Pepite\I18n;

$awaiting = $o['status'] === 'awaiting_payment';
$subject = t('boost.mail.subject', ['ref' => $o['reference']]);
$body = t('boost.mail.body', ['ref' => $o['reference'], 'project' => $o['project_name'], 'amount' => I18n::number((int) $o['price_da']) . ' ' . t('boost.da')]);
$mailto = 'mailto:' . $o['pay_receipt_email'] . '?subject=' . rawurlencode($subject) . '&body=' . rawurlencode($body);
$live = $o['status'] === 'paid' && $o['starts_at'] && !$o['cancelled_at'] && strtotime($o['ends_at']) > time();
?>
<p style="margin:0 0 8px"><a href="<?= href('/dev/commandes') ?>" style="color:var(--mute);text-decoration:none"><span class="fl">←</span> <?= e(t('menu.orders')) ?></a></p>
<div class="sm-head">
  <div><h1><?= e(t('boost.order.heading')) ?> <?= ltr($o['reference'], 'ref ref-h') ?></h1>
    <p><?= order_status($o['status']) ?> <?= e($o['project_name']) ?> · <?= e(Boost::offerName($o)) ?> · <?= e(I18n::date($o['created_at'], 'datetime')) ?></p></div>
</div>

<?php if ($awaiting): ?>
<div class="pay-top">
  <div><span><?= e(t('boost.pay.amount')) ?></span><b><?= da((int) $o['price_da']) ?></b></div>
  <div><span><?= e(t('boost.pay.reference')) ?></span><?= copy_value($o['reference'], t('boost.pay.reference')) ?></div>
  <div><span><?= e(t('boost.pay.deadline')) ?></span><b class="nw"><?= e(I18n::date($o['expires_at'])) ?></b></div>
</div>

<div class="pay-layout">
  <ol class="pay-steps">
    <li class="panel">
      <h2><span class="n-step">1</span><?= e(t('boost.pay.s1_title')) ?></h2>
      <p class="pn"><?= e(t('boost.pay.s1_text')) ?></p>
      <dl class="kv pay-kv">
        <dt><?= e(t('settings.holder')) ?></dt><dd><?= copy_value($o['pay_holder'], t('settings.holder')) ?></dd>
        <dt><?= e(t('settings.ccp_rib')) ?></dt><dd><?= copy_value($o['pay_rib'], t('settings.ccp_rib')) ?></dd>
        <dt><?= e(t('boost.pay.exact')) ?></dt><dd><b><?= da((int) $o['price_da']) ?></b></dd>
      </dl>
    </li>
    <li class="panel">
      <h2><span class="n-step">2</span><?= e(t('boost.pay.s2_title')) ?></h2>
      <p class="pn"><?= e(t('boost.pay.s2_text')) ?></p>
      <a class="btn p" href="<?= e($mailto) ?>"><?= icon('send') ?><span><?= e(t('boost.pay.send_receipt')) ?></span></a>
      <div class="webmail">
        <p><?= e(t('boost.pay.webmail')) ?></p>
        <dl class="kv pay-kv">
          <dt><?= e(t('boost.pay.to')) ?></dt><dd><?= copy_value($o['pay_receipt_email'], t('boost.pay.to')) ?></dd>
          <dt><?= e(t('boost.pay.subject')) ?></dt><dd><?= copy_value($subject, t('boost.pay.subject'), true) ?></dd>
        </dl>
      </div>
    </li>
    <li class="panel">
      <h2><span class="n-step">3</span><?= e(t('boost.pay.s3_title')) ?></h2>
      <p class="pn"><?= e(t('boost.pay.s3_text')) ?></p>
      <p class="pay-status"><?= icon('clock') ?><span><?= e(t($o['receipt_noted_at'] ? 'boost.pay.receipt_seen' : 'boost.pay.receipt_not_seen')) ?></span></p>
    </li>
  </ol>
  <aside class="panel">
    <div class="ph"><h2><?= e(t('boost.order.summary')) ?></h2></div>
    <div class="rc-ill" style="margin-bottom:10px"><?= Pepite\View::partial('boost/placement-ill', ['placement' => $o['placement']]) ?></div>
    <dl class="kv" style="background:none;padding:0">
      <dt><?= e(t('mod.col.project')) ?></dt><dd><?= e($o['project_name']) ?></dd>
      <dt><?= e(t('boost.recap.where')) ?></dt><dd><?= e(t('boost.place.' . $o['placement'])) ?></dd>
      <dt><?= e(t('boost.recap.how_long')) ?></dt><dd><?= e(tp('boost.n.days', (int) $o['duration_days'])) ?></dd>
    </dl>
    <p class="pn" style="margin:10px 0 14px"><?= e(t('boost.order.snapshot')) ?></p>
    <form method="post" action="<?= href('/dev/commandes/' . $o['reference'] . '/annuler') ?>" data-confirm="<?= e(t('boost.order.cancel_confirm')) ?>"><?= csrf_field() ?><button class="btn t sm" type="submit" style="color:var(--bad)"><?= e(t('boost.order.cancel')) ?></button></form>
  </aside>
</div>

<?php elseif ($o['status'] === 'paid'): ?>
<section class="panel camp-box<?= $live ? ' live' : '' ?>">
  <div class="ph"><h2><?= e(t($live ? 'boost.camp.live_title' : 'boost.camp.done_title')) ?></h2></div>
  <p><?= e(t('boost.camp.period', ['start' => I18n::date($o['starts_at'], 'datetime'), 'end' => I18n::date($o['cancelled_at'] ?: $o['ends_at'], 'datetime')])) ?> · <?= e(t('boost.place.' . $o['placement'])) ?></p>
  <?php if ($o['cancelled_at']): ?><p class="pn"><?= e(t('boost.camp.stopped_early')) ?></p><?php endif; ?>
  <p class="pn"><?= e(t('boost.order.paid_on', ['date' => I18n::date($o['decided_at'], 'datetime')])) ?></p>
</section>
<?php if ($results): ?>
<section class="panel" style="margin-top:18px">
  <div class="ph"><h2><?= e(t('boost.res.title')) ?></h2></div>
  <p class="pn"><?= e(t('boost.res.sub', ['n' => $results['days']])) ?></p>
  <div class="scroll"><table>
    <thead><tr><th></th><th class="num"><?= e(t('boost.res.before')) ?></th><th class="num"><?= e(t('boost.res.during')) ?></th></tr></thead>
    <tbody>
    <?php foreach (['views' => 'dev.stats.views', 'favorites' => 'dev.stats.favorites', 'web' => 'dev.stats.web', 'android' => null, 'ios' => null] as $k => $lbl): ?>
      <tr><td><?= e($lbl ? t($lbl) : ($k === 'android' ? 'Google Play' : 'App Store')) ?></td><td class="num"><?= e(I18n::number((int) $results['before'][$k])) ?></td><td class="num"><b><?= e(I18n::number((int) $results['during'][$k])) ?></b></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="pn" style="margin:10px 0 0"><?= e(t('admin.top.note')) ?></p>
</section>
<?php endif; ?>

<?php else: ?>
<section class="panel">
  <p><?= order_status($o['status']) ?></p>
  <p><?= e(t('boost.order.text.' . $o['status'])) ?></p>
  <?php if ($o['status'] === 'refused' && $o['refusal_reason']): ?><blockquote class="refusal" dir="auto"><?= e($o['refusal_reason']) ?></blockquote><?php endif; ?>
  <a class="btn s sm" href="<?= href('/dev/boost') ?>"><?= e(t('boost.order.again')) ?></a>
</section>
<?php endif; ?>
