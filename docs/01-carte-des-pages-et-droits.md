# Pépite : carte des pages et matrice des droits

Version 0.1, à valider avec le prototype (`prototype/index.html`).

## 1. Principes d'adressage

- Chaque URL publique est préfixée par la langue : `/fr/…`, `/ar/…`, `/en/…`.
  Le sélecteur « Français | العربية | English » renvoie vers la même page, avec le même projet et les mêmes filtres (paramètres de requête conservés).
- La racine `/` redirige vers la langue préférée du compte, sinon vers celle du navigateur, sinon vers le français.
- Les espaces privés ont un préfixe par rôle : `/compte`, `/dev`, `/moderation`, `/admin`.
  Chaque page et chaque action (POST) vérifie le rôle côté serveur, y compris en accès direct par URL.
- Après connexion : Client → `/compte`, Développeur → `/dev`, Modérateur → `/moderation`, Administrateur → `/admin`.

## 2. Carte des pages

### Public (visiteur, sans compte)

| Page | URL (exemple en français) | Contenu |
|---|---|---|
| Accueil | `/fr/` | Recherche, carrousel « Sélection de la rédaction », rangée « Sponsorisé », nouveautés, catégories |
| Catalogue | `/fr/catalogue?q=&cat=&plateforme=&langue=&prix=` | Recherche et filtres combinables (catégorie, plateforme, langue du produit, gratuit/payant) |
| Catégorie | `/fr/categorie/{slug}` | Catalogue pré-filtré, emplacement sponsorisé de tête de catégorie |
| Fiche projet | `/fr/projet/{slug}` | Visuels, phrase d'accroche, description, fonctionnalités, éditeur, liens Web / Google Play / App Store, favori, signalement, projets similaires |
| Page studio | `/fr/studio/{slug}` | Présentation du développeur ou du studio et ses projets approuvés |
| Comprendre « Sponsorisé » | `/fr/sponsorise` | Différence entre sélection de la rédaction et emplacement payant |
| Connexion / inscription | `/fr/connexion`, `/fr/inscription` | L'inscription propose seulement Client ou Développeur |
| Mot de passe oublié | `/fr/mot-de-passe-oublie`, `/fr/reinitialiser/{jeton}` | Lien à usage unique, durée limitée |
| Pages légales | `/fr/contact`, `/fr/mentions-legales`, `/fr/confidentialite` | |

### Espace client — `/compte`

| Page | Contenu |
|---|---|
| Mes favoris | Liste synchronisée entre appareils, retrait en un geste |
| Profil et préférences | Nom, e-mail, langue préférée, mot de passe |

### Espace développeur / éditeur — `/dev`

| Page | Contenu |
|---|---|
| Tableau de bord | En tête : corrections demandées et prochaine action de chaque fiche ; puis projets, statistiques résumées, commandes |
| Mes projets | Liste avec statut et prochaine action possible |
| Nouveau projet / modifier | Formulaire en étapes, sauvegarde en brouillon, versions FR / AR / EN de la description |
| Aperçu | Rendu exact de la fiche publique avant soumission |
| Statistiques d'un projet | Vues de fiche, favoris, clics vers le Web, Google Play et l'App Store, par période et par campagne |
| Booster un projet | Choix d'un projet approuvé → choix d'une offre → récapitulatif (emplacement, durée, prix) |
| Mes commandes | Historique avec référence, montant, durée et coordonnées de paiement figées au moment de l'achat |
| Commande `{référence}` | Instructions de paiement CCP / BaridiMob, bouton « Envoyer mon reçu par e-mail », éléments à copier |
| Profil studio | Nom, logo, présentation, lien vers la page publique |

### Espace modérateur — `/moderation`

| Page | Contenu |
|---|---|
| File d'attente | Fiches en attente, la plus ancienne en premier, bouton « Examiner la suivante » |
| Examen d'une fiche | Visuels, textes, liens testables, différences avec la version en ligne, décision : approuver / demander une correction / refuser avec motif |
| Signalements | Traitement : classer, demander une correction à l'éditeur, transmettre à l'administrateur |
| Mon historique | Décisions prises, avec date et motif |

### Administration — `/admin`

| Page | Contenu |
|---|---|
| Vue d'ensemble | Recherche d'un virement par référence, projets en attente, virements à vérifier, campagnes actives, montants confirmés en DA, projets les plus consultés |
| Utilisateurs et rôles | Recherche, suspension / restauration, attribution des rôles (dernier admin actif protégé) |
| Modérateurs | Comptes modérateurs et administrateurs, décisions sur 30 jours et au total, répartition, signalements traités, dernière action |
| Projets | Tous les statuts avec compteurs, recherche (nom, éditeur, e-mail), filtre par catégorie, signalements ouverts, suspension avec motif / restauration, accès à l'examen |
| Catégories | Création et modification (nom FR / AR / EN, adresse, icône), ordre, masquage ; suppression seulement si jamais utilisée |
| Signalements | Vue complète, y compris ceux transmis par les modérateurs |
| Sélections éditoriales | Composition du carrousel « Sélection de la rédaction » |
| Offres Boost | Nom, prix en DA, durée, emplacement, places disponibles, activation |
| Commandes et paiements | Recherche par référence, vérification, saisie de la référence du virement, confirmation ou refus |
| Campagnes | Programmées, actives, terminées ; fin automatique à l'expiration |
| Traductions | Tous les textes de l'interface et des pages (mentions légales, confidentialité…) en FR / AR / EN : recherche, textes manquants ou modifiés, modification avec contrôle des variables `{n}`, retour au texte d'origine, historique |
| Paramètres | Site, e-mails sortants, coordonnées de paiement (titulaire, RIB CCP, e-mail des reçus) |
| Journal d'activité | Décisions de modération, changements de rôle, validations de paiement |

