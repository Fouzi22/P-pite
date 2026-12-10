<?php
use Pepite\Auth;
use Pepite\I18n;

$qs = static fn(int $p) => array_filter($filters + ['page' => $p > 1 ? $p : null]);
?>
<div class="sm-head"><div><h1><?= e(t('admin.users')) ?></h1><p><?= e(tp('n.accounts', $total)) ?></p></div></div>
<form class="filters" method="get" action="<?= href('/admin/utilisateurs') ?>">
  <div class="field grow"><label for="uq"><?= e(t('admin.users.search')) ?></label><input class="inp" id="uq" name="q" type="search" value="<?= e($filters['q']) ?>" placeholder="<?= e(t('admin.users.search_ph')) ?>"></div>
  <div class="field"><label for="ur"><?= e(t('admin.users.role')) ?></label>
    <select class="inp" id="ur" name="role"><option value=""><?= e(t('common.all')) ?></option>
      <?php foreach (Auth::ROLES as $r): ?><option value="<?= e($r) ?>"<?= $filters['role'] === $r ? ' selected' : '' ?>><?= e(role_label($r)) ?></option><?php endforeach; ?>
    </select></div>
  <div class="field"><label for="us"><?= e(t('admin.users.status')) ?></label>
    <select class="inp" id="us" name="status"><option value=""><?= e(t('common.all')) ?></option>
      <?php foreach (['active', 'suspended'] as $s): ?><option value="<?= e($s) ?>"<?= $filters['status'] === $s ? ' selected' : '' ?>><?= e(t('status.' . $s)) ?></option><?php endforeach; ?>
    </select></div>
  <button class="btn k" type="submit" style="min-height:44px"><?= e(t('common.filter')) ?></button>
</form>
<section class="panel">
<?php if (!$rows): ?>
  <div class="empty"><?= icon('search') ?><span><?= e(t('admin.users.none')) ?></span></div>
<?php else: ?>
  <div class="scroll"><table class="stack">
    <thead><tr><th><?= e(t('admin.users.col_user')) ?></th><th><?= e(t('admin.users.role')) ?></th><th><?= e(t('admin.users.status')) ?></th><th><?= e(t('admin.users.col_created')) ?></th><th><?= e(t('admin.users.col_login')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td class="c-pj" data-l="<?= e(t('admin.users.col_user')) ?>"><a class="u" href="<?= href('/admin/utilisateurs/' . (int) $r['id']) ?>"><?= e($r['display_name']) ?></a><small><?= ltr($r['email']) ?></small></td>
        <td data-l="<?= e(t('admin.users.role')) ?>"><span class="badge <?= e($r['role']) ?>"><?= e(role_label($r['role'])) ?></span></td>
        <td data-l="<?= e(t('admin.users.status')) ?>"><span class="badge <?= e($r['status']) ?>"><?= e(t('status.' . $r['status'])) ?></span></td>
        <td data-l="<?= e(t('admin.users.col_created')) ?>"><span class="nw"><?= e(I18n::date($r['created_at'], 'short')) ?></span></td>
        <td data-l="<?= e(t('admin.users.col_login')) ?>"><span class="nw"><?= e($r['last_login_at'] ? I18n::date($r['last_login_at'], 'datetime') : t('common.never')) ?></span></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php if ($pages > 1): ?>
  <div class="pager">
    <?php if ($page > 1): ?><a class="btn s sm" href="<?= href('/admin/utilisateurs', $qs($page - 1)) ?>"><span class="fl">←</span> <?= e(t('common.prev')) ?></a><?php else: ?><span></span><?php endif; ?>
    <span><?= e(t('common.page_of', ['a' => $page, 'b' => $pages])) ?></span>
    <?php if ($page < $pages): ?><a class="btn s sm" href="<?= href('/admin/utilisateurs', $qs($page + 1)) ?>"><?= e(t('common.next')) ?> <span class="fl">→</span></a><?php else: ?><span></span><?php endif; ?>
  </div>
  <?php endif; ?>
<?php endif; ?>
</section>
