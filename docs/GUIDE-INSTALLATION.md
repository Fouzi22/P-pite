# Pépite : guide d'installation (hébergement cPanel, sans SSH)

Durée : 20 à 30 minutes. Tout se fait depuis cPanel (Gestionnaire de fichiers et phpMyAdmin).

Dossier d'installation prévu : `/home/footba36/pepite/`

```
/home/footba36/pepite/
├── public/    ← racine web du domaine (seul dossier visible sur Internet)
└── private/   ← code, configuration, traductions, journaux (jamais servi)
```

## 1. Vérifier PHP

cPanel › **Sélectionner une version de PHP** (ou **MultiPHP Manager**) :

- version **8.2 ou plus** pour le domaine de Pépite ;
- extensions cochées : `pdo_mysql`, `mbstring`, `intl`, `openssl`, `fileinfo`, `gd`.

`intl` sert à afficher les dates en arabe ; sans elle, le site fonctionne avec des dates au format 10/12/2026.

## 2. Créer la base de données

cPanel › **Bases de données MySQL** :

1. Créez une base, par exemple `footba36_pepite`.
2. Créez un utilisateur, par exemple `footba36_pepite`, avec un mot de passe fort. Notez-le.
3. Ajoutez l'utilisateur à la base avec **Tous les privilèges**.

## 3. Importer la structure

cPanel › **phpMyAdmin** :

1. Cliquez sur la base `footba36_pepite` dans la colonne de gauche.
2. Onglet **Importer** › choisissez `pepite.sql` › **Importer**.
3. Vous devez voir 7 tables, dont `users`, `settings` et `categories` (8 catégories déjà remplies).

Le fichier peut être réimporté sans risque : il n'efface rien.

## 4. Envoyer les fichiers

cPanel › **Gestionnaire de fichiers** :

1. Créez le dossier `/home/footba36/pepite/` s'il n'existe pas et ouvrez-le.
2. **Charger** › envoyez le ZIP de Pépite.
3. Clic droit sur le ZIP › **Extraire** dans `/home/footba36/pepite/`.
4. Vérifiez que vous voyez directement `public/` et `private/` dans `/home/footba36/pepite/`, puis supprimez le ZIP.

## 5. Faire pointer le domaine vers `public/`

cPanel › **Domaines** (ou **Sous-domaines**) › créez ou modifiez le domaine de Pépite et indiquez comme **racine du document** :

```
pepite/public
```

Seul `public/` doit être accessible depuis Internet. Si votre domaine principal est obligatoirement servi depuis `public_html`, utilisez un sous-domaine (par exemple `pepite.votre-domaine.dz`) dont la racine est `pepite/public`.

## 6. Configurer

Dans le Gestionnaire de fichiers, ouvrez `/home/footba36/pepite/private/` :

1. Copiez `config.example.php` sous le nom **`config.php`** (clic droit › Copier).
2. Clic droit sur `config.php` › **Modifier**, puis renseignez :
   - `base_url` : l'adresse du site, par exemple `https://pepite.votre-domaine.dz` (sans barre finale) ;
   - `db` : nom de la base, utilisateur et mot de passe de l'étape 2 (`host` reste `localhost`) ;
   - `install_key` : une longue phrase secrète de votre choix (au moins 16 caractères) ;
   - `mail.from` : une adresse de votre domaine, créée dans cPanel › **Comptes de messagerie** (par exemple `no-reply@votre-domaine.dz`).
3. Enregistrez. Laissez `debug` à `false`.

Les mises à jour ne remplacent jamais `config.php`.

## 7. Activer HTTPS

cPanel › **SSL/TLS Status** › lancez **AutoSSL** pour le domaine. Quand le cadenas apparaît, ouvrez `public/.htaccess` et retirez le `#` devant les deux lignes de redirection HTTPS.

## 8. Créer le premier administrateur

1. Ouvrez `https://votre-domaine/fr/installation`.
2. Saisissez la clé `install_key`, votre nom, votre e-mail et un mot de passe d'au moins 10 caractères.
3. Vous arrivez dans l'administration. La page d'installation est désormais fermée (erreur 404).

Vous pouvez ensuite remplacer `install_key` par une autre valeur : elle ne sert plus.

## 9. Configurer les paiements Boost

Administration › **Paramètres** :

- **Nom** et **prénom** du titulaire du compte CCP ;
- **RIB CCP** (20 chiffres) ;
- **E-mail de réception des reçus** : l'adresse où les développeurs enverront leur reçu de virement ;
- **E-mail de contact** du site ;
- **Délai de paiement** d'une commande (7 jours par défaut).

L'encadré « Ce que verra le développeur » montre exactement ce qui sera affiché sur la page de paiement. Chaque commande garde une copie de ces coordonnées au moment de l'achat.