## 3. Matrice des droits

✓ autorisé · ◐ limité à ses propres données · — interdit

| Action | Visiteur | Client | Développeur | Modérateur | Admin |
|---|:-:|:-:|:-:|:-:|:-:|
| Parcourir, rechercher, filtrer le catalogue | ✓ | ✓ | ✓ | ✓ | ✓ |
| Consulter une fiche et ouvrir les liens de visite ou de téléchargement | ✓ | ✓ | ✓ | ✓ | ✓ |
| Signaler une fiche | ✓ | ✓ | ✓ | — | — |
| Enregistrer des favoris (synchronisés) | — | ✓ | ✓ | — | — |
| Gérer son profil et sa langue préférée | — | ✓ | ✓ | ✓ | ✓ |
| Créer, enregistrer en brouillon, soumettre une fiche | — | — | ◐ | — | — |
| Modifier une fiche (la version validée reste en ligne) | — | — | ◐ | — | ✓ |
| Voir les statistiques d'un projet | — | — | ◐ | — | ✓ |
| Acheter un Boost pour un projet approuvé | — | — | ◐ | — | — |
| Voir ses commandes et instructions de paiement | — | — | ◐ | — | ✓ |
| Examiner, approuver, demander une correction, refuser | — | — | — | ✓ | ✓ |
| Traiter les signalements | — | — | — | ✓ | ✓ |
| Historique de ses décisions de modération | — | — | — | ◐ | ✓ (toutes) |
| Suspendre ou restaurer un projet | — | — | — | — | ✓ |
| Suspendre ou restaurer un compte | — | — | — | — | ✓ |
| Attribuer un rôle Modérateur ou Admin | — | — | — | — | ✓ |
| Catégories, sélections éditoriales, traductions | — | — | — | — | ✓ |
| Offres Boost et tarifs | — | — | — | — | ✓ |
| Vérifier un virement, confirmer ou refuser un paiement | — | — | — | — | ✓ |
| Coordonnées CCP, paramètres du site | — | — | — | — | ✓ |
| Journal d'activité complet | — | — | — | — | ✓ |

Règles complémentaires :

- Un développeur ne voit jamais les projets, statistiques ou commandes d'un autre compte (contrôle par `owner_id` côté serveur, pas seulement dans l'interface).
- Un modérateur ne voit ni les paiements, ni les coordonnées CCP, ni les tarifs, ni les réglages, ni la gestion des rôles.
- Le dernier compte administrateur actif ne peut être ni suspendu, ni rétrogradé, ni supprimé.

## 4. Cycle de vie d'une fiche

```
brouillon ──soumettre──▶ en attente ──approuver──▶ approuvé ──(admin)──▶ suspendu
                            │  ▲                     │                    │
          demander correction  └─resoumettre─┐       │ modifier           └─restaurer─▶ approuvé
                            ▼               │       ▼
                   correction demandée ─────┘   révision en attente (la version approuvée reste en ligne)
                            
en attente ──refuser (motif)──▶ refusé ──repasser en brouillon──▶ brouillon
```

Le tableau de bord du développeur affiche pour chaque statut la prochaine action possible :
brouillon → « Compléter et soumettre » ; en attente → « En cours d'examen » ; correction demandée → « Corriger » (avec le message du modérateur) ;
approuvé → « Modifier » ou « Booster » ; refusé → « Lire le motif » ; suspendu → « Contacter l'équipe ».

## 5. Cycle de vie d'une commande Boost

```
en attente de paiement ──admin confirme (référence de virement unique)──▶ payée ──▶ campagne active ──date de fin──▶ terminée
          │                                                                  
          ├──admin refuse (motif)──▶ refusée
          ├──développeur annule──▶ annulée
          └──délai dépassé (réglable)──▶ expirée
```

- « En attente de paiement » ne signifie pas qu'un reçu est arrivé : l'admin peut noter séparément la réception du reçu.
- Une référence de virement ne peut servir qu'une fois (contrainte d'unicité en base).
- La confirmation est atomique : une commande déjà payée ou refusée ne peut pas être revalidée.
- La commande garde une copie du montant, de la durée, de l'emplacement et des coordonnées de paiement affichées au moment de l'achat.

## 6. Lots de développement prévus

1. Socle : structure `public/` + `private/`, installation, base de données, comptes, rôles, sessions, CSRF, traductions, mise en page FR / AR / EN.
2. Public : accueil, catalogue et filtres, fiche projet, page studio, favoris, signalements, statistiques de vues et de clics.
3. Espace développeur : formulaire en étapes, brouillons, aperçu, versions, statuts, statistiques.
4. Modération : file d'attente, examen, décisions, signalements, historique.
5. Boost et paiements : offres, commandes, page de paiement, vérification, campagnes et expiration.
6. Administration complète, journal, paramètres, puis recette du parcours de bout en bout et paquet de livraison (ZIP, SQL, configuration d'exemple, guide).
