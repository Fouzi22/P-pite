<?php
/*
 * Pépite : configuration pour un test LOCAL avec XAMPP (http://localhost/pepite/).
 * Ne pas utiliser en production : utilisez config.example.php.
 */
return [
    'base_url' => 'http://localhost/pepite/public',

    // Base créée par pepite-xampp.sql ; XAMPP : utilisateur root sans mot de passe.
    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'name'     => 'pepite',
        'user'     => 'root',
        'password' => '',
    ],

    // Les comptes de test existent déjà : la page d'installation n'est pas nécessaire.
    'install_key' => 'cle-installation-locale-xampp-uniquement',

    // 'log' : aucun e-mail n'est envoyé ; chaque e-mail est enregistré dans
    // private/storage/mail/ (fichiers .eml, à ouvrir avec le Bloc-notes ou Outlook).
    'mail' => [
        'driver'    => 'log',
        'from'      => 'no-reply@pepite.local',
        'from_name' => 'Pépite (local)',
    ],

    'timezone' => 'Africa/Algiers',
    'default_lang' => 'fr',

    // Affiche le détail des erreurs PHP (utile en test local).
    'debug' => true,
];
