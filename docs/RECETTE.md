# Pépite 1.6.0 : recette

## Vérifications faites (automatisées, rejouables)

Six scénarios Playwright (`tests/e2e-lot1.js` à `e2e-lot6.js`, environ 280 contrôles) rejoués d'affilée par `tests/run-all.sh` sur une base remise à zéro, d'abord avec le serveur PHP intégré, puis sous Apache avec la même arborescence qu'en production (`/home/footba36/pepite/`, domaine pointé sur `public/`).

**Parcours de bout en bout demandé** (`e2e-lot5.js`) :
1. un développeur s'inscrit, crée une fiche d'application Android et la soumet ;
2. un modérateur l'examine et l'approuve ;
3. un client la découvre sur la version arabe (de droite à gauche), l'ouvre et clique sur Google Play : le clic est compté comme « départ vers la boutique » ;
4. le développeur commande un Boost : référence unique, montant, durée et coordonnées CCP copiés dans la commande, bouton « Envoyer mon reçu par e-mail » ;
5. l'administrateur retrouve la commande par sa référence, vérifie le virement, saisit sa référence et active la campagne ; la fiche apparaît en « Sponsorisé » ; la campagne s'arrête seule à l'expiration.

**Sécurité et règles métier vérifiées**
- Accès direct aux URL : chaque page protégée renvoie 403 au mauvais rôle et redirige un visiteur vers la connexion ; un modérateur n'atteint ni paiements, ni tarifs, ni paramètres, ni rôles, ni traductions.
- Formulaire envoyé sans jeton CSRF : refusé (403).
- Blocage après 5 mots de passe erronés ; récupération du mot de passe par e-mail ; lien à usage unique.
- Dernier administrateur actif : ne peut être ni rétrogradé ni suspendu.
- Téléversements : type réel vérifié, taille et dimensions limitées, fichiers non exécutables.
- Paiement : double validation refusée, référence de virement déjà utilisée refusée, une commande « en attente » n'est pas considérée comme payée.
- Journal : décisions de modération, changements de rôle, validations et refus de paiement, catégories et traductions modifiées.
- Version en ligne conservée pendant qu'une modification est en attente de modération.
- Traductions modifiées : variables `{n}` obligatoires, HTML affiché comme du texte (jamais interprété), retour au texte d'origine.
- Catégorie utilisée : suppression impossible, même par un envoi direct du formulaire.
- Trois langues : 1 013 textes présents dans chacune (`php tools/check-translations.php`) ; pages arabes en RTL ; e-mails, RIB, références et URL lisibles de gauche à droite.
- Téléphone (iPhone 13) : aucun défilement horizontal sur les pages testées ; aucune erreur JavaScript.

**Installation et mises à jour**
- Patchs 002 à 006 appliqués successivement sur une installation existante : `config.php` inchangé (empreinte identique), utilisateurs et projets conservés, migrations importables deux fois sans erreur.
- Installation neuve depuis le ZIP complet 1.6.0 : import de `pepite.sql`, configuration à partir de `config.example.php`, création du premier administrateur, puis les six scénarios.
- `private/` inaccessible depuis le web.

## Vérifications à faire sur votre hébergement

- [ ] PHP 8.2 ou plus récent (cPanel › Sélectionner une version de PHP), extensions `pdo_mysql`, `mbstring`, `intl`, `openssl`, `fileinfo` et `gd` (redimensionnement des visuels).
- [ ] Après extraction de chaque patch, importer la migration fournie ; la Vue d'ensemble ne doit afficher aucune alerte rouge.
- [ ] HTTPS actif (AutoSSL), puis redirection HTTPS activée dans `public/.htaccess` (guide, étape 7).
- [ ] Envoi réel des e-mails : « Mot de passe oublié » sur un compte test, vérifier la réception (et les indésirables). Les tests locaux enregistrent les e-mails dans des fichiers.
- [ ] Coordonnées CCP réelles (titulaire, RIB, e-mail des reçus) saisies dans Paramètres. Aucune coordonnée bancaire réelle n'a été inventée : les valeurs de test sont fictives.
- [ ] Un vrai virement de faible montant, de la commande à l'activation, pour valider votre propre circuit de vérification bancaire.
- [ ] Mentions légales et confidentialité complétées (Administration › Traductions › `page.legal.body`, `page.privacy.body`).
- [ ] Un clic réel vers Google Play / App Store / site web depuis votre domaine (les boutiques n'étaient pas joignables depuis l'environnement de test ; le départ a été vérifié sans charger la boutique).
- [ ] Sauvegarde régulière : base (phpMyAdmin › Exporter) et dossier `public/uploads/`.
- [ ] Si le pack de démonstration a été installé : le retirer avec `demo-retirer.sql` avant l'ouverture au public.
