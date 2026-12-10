<?php
use Pepite\Boost;
use Pepite\I18n;

$awaiting = in_array($o['status'], ['awaiting_payment', 'expired'], true);
$live = $o['status'] === 'paid' && $o['starts_at'] && !$o['cancelled_at'] && strtotime($o['ends_at']) > time();
?>
<p style="margin:0 0 8px"><a href="<?= href('/admin/boost/commandes') ?>" style="color:var(--mute);text-decoration:none"><span class="fl">←</span> <?= e(t('admin.orders.title')) ?></a></p>
<div class="sm-head">
  <div><h1><?= e(t('boost.order.heading')) ?> <?= ltr($o['reference'], 'ref ref-h') ?></h1>
    <p><?= order_status($o['status']) ?> <?= e(I18n::date($o['created_at'], 'datetime')) ?></p></div>
</div>
<div class="rv-layout">
  <div class="rv-main">
    <section class="panel">
      <div class="ph"><h2><?= e(t('admin.order.what')) ?></h2></div>
      <div class="cid" style="margin-bottom:12px"><?= project_logo($o, 44) ?><div><b><?= e($o['project_name']) ?></b><small><?= e($o['developer']) ?> · <?= ltr($o['dev_email']) ?></small></div></div>
      <dl class="kv">
        <dt><?= e(t('boost.col.offer')) ?></dt><dd><?= e(Boost::offerName($o)) ?></dd>
        <dt><?= e(t('boost.recap.where')) ?></dt><dd><?= e(t('boost.place.' . $o['placement'])) ?></dd>
        <dt><?= e(t('boost.recap.how_long')) ?></dt><dd><?= e(tp('boost.n.days', (int) $o['duration_days'])) ?></dd>
        <dt><?= e(t('boost.pay.amount')) ?></dt><dd><b><?= da((int) $o['price_da']) ?></b></dd>
        <dt><?= e(t('boost.pay.deadline')) ?></dt><dd><?= e(I18n::date($o['expires_at'], 'datetime')) ?></dd>
      </dl>
    </section>
    <section class="panel">
      <div class="ph"><h2><?= e(t('admin.order.snapshot')) ?></h2></div>
      <p class="pn"><?= e(t('admin.order.snapshot_note')) ?></p>
      <dl class="kv">
        <dt><?= e(t('settings.holder')) ?></dt><dd><?= copy_value($o['pay_holder'], t('settings.holder')) ?></dd>
        <dt><?= e(t('settings.ccp_rib')) ?></dt><dd><?= copy_value($o['pay_rib'], t('settings.ccp_rib')) ?></dd>
        <dt><?= e(t('boost.pay.to')) ?></dt><dd><?= copy_value($o['pay_receipt_email'], t('boost.pay.to')) ?></dd>
      </dl>
    </section>
    <?php if ($o['status'] === 'paid'): ?>
    <section class="panel camp-box<?= $live ? ' live' : '' ?>">
      <div class="ph"><h2><?= e(t($live ? 'boost.camp.live_title' : 'boost.camp.done_title')) ?></h2>
        <?php if ($live): ?><a href="<?= href('/admin/boost/campagnes') ?>"><?= e(t('menu.campaigns')) ?></a><?php endif; ?></div>
      <p><?= e(t('boost.camp.period', ['start' => I18n::date($o['starts_at'], 'datetime'), 'end' => I18n::date($o['cancelled_at'] ?: $o['ends_at'], 'datetime')])) ?></p>
      <dl class="kv">
        <dt><?= e(t('admin.order.transfer')) ?></dt><dd><?= ltr((string) $o['transfer_ref'], 'ref') ?></dd>
        <dt><?= e(t('admin.order.decided')) ?></dt><dd><?= e(($o['decided_by_name'] ?? '') . ' · ' . I18n::date($o['decided_at'], 'datetime')) ?></dd>
      </dl>
      <?php if ($results): ?>
      <p class="pn" style="margin-top:12px"><?= e(t('boost.res.sub', ['n' => $results['days']])) ?> — <?= e(t('dev.stats.views')) ?> : <?= e(I18n::number((int) $results['before']['views'])) ?> → <b><?= e(I18n::number((int) $results['during']['views'])) ?></b></p>
      <?php endif; ?>
    </section>
    <?php elseif ($o['status'] === 'refused'): ?>
    <section class="panel"><div class="ph"><h2><?= e(t('boost.status.refused')) ?></h2></div>
      <blockquote class="refusal" dir="auto"><?= e((string) $o['refusal_reason']) ?></blockquote>
      <p class="pn"><?= e(($o['decided_by_name'] ?? '') . ' · ' . I18n::date($o['decided_at'], 'datetime')) ?></p></section>
    <?php endif; ?>
    <?php if ($history): ?>
    <section class="panel">
      <div class="ph"><h2><?= e(t('admin.order.history')) ?></h2></div>
      <ul class="feed"><?php foreach ($history as $h): $dd = json_decode((string) $h['details'], true) ?: []; $k = 'audit.' . $h['action']; $txt = t($k, ['actor' => $h['actor'] ?? t('audit.system'), 'target' => $o['reference'], 'reason' => $dd['reason'] ?? '']); ?>
        <li><time><?= e(I18n::date($h['created_at'], 'datetime')) ?></time><span><?= e($txt === $k ? $h['action'] : $txt) ?><?= !empty($dd['transfer']) ? ' · ' . ltr($dd['transfer'], 'ref') : '' ?></span></li>
      <?php endforeach; ?></ul>
    </section>
    <?php endif; ?>
  </div>

  <aside class="rv-side">
    <?php if ($awaiting): ?>
    <section class="panel">
      <div class="ph"><h2><span class="n-step">1</span><?= e(t('admin.order.receipt')) ?></h2></div>
      <?php if ($o['receipt_noted_at']): ?>
        <p class="pay-status ok"><?= icon('check') ?><span><?= e(t('admin.order.receipt_noted', ['date' => I18n::date($o['receipt_noted_at'], 'datetime')])) ?></span></p>
      <?php else: ?>
        <p class="pn"><?= e(t('admin.order.receipt_help', ['email' => $o['pay_receipt_email']])) ?></p>
        <form method="post" action="<?= href('/admin/boost/commandes/' . $o['reference'] . '/recu') ?>"><?= csrf_field() ?><button class="btn s sm" type="submit"><?= icon('check') ?><span><?= e(t('admin.order.note_receipt')) ?></span></button></form>
      <?php endif; ?>
    </section>
    <form class="panel dec form" method="post" action="<?= href('/admin/boost/commandes/' . $o['reference'] . '/confirmer') ?>" novalidate>
      <?= csrf_field() ?>
      <div class="ph"><h2><span class="n-step">2</span><?= e(t('admin.order.confirm_title')) ?></h2></div>
      <p class="pn"><?= e(t('admin.order.confirm_help', ['amount' => I18n::number((int) $o['price_da']) . ' ' . t('boost.da')])) ?></p>
      <div class="field"><label for="tref"><?= e(t('admin.order.transfer')) ?></label>
        <input class="inp" id="tref" name="transfer_ref" dir="ltr" maxlength="40" autocomplete="off" value="<?= e($old['transfer_ref'] ?? '') ?>"<?= field_attrs($errors, 'transfer_ref') ?>>
        <p class="hint"><?= e(t('admin.order.transfer_hint')) ?></p><?= field_error($errors, 'transfer_ref') ?></div>
      <div class="field"><label class="chk"><input type="checkbox" name="checked" value="1"> <span><?= e(t('admin.order.checked', ['amount' => I18n::number((int) $o['price_da']) . ' ' . t('boost.da')])) ?></span></label><?= field_error($errors, 'checked') ?></div>
      <button class="btn p" type="submit"><?= e(t('admin.order.confirm')) ?></button>
    </form>
    <form class="panel form" method="post" action="<?= href('/admin/boost/commandes/' . $o['reference'] . '/refuser') ?>" data-confirm="<?= e(t('admin.order.refuse_confirm')) ?>">
      <?= csrf_field() ?>
      <div class="ph"><h2><?= e(t('admin.order.refuse_title')) ?></h2></div>
      <div class="field"><label for="rreason"><?= e(t('admin.order.refuse_reason')) ?></label><textarea class="inp" id="rreason" name="reason" rows="3" maxlength="500"<?= field_attrs($errors, 'reason') ?>><?= e($old['reason'] ?? '') ?></textarea><p class="hint"><?= e(t('admin.order.refuse_hint')) ?></p><?= field_error($errors, 'reason') ?></div>
      <button class="btn s sm" type="submit" style="color:var(--bad);border-color:#f0c4bf"><?= e(t('admin.order.refuse')) ?></button>
    </form>
    <?php else: ?>
    <section class="panel"><p class="pn" style="margin:0"><?= e(t('admin.order.closed')) ?></p></section>
    <?php endif; ?>
  </aside>
</div>
