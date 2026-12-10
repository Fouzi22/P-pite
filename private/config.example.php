<?php
/*
 * Pépite : exemple de configuration.
 *
 * 1. Copiez ce fichier sous le nom « config.php » dans le même dossier (private/).
 * 2. Remplacez les valeurs ci-dessous.
 * 3. Ne publiez jamais config.php : il contient vos accès à la base de données.
 *
 * Les patchs de mise à jour ne remplacent jamais config.php.
 */
return [
    // Adresse publique du site, sans barre finale.
    'base_url' => 'https://pepite.exemple.dz',

    // Base de données créée dans cPanel > Bases de données MySQL.
    'db' => [
        'host'     => 'localhost',
        'port'     => 3306,
        'name'     => 'cpaneluser_pepite',
        'user'     => 'cpaneluser_pepite',
        'password' => 'MOT_DE_PASSE_A_REMPLACER',
    ],

    // Clé à usage unique pour créer le premier compte administrateur
    // sur /fr/installation. Mettez une longue phrase aléatoire.
    // La page d'installation se ferme dès qu'un administrateur existe.
    'install_key' => 'REMPLACEZ-MOI-par-une-phrase-longue-et-secrete',

    // E-mails envoyés par le site (mot de passe oublié, notifications).
    // driver : 'mail' utilise la fonction mail() de l'hébergeur ;
    //          'log' écrit les e-mails dans private/storage/mail/ (tests).
    'mail' => [
        'driver'    => 'mail',
        'from'      => 'no-reply@pepite.exemple.dz',
        'from_name' => 'Pépite',
    ],

    'timezone' => 'Africa/Algiers',
    'default_lang' => 'fr',

    // Mettre true uniquement pendant les tests : affiche les erreurs PHP.
    'debug' => false,
];
