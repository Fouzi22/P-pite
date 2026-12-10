<?= Pepite\View::partial('partials/head', ['meta' => $meta]) ?>
<body>
<a class="sr" href="#contenu"><?= e(t('common.skip')) ?></a>
<div class="app">
<?= Pepite\View::partial('partials/header', ['meta' => $meta]) ?>
<main id="contenu">
  <?php if (!empty($flashes)): ?><div class="w"><?= Pepite\View::partial('partials/flashes', ['flashes' => $flashes]) ?></div><?php endif; ?>
  <?= $content ?>
</main>
<?= Pepite\View::partial('partials/footer') ?>
<?= Pepite\View::partial('partials/bottom-nav', ['meta' => $meta]) ?>
</div>
</body>
</html>
