<?php
use Pepite\App;
use Pepite\Auth;

$compact = $compact ?? false;
$label = t($on ? 'project.fav.on' : 'project.fav.off');
?>
<?php if (Auth::is('client', 'developer')): ?>
<form class="fav<?= $compact ? ' fav-c' : '' ?>" method="post" action="<?= href('/favoris/' . (int) $p['id']) ?>" data-fav>
  <?= csrf_field() ?>
  <input type="hidden" name="back" value="<?= e(App::path() . App::queryString()) ?>">
  <button type="submit" class="<?= $compact ? 'ib' : 'btn t' ?><?= $on ? ' on' : '' ?>" aria-pressed="<?= $on ? 'true' : 'false' ?>" aria-label="<?= e($label . ' : ' . $p['name']) ?>"><?= icon('heart') ?><?php if (!$compact): ?><span><?= e($label) ?></span><?php endif; ?></button>
</form>
<?php elseif (!Auth::check()): ?>
<a class="<?= $compact ? 'ib' : 'btn t' ?>" href="<?= href('/connexion', ['favori' => $p['slug']]) ?>" aria-label="<?= e(t('project.fav.off') . ' : ' . $p['name']) ?>"><?= icon('heart') ?><?php if (!$compact): ?><span><?= e(t('project.fav.off')) ?></span><?php endif; ?></a>
<?php endif; ?>
