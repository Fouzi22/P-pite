<?php
use Pepite\Auth;

$u = Auth::user();
$active = $meta['active'] ?? '';
$favHref = $u && $u['role'] === 'client' ? href('/compte') : href($u ? Auth::homePath() : '/connexion');
$accHref = $u ? href(Auth::homePath()) : href('/connexion');
$items = [
    ['home', 'home', href('/'), t('nav.home')],
    ['catalogue', 'compass', href('/catalogue'), t('nav.explore')],
    ['favorites', 'heart', $favHref, t('nav.favorites')],
    ['account', 'user', $accHref, t('nav.account')],
];
?>
<nav class="bn" aria-label="<?= e(t('nav.quick')) ?>">
  <?php foreach ($items as [$key, $ic, $url, $label]): ?>
  <a href="<?= $url ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>><?= icon($ic) ?><span><?= e($label) ?></span></a>
  <?php endforeach; ?>
</nav>
