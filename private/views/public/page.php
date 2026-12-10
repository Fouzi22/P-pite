<?php
use Pepite\Settings;

$contact = Settings::get('contact_email');
?>
<div class="w page-w">
  <article class="prose">
    <h1><?= e(t('page.' . $page . '.title')) ?></h1>
    <?php foreach (explode("\n\n", t('page.' . $page . '.body')) as $para): ?>
      <?php if (str_starts_with($para, '## ')): ?>
      <h2><?= e(substr($para, 3)) ?></h2>
      <?php else: ?>
      <p><?= e($para) ?></p>
      <?php endif; ?>
    <?php endforeach; ?>
    <?php if ($page === 'contact'): ?>
      <p><?php if ($contact !== ''): ?><a href="mailto:<?= e($contact) ?>"><?= ltr($contact) ?></a><?php else: ?><em><?= e(t('page.contact.unset')) ?></em><?php endif; ?></p>
    <?php endif; ?>
  </article>
</div>
