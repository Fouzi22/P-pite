<?php
use Pepite\Auth;
use Pepite\I18n;
?>
<p style="margin:0 0 8px"><a href="<?= href('/admin/utilisateurs') ?>" style="color:var(--mute);text-decoration:none"><span class="fl">←</span> <?= e(t('admin.users')) ?></a></p>
<div class="sm-head">
  <div>
    <h1><?= e($u['display_name']) ?></h1>
    <p><?= ltr($u['email']) ?> · <span class="badge <?= e($u['role']) ?>"><?= e(role_label($u['role'])) ?></span> <span class="badge <?= e($u['status']) ?>"><?= e(t('status.' . $u['status'])) ?></span></p>
  </div>
</div>

<?php if ($self): ?>
<div class="flash info" style="margin-bottom:18px"><?= icon('info') ?><span><?= e(t('admin.user.self_note')) ?></span></div>
<?php endif; ?>

<div class="ugrid">
  <section class="panel">
    <div class="ph"><h2><?= e(t('admin.user.info')) ?></h2></div>
    <dl class="kv" style="background:none;padding:0">
      <dt><?= e(t('admin.users.col_created')) ?></dt><dd><?= e(I18n::date($u['created_at'], 'datetime')) ?></dd>
      <dt><?= e(t('admin.users.col_login')) ?></dt><dd><?= e($u['last_login_at'] ? I18n::date($u['last_login_at'], 'datetime') : t('common.never')) ?></dd>
      <dt><?= e(t('field.preferred_lang')) ?></dt><dd><?= e(I18n::LANGS[$u['preferred_lang']]['name'] ?? $u['preferred_lang']) ?></dd>
      <?php if ($u['status'] === 'suspended' && $u['suspended_reason']): ?>
      <dt><?= e(t('admin.user.reason')) ?></dt><dd><?= e($u['suspended_reason']) ?></dd>
      <?php endif; ?>
    </dl>
  </section>

  <section class="panel">
    <div class="ph"><h2><?= e(t('admin.user.role_title')) ?></h2></div>
    <p class="pn"><?= e(t('admin.user.role_note')) ?></p>
    <form class="form" method="post" action="<?= href('/admin/utilisateurs/' . (int) $u['id'] . '/role') ?>" data-confirm="<?= e(t('admin.user.role_confirm')) ?>">
      <?= csrf_field() ?>
      <div class="field"><label for="role"><?= e(t('admin.users.role')) ?></label>
        <select class="inp" id="role" name="role"<?= $self ? ' disabled' : '' ?>>
          <?php foreach (Auth::ROLES as $r): ?><option value="<?= e($r) ?>"<?= $u['role'] === $r ? ' selected' : '' ?>><?= e(role_label($r)) ?></option><?php endforeach; ?>
        </select></div>
      <div class="acts"><button class="btn k" type="submit"<?= $self ? ' disabled' : '' ?>><?= e(t('admin.user.role_submit')) ?></button></div>
    </form>
  </section>

  <section class="panel danger">
    <?php if ($u['status'] === 'active'): ?>
    <div class="ph"><h2><?= e(t('admin.user.suspend_title')) ?></h2></div>
    <p class="pn"><?= e(t('admin.user.suspend_note')) ?></p>
    <form class="form" method="post" action="<?= href('/admin/utilisateurs/' . (int) $u['id'] . '/suspendre') ?>" data-confirm="<?= e(t('admin.user.suspend_confirm')) ?>">
      <?= csrf_field() ?>
      <div class="field"><label for="reason"><?= e(t('admin.user.reason')) ?></label>
        <input class="inp" id="reason" name="reason" maxlength="255" required value="<?= e($old['reason'] ?? '') ?>"<?= field_attrs($errors, 'reason') ?><?= $self ? ' disabled' : '' ?>>
        <?= field_error($errors, 'reason') ?></div>
      <div class="acts"><button class="btn s" type="submit" style="color:var(--bad);border-color:#f0c4bf"<?= $self ? ' disabled' : '' ?>><?= e(t('admin.user.suspend_submit')) ?></button></div>
    </form>
    <?php else: ?>
    <div class="ph"><h2><?= e(t('admin.user.restore_title')) ?></h2></div>
    <p class="pn"><?= e(t('admin.user.restore_note')) ?></p>
    <form method="post" action="<?= href('/admin/utilisateurs/' . (int) $u['id'] . '/restaurer') ?>">
      <?= csrf_field() ?>
      <button class="btn p" type="submit"><?= e(t('admin.user.restore_submit')) ?></button>
    </form>
    <?php endif; ?>
  </section>

  <section class="panel">
    <div class="ph"><h2><?= e(t('admin.user.history')) ?></h2></div>
    <?php if (!$history): ?>
      <div class="empty"><?= icon('history') ?><span><?= e(t('admin.user.history_empty')) ?></span></div>
    <?php else: ?>
    <ul class="feed">
      <?php foreach ($history as $r): $r['target_name'] = $u['display_name']; ?>
      <li><time datetime="<?= e($r['created_at']) ?>"><?= e(I18n::date($r['created_at'], 'datetime')) ?></time><span><?= Pepite\View::partial('admin/audit-line', ['r' => $r, 'hideLink' => true]) ?></span></li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </section>
</div>
