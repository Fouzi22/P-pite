<?php
declare(strict_types=1);

use Pepite\Controllers\AccountController;
use Pepite\Controllers\AdminBoostController;
use Pepite\Controllers\AdminCatalogController;
use Pepite\Controllers\AdminTranslationController;
use Pepite\Controllers\AdminController;
use Pepite\Controllers\BoostController;
use Pepite\Controllers\AuthController;
use Pepite\Controllers\DevController;
use Pepite\Controllers\FavoriteController;
use Pepite\Controllers\InstallController;
use Pepite\Controllers\ModerationController;
use Pepite\Controllers\PublicController;

/*
 * [méthode, chemin (regex, sans la langue), [contrôleur, action], accès]
 * accès : null = tout le monde ; 'guest' = non connecté ; 'auth' = tout compte connecté ;
 *         ['role', ...] = rôles autorisés. Le contrôle est fait par le routeur à chaque requête.
 */
return [
    // Public
    ['GET',  '/',                       [PublicController::class, 'home'], null],
    ['GET',  '/catalogue',              [PublicController::class, 'catalogue'], null],
    ['GET',  '/categorie/([a-z0-9-]{1,60})', [PublicController::class, 'category'], null],
    ['GET',  '/projet/([a-z0-9-]{1,90})',    [PublicController::class, 'project'], null],
    ['POST', '/projet/([a-z0-9-]{1,90})/signaler', [PublicController::class, 'report'], null],
    ['GET',  '/studio/([a-z0-9-]{1,80})',    [PublicController::class, 'studio'], null],
    ['GET',  '/sortie/(\d+)/(web|android|ios)', [PublicController::class, 'out'], null],
    ['GET',  '/sponsorise',             [PublicController::class, 'sponsored'], null],
    ['GET',  '/contact',                [PublicController::class, 'contact'], null],
    ['GET',  '/mentions-legales',       [PublicController::class, 'legal'], null],
    ['GET',  '/confidentialite',        [PublicController::class, 'privacy'], null],

    // Comptes
    ['GET',  '/connexion',              [AuthController::class, 'loginForm'], 'guest'],
    ['POST', '/connexion',              [AuthController::class, 'login'], 'guest'],
    ['GET',  '/inscription',            [AuthController::class, 'registerForm'], 'guest'],
    ['POST', '/inscription',            [AuthController::class, 'register'], 'guest'],
    ['POST', '/deconnexion',            [AuthController::class, 'logout'], 'auth'],
    ['GET',  '/mot-de-passe-oublie',    [AuthController::class, 'forgotForm'], 'guest'],
    ['POST', '/mot-de-passe-oublie',    [AuthController::class, 'forgot'], 'guest'],
    ['GET',  '/reinitialiser/([a-f0-9]{64})', [AuthController::class, 'resetForm'], null],
    ['POST', '/reinitialiser/([a-f0-9]{64})', [AuthController::class, 'reset'], null],

    // Premier administrateur
    ['GET',  '/installation',           [InstallController::class, 'form'], null],
    ['POST', '/installation',           [InstallController::class, 'create'], null],

    // Profil (tous les rôles)
    ['GET',  '/compte/profil',          [AccountController::class, 'profile'], 'auth'],
    ['POST', '/compte/profil',          [AccountController::class, 'saveProfile'], 'auth'],
    ['POST', '/compte/mot-de-passe',    [AccountController::class, 'changePassword'], 'auth'],

    // Espaces
    ['GET',  '/compte',                 [FavoriteController::class, 'index'], ['client', 'developer']],
    ['POST', '/favoris/(\d+)',          [FavoriteController::class, 'toggle'], ['client', 'developer']],
    ['GET',  '/dev',                    [DevController::class, 'home'], ['developer']],
    ['GET',  '/dev/projets/nouveau',    [DevController::class, 'newForm'], ['developer']],
    ['POST', '/dev/projets/nouveau',    [DevController::class, 'create'], ['developer']],
    ['GET',  '/dev/projets/(\d+)/modifier', [DevController::class, 'editForm'], ['developer']],
    ['POST', '/dev/projets/(\d+)/modifier', [DevController::class, 'save'], ['developer']],
    ['GET',  '/dev/projets/(\d+)/apercu',   [DevController::class, 'preview'], ['developer']],
    ['POST', '/dev/projets/(\d+)/retirer',  [DevController::class, 'withdraw'], ['developer']],
    ['POST', '/dev/projets/(\d+)/supprimer', [DevController::class, 'delete'], ['developer']],
    ['GET',  '/dev/projets/(\d+)/statistiques', [DevController::class, 'stats'], ['developer']],
    ['GET',  '/dev/statistiques',       [DevController::class, 'statsAll'], ['developer']],
    ['GET',  '/dev/boost',              [BoostController::class, 'choose'], ['developer']],
    ['GET',  '/dev/boost/(\d+)/(\d+)',  [BoostController::class, 'recap'], ['developer']],
    ['POST', '/dev/boost/(\d+)/(\d+)',  [BoostController::class, 'order'], ['developer']],
    ['GET',  '/dev/commandes',          [BoostController::class, 'orders'], ['developer']],
    ['GET',  '/dev/commandes/(PEP-[A-Z0-9]{4}-[A-Z0-9]{4})', [BoostController::class, 'show'], ['developer']],
    ['POST', '/dev/commandes/(PEP-[A-Z0-9]{4}-[A-Z0-9]{4})/annuler', [BoostController::class, 'cancel'], ['developer']],
    ['GET',  '/dev/studio',             [DevController::class, 'studio'], ['developer']],
    ['POST', '/dev/studio',             [DevController::class, 'saveStudio'], ['developer']],
    ['GET',  '/moderation',             [ModerationController::class, 'home'], ['moderator', 'admin']],
    ['GET',  '/moderation/suivante',    [ModerationController::class, 'next'], ['moderator', 'admin']],
    ['GET',  '/moderation/fiches/(\d+)', [ModerationController::class, 'review'], ['moderator', 'admin']],
    ['GET',  '/moderation/fiches/(\d+)/apercu', [ModerationController::class, 'preview'], ['moderator', 'admin']],
    ['POST', '/moderation/fiches/(\d+)/decision', [ModerationController::class, 'decide'], ['moderator', 'admin']],
    ['GET',  '/moderation/signalements', [ModerationController::class, 'reports'], ['moderator', 'admin']],
    ['POST', '/moderation/signalements/(\d+)', [ModerationController::class, 'handleReport'], ['moderator', 'admin']],
    ['GET',  '/moderation/historique',  [ModerationController::class, 'history'], ['moderator', 'admin']],

    // Administration
    ['GET',  '/admin',                  [AdminController::class, 'overview'], ['admin']],
    ['GET',  '/admin/utilisateurs',     [AdminController::class, 'users'], ['admin']],
    ['GET',  '/admin/utilisateurs/(\d+)', [AdminController::class, 'user'], ['admin']],
    ['POST', '/admin/utilisateurs/(\d+)/role',     [AdminController::class, 'changeRole'], ['admin']],
    ['POST', '/admin/utilisateurs/(\d+)/suspendre', [AdminController::class, 'suspend'], ['admin']],
    ['POST', '/admin/utilisateurs/(\d+)/restaurer', [AdminController::class, 'restore'], ['admin']],
    ['GET',  '/admin/selections',       [AdminController::class, 'selections'], ['admin']],
    ['POST', '/admin/selections',       [AdminController::class, 'addSelection'], ['admin']],
    ['POST', '/admin/selections/(\d+)/(monter|descendre|retirer)', [AdminController::class, 'moveSelection'], ['admin']],
    ['GET',  '/admin/projets',          [AdminCatalogController::class, 'projects'], ['admin']],
    ['GET',  '/admin/categories',       [AdminCatalogController::class, 'categories'], ['admin']],
    ['POST', '/admin/categories',       [AdminCatalogController::class, 'saveCategory'], ['admin']],
    ['POST', '/admin/categories/(\d+)/(monter|descendre|supprimer)', [AdminCatalogController::class, 'moveCategory'], ['admin']],
    ['GET',  '/admin/moderateurs',      [AdminCatalogController::class, 'moderators'], ['admin']],
    ['GET',  '/admin/traductions',      [AdminTranslationController::class, 'index'], ['admin']],
    ['GET',  '/admin/traductions/modifier', [AdminTranslationController::class, 'edit'], ['admin']],
    ['POST', '/admin/traductions/modifier', [AdminTranslationController::class, 'save'], ['admin']],
    ['POST', '/admin/projets/(\d+)/suspendre', [AdminController::class, 'suspendProject'], ['admin']],
    ['POST', '/admin/projets/(\d+)/restaurer', [AdminController::class, 'restoreProject'], ['admin']],
    ['GET',  '/admin/boost/offres',     [AdminBoostController::class, 'offers'], ['admin']],
    ['POST', '/admin/boost/offres',     [AdminBoostController::class, 'saveOffer'], ['admin']],
    ['GET',  '/admin/boost/commandes',  [AdminBoostController::class, 'orders'], ['admin']],
    ['GET',  '/admin/boost/commandes/(PEP-[A-Z0-9]{4}-[A-Z0-9]{4})', [AdminBoostController::class, 'order'], ['admin']],
    ['POST', '/admin/boost/commandes/(PEP-[A-Z0-9]{4}-[A-Z0-9]{4})/recu', [AdminBoostController::class, 'noteReceipt'], ['admin']],
    ['POST', '/admin/boost/commandes/(PEP-[A-Z0-9]{4}-[A-Z0-9]{4})/confirmer', [AdminBoostController::class, 'confirm'], ['admin']],
    ['POST', '/admin/boost/commandes/(PEP-[A-Z0-9]{4}-[A-Z0-9]{4})/refuser', [AdminBoostController::class, 'refuse'], ['admin']],
    ['GET',  '/admin/boost/campagnes',  [AdminBoostController::class, 'campaigns'], ['admin']],
    ['POST', '/admin/boost/campagnes/(\d+)/arreter', [AdminBoostController::class, 'stopCampaign'], ['admin']],
    ['GET',  '/admin/journal',          [AdminController::class, 'log'], ['admin']],
    ['GET',  '/admin/parametres',       [AdminController::class, 'settings'], ['admin']],
    ['POST', '/admin/parametres',       [AdminController::class, 'saveSettings'], ['admin']],
];
