<?php
// Carte projet : ce que fait le produit, à quoi il ressemble, sur quelles plateformes il existe.
$spon = $spon ?? false;
?>
<article class="card" style="--c:<?= e($p['accent_color']) ?>">
  <div class="cv">
    <?php if ($spon): ?><span class="tag sp"><?= e(t('home.sponsored')) ?></span><?php endif; ?>
    <?= Pepite\View::partial('partials/visual', ['p' => $p]) ?>
  </div>
  <div class="cb">
    <div class="cid"><?= project_logo($p, 44) ?><div><h3><a href="<?= href('/projet/' . $p['slug']) ?>"><?= e($p['name']) ?></a></h3><small><?= e(t('project.by', ['s' => $p['studio']])) ?></small></div></div>
    <p class="pitch"<?= lang_attr($p['tagline_lang']) ?>><?= e($p['tagline']) ?></p>
    <div class="cf"><?= platform_chips($p) ?></div>
  </div>
  <?php if (isset($favIds) && Pepite\Auth::is('client', 'developer')): ?>
    <?= Pepite\View::partial('partials/fav-button', ['p' => $p, 'on' => in_array((int) $p['id'], $favIds, true), 'compact' => true]) ?>
  <?php endif; ?>
</article>
