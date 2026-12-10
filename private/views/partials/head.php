<?php
use Pepite\I18n;
use Pepite\Settings;

$siteName = Settings::get('site_name') ?: 'Pépite';
$pageTitle = !empty($meta['title']) ? $meta['title'] . ' · ' . $siteName : $siteName . ' · ' . t('brand.tagline');
?><!doctype html>
<html lang="<?= e(I18n::lang()) ?>" dir="<?= e(I18n::dir()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($meta['description'] ?? t('brand.description')) ?>">
<meta name="theme-color" content="#ffffff">
<link rel="icon" href="<?= e(Pepite\App::basePath()) ?>/favicon.ico" sizes="any">
<link rel="icon" href="<?= asset('img/logo.svg') ?>" type="image/svg+xml">
<?php foreach (I18n::LANGS as $code => $l): ?>
<link rel="alternate" hreflang="<?= e($code) ?>" href="<?= e(rtrim((string) Pepite\App::config('base_url', ''), '/') . I18n::switchUrl($code)) ?>">
<?php endforeach; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Fraunces:opsz,wght@9..144,500..700&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@400..700&display=swap">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<script src="<?= asset('js/app.js') ?>" defer></script>
</head>