Administration › **Offres Boost** : nom (FR / AR / EN), prix en DA, durée, emplacement (accueil, haut du catalogue, haut de catégorie) et nombre de places simultanées. Trois offres de départ sont créées ; modifiez-les librement, les commandes passées gardent leurs conditions.

### Vérifier un virement

1. Le développeur commande : il obtient une référence `PEP-XXXX-XXXX` et la page de paiement.
2. Il vire le montant, puis envoie son reçu à l'e-mail de réception, avec la référence en objet.
3. Administration › Vue d'ensemble › **Retrouver un virement** : collez la référence (de commande ou de virement).
4. Cliquez « J'ai reçu le reçu » si besoin. **Vérifiez le crédit effectif sur le compte** : une commande « en attente » ne veut pas dire que l'argent est arrivé.
5. Saisissez la référence du virement figurant sur le relevé, cochez la case de vérification, puis « Confirmer et activer la campagne ». Une même référence de virement ne peut valider qu'une seule commande.
6. La campagne démarre aussitôt et s'arrête seule à la fin de la durée ; la fiche reste au catalogue. Sinon, « Refuser » avec un motif : le développeur le reçoit par e-mail.

## 10. Nommer un modérateur

Le modérateur s'inscrit d'abord normalement (en client). Puis Administration › **Utilisateurs et rôles** › son compte › **Rôle** : Modérateur.

## 11. Catégories, textes du site et suivi de l'équipe

- Administration › **Catégories** : ajoutez ou renommez une catégorie dans les trois langues, choisissez son icône et son ordre avec ↑ ↓. Décocher « Visible » la retire des menus et du formulaire des développeurs ; ses projets restent en ligne. Une catégorie déjà utilisée ne peut pas être supprimée.
- Administration › **Traductions** : cherchez un texte (par son contenu ou sa clé), « Modifier », puis enregistrez. Le changement est immédiat. Les variables entre accolades (`{n}`, `{name}`…) doivent être conservées telles quelles ; le code HTML n'est jamais interprété. Cochez « Revenir au texte d'origine » pour annuler. **À faire une fois** : complétez `page.legal.body` (mentions légales) et `page.privacy.body` (confidentialité) avec les informations de votre activité. Une ligne commençant par `## ` devient un intertitre.
- Administration › **Projets** : toutes les fiches, avec suspension (motif obligatoire, envoyé à l'éditeur) et restauration.
- Administration › **Modérateurs** : décisions de chaque modérateur sur 30 jours et au total.

## Vérifications après installation

- [ ] `https://votre-domaine/` redirige vers `/fr/` (ou la langue du navigateur).
- [ ] Le sélecteur de langue affiche la même page en arabe, de droite à gauche.
- [ ] `https://votre-domaine/private/config.php` n'est **pas** accessible (si votre domaine pointe bien sur `public/`, cette adresse renvoie une page introuvable).
- [ ] Inscription d'un compte test, puis « Mot de passe oublié » : l'e-mail arrive (regardez aussi les indésirables).
- [ ] Administration › Vue d'ensemble : plus d'alerte « coordonnées de paiement incomplètes ».
- [ ] Un compte développeur avec un projet approuvé voit les offres dans « Booster un projet ».
- [ ] Administration › Vue d'ensemble : aucune alerte « Base de données à mettre à jour ».
- [ ] Administration › Traductions : « tout est traduit » ; mentions légales complétées.

## Mises à jour (patchs numérotés)

Chaque évolution est livrée sous forme de ZIP numéroté (`pepite-patch-002.zip`, `003`, …) qui ne contient que les fichiers ajoutés ou modifiés, avec leurs chemins exacts.

1. Gestionnaire de fichiers › `/home/footba36/pepite/` › **Charger** le patch.
2. Clic droit › **Extraire** dans `/home/footba36/pepite/` en acceptant de remplacer les fichiers.
3. Si le patch contient un fichier `private/sql/migrations/NNN_*.sql`, importez-le dans phpMyAdmin. Un import en double est sans risque. Si vous l'oubliez, Administration › Vue d'ensemble affiche une alerte rouge qui nomme le fichier manquant.
4. Supprimez le ZIP.

`config.php`, les fichiers envoyés par les utilisateurs et la base de données ne sont jamais écrasés.

## En cas de problème

- Page blanche ou « Une erreur est survenue » : le détail est dans `private/storage/logs/php-errors.log`.
- « Configuration manquante » : `private/config.php` n'existe pas ou n'est pas au bon endroit.
- Erreur de connexion à la base : vérifiez le nom complet de la base et de l'utilisateur (avec le préfixe `footba36_`).
- E-mails non reçus : vérifiez que `mail.from` est une adresse existante de votre domaine.
