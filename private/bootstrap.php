<?php
declare(strict_types=1);

const PEPITE_VERSION = '1.5.0-lot5';
define('PRIVATE_DIR', __DIR__);

$configFile = PRIVATE_DIR . '/config.php';
if (!is_file($configFile)) {
    http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta charset="utf-8"><title>Pépite : configuration manquante</title>'
        . '<body style="font:16px/1.6 system-ui;max-width:640px;margin:10vh auto;padding:0 16px">'
        . '<h1>Configuration manquante</h1><p>Copiez <code>private/config.example.php</code> en '
        . '<code>private/config.php</code>, puis renseignez les accès à la base de données. '
        . 'Le guide d\'installation détaille chaque étape.</p></body>';
    exit;
}
$config = require $configFile;

// Après un patch : vide le cache PHP (OPcache) une fois, pour que tous les fichiers mis à jour
// soient pris en compte immédiatement, même si l'hébergeur revalide rarement les fichiers.
$versionFile = PRIVATE_DIR . '/storage/cache/version.txt';
if (!defined('PEPITE_CLI') && @file_get_contents($versionFile) !== PEPITE_VERSION) {
    if (function_exists('opcache_reset')) {
        @opcache_reset();
    }
    @file_put_contents($versionFile, PEPITE_VERSION);
}

date_default_timezone_set($config['timezone'] ?? 'Africa/Algiers');
mb_internal_encoding('UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', !empty($config['debug']) ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', PRIVATE_DIR . '/storage/logs/php-errors.log');

spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'Pepite\\', 7) !== 0) {
        return;
    }
    $file = PRIVATE_DIR . '/src/' . str_replace('\\', '/', substr($class, 7)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require PRIVATE_DIR . '/src/helpers.php';

if (defined('PEPITE_CLI')) {
    Pepite\App::configure($config);
    return;
}
Pepite\App::run($config);
