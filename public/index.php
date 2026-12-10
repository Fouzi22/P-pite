<?php
declare(strict_types=1);

// Serveur de développement PHP (php -S) : laisser passer les fichiers statiques.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
    if ($file !== __DIR__ . '/' && is_file($file)) {
        return false;
    }
}

if (PHP_VERSION_ID < 80200) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Pépite nécessite PHP 8.2 ou plus récent (version actuelle : ' . PHP_VERSION . ').');
}

define('PUBLIC_DIR', __DIR__);

// Le dossier private/ est à côté de public/ (voir le guide d'installation).
$privateDir = dirname(__DIR__) . '/private';
if (!is_file($privateDir . '/bootstrap.php')) {
    http_response_code(500);
    exit('Pépite : dossier private/ introuvable à côté de public/.');
}
require $privateDir . '/bootstrap.php';
