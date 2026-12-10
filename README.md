# Pépite

Plateforme trilingue (français, arabe, anglais) où développeurs et éditeurs présentent leurs sites web et applications mobiles.
PHP 8.2+ et MySQL/MariaDB, pour hébergement mutualisé cPanel sans SSH.

## Structure

```
public/          racine web (front controller index.php, .htaccess, CSS, JS, logo)
private/
  bootstrap.php  amorçage
  config.example.php  modèle de configuration (copier en config.php, jamais versionné)
  routes.php     toutes les URL, avec le rôle autorisé pour chacune
  src/           noyau : App, Router, Auth, Session, Csrf, Db, I18n, Mailer, Throttle, Audit, Settings
  src/Controllers/
  views/         gabarits PHP (layouts, partials, pages)
  lang/          fr.php, ar.php, en.php (traductions centralisées)
  sql/pepite.sql structure à importer dans phpMyAdmin
  storage/       sessions, journaux, e-mails de test (protégé)
docs/            carte des pages, matrice des droits, guide d'installation, recette, captures
prototype/       prototype HTML de la direction visuelle
tests/           test de bout en bout (Playwright)
tools/           contrôle des traductions, fabrication des ZIP
```

## Avancement

| Lot | Contenu | État |
|---|---|---|
| 1 | Socle, comptes, rôles, sécurité, trois langues, administration des utilisateurs, paramètres de paiement | Livré |
| 2 | Accueil avec carrousel éditorial, catalogue et filtres, fiche projet, page studio, favoris, signalements, statistiques, sélections éditoriales | Livré (patch 002) |
| 3 | Espace développeur : formulaire, brouillons, aperçu, versions, statuts, téléversements, statistiques, page studio | Livré (patch 003) |
| 4 | Modération : file, examen avec comparaison, décisions notifiées, signalements, historique, suspension de projet | Livré (patch 004) |
| 5 | Boost : offres, commandes à référence unique, paiement CCP / BaridiMob avec reçu par e-mail, vérification des virements, campagnes sponsorisées à expiration automatique | Livré (patch 005) |
| 6 | Administration complète (projets, catégories, modérateurs, traductions modifiables en ligne), alerte de migration manquante, recette de bout en bout, livraison finale | Livré (patch 006) |

## Commandes utiles (développement)

```bash
php -S 127.0.0.1:8080 -t public public/index.php
```

```bash
php tools/check-translations.php
```

```bash
BASE=http://127.0.0.1:8080 INSTALL_KEY=... MAIL_DIR=private/storage/mail node tests/e2e-lot1.js   # un lot ; run-all.sh rejoue les six
```

```bash
python3 tools/build.py full pepite-1.6.0
```

```bash
python3 tools/build.py patch 002 <commit-de-référence>
```

```bash
python3 tools/build.py demo pepite-demo
```

```bash
python3 tools/build.py xampp pepite-xampp-1.6.0   # kit de test local XAMPP (base, démo et comptes de test)
```

```bash
tests/run-all.sh http://127.0.0.1:8080 pepite <install_key> private/storage/mail
```
