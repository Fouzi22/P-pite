-- Pépite : structure complète de la base (générée par tools/build.py, ne pas modifier à la main).
-- Installation neuve : importez ce seul fichier dans phpMyAdmin.
-- Mise à jour : importez seulement les nouveaux fichiers de private/sql/migrations/.

-- ===== 001_lot1_socle.sql =====
-- Pépite : structure de la base de données (lot 1)
-- À importer dans phpMyAdmin : sélectionnez votre base, onglet « Importer », choisissez ce fichier.
-- Compatible MySQL 5.7+ et MariaDB 10.3+. Encodage utf8mb4 (arabe, émojis).

SET NAMES utf8mb4;
SET time_zone = '+01:00';

CREATE TABLE IF NOT EXISTS schema_migrations (
  version VARCHAR(40) NOT NULL PRIMARY KEY,
  applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  display_name VARCHAR(120) NOT NULL,
  role ENUM('client','developer','moderator','admin') NOT NULL DEFAULT 'client',
  status ENUM('active','suspended') NOT NULL DEFAULT 'active',
  suspended_reason VARCHAR(255) NULL,
  preferred_lang CHAR(2) NOT NULL DEFAULT 'fr',
  session_version INT UNSIGNED NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role_status (role, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_resets (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_resets_token (token_hash),
  KEY idx_resets_user (user_id),
  CONSTRAINT fk_resets_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS throttle (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  bucket VARCHAR(40) NOT NULL,
  key_hash CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL,
  KEY idx_throttle (bucket, key_hash, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
  name VARCHAR(80) NOT NULL PRIMARY KEY,
  value TEXT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_by INT UNSIGNED NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_log (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  actor_id INT UNSIGNED NULL,
  action VARCHAR(60) NOT NULL,
  target_type VARCHAR(40) NULL,
  target_id INT UNSIGNED NULL,
  details TEXT NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_audit_action (action),
  KEY idx_audit_target (target_type, target_id),
  KEY idx_audit_created (created_at),
  KEY idx_audit_actor (actor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
  id SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(60) NOT NULL,
  icon VARCHAR(30) NOT NULL DEFAULT 'grid',
  sort_order SMALLINT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  name_fr VARCHAR(80) NOT NULL,
  name_ar VARCHAR(80) NOT NULL,
  name_en VARCHAR(80) NOT NULL,
  UNIQUE KEY uq_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO categories (slug, icon, sort_order, name_fr, name_ar, name_en) VALUES
('mobilite',     'car',       10, 'Mobilité',     'التنقل',     'Mobility'),
('sante',        'pulse',     20, 'Santé',        'الصحة',      'Health'),
('education',    'book',      30, 'Éducation',    'التعليم',    'Education'),
('finance',      'coins',     40, 'Finance',      'المالية',    'Finance'),
('commerce',     'bag',       50, 'Commerce',     'التجارة',    'Shopping'),
('voyage',       'mountain',  60, 'Voyage',       'السفر',      'Travel'),
('productivite', 'brief',     70, 'Productivité', 'الإنتاجية',  'Productivity'),
('jeux',         'game',      80, 'Jeux',         'الألعاب',    'Games');

INSERT IGNORE INTO settings (name, value) VALUES
('site_name', 'Pépite'),
('contact_email', ''),
('receipt_email', ''),
('ccp_holder_last_name', ''),
('ccp_holder_first_name', ''),
('ccp_rib', ''),
('order_expiry_days', '7');

INSERT IGNORE INTO schema_migrations (version) VALUES ('001_lot1');

-- ===== 002_lot2_catalogue.sql =====
-- Pépite : migration 002 (lot 2 : catalogue, fiches, favoris, signalements, statistiques)
-- À importer une seule fois dans phpMyAdmin après le patch 002. Sans risque si importé deux fois.
-- Compatible MySQL 5.7+ et MariaDB 10.3+.

SET NAMES utf8mb4;

-- Page publique d'un développeur ou d'un studio
CREATE TABLE IF NOT EXISTS studio_profiles (
  user_id INT UNSIGNED NOT NULL PRIMARY KEY,
  slug VARCHAR(80) NOT NULL,
  bio TEXT NULL,
  bio_lang CHAR(2) NOT NULL DEFAULT 'fr',
  website_url VARCHAR(500) NULL,
  is_demo TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_studio_slug (slug),
  CONSTRAINT fk_studio_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Un projet = une identité stable ; son contenu vit dans des versions (révisions).
-- live_revision_id : la dernière version validée, affichée au public.
-- current_revision_id : la version de travail du développeur (peut être la même).
CREATE TABLE IF NOT EXISTS projects (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  owner_id INT UNSIGNED NOT NULL,
  slug VARCHAR(90) NOT NULL,
  live_revision_id INT UNSIGNED NULL,
  current_revision_id INT UNSIGNED NULL,
  accent_color CHAR(7) NOT NULL DEFAULT '#405BD5',
  is_suspended TINYINT(1) NOT NULL DEFAULT 0,
  suspended_reason VARCHAR(255) NULL,
  approved_at DATETIME NULL,
  live_at DATETIME NULL,
  is_demo TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_projects_slug (slug),
  KEY idx_projects_owner (owner_id),
  KEY idx_projects_live (live_revision_id, is_suspended, live_at),
  CONSTRAINT fk_projects_owner FOREIGN KEY (owner_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS project_revisions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id INT UNSIGNED NOT NULL,
  status ENUM('draft','pending','changes_requested','approved','rejected','superseded') NOT NULL DEFAULT 'draft',
  name VARCHAR(80) NOT NULL,
  category_id SMALLINT UNSIGNED NULL,
  sector VARCHAR(80) NULL,
  keywords VARCHAR(255) NULL,
  is_free TINYINT(1) NOT NULL DEFAULT 1,
  original_lang CHAR(2) NOT NULL DEFAULT 'fr',
  product_langs VARCHAR(100) NOT NULL DEFAULT '',
  website_url VARCHAR(500) NULL,
  android_url VARCHAR(500) NULL,
  ios_url VARCHAR(500) NULL,
  logo_path VARCHAR(255) NULL,
  cover_path VARCHAR(255) NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  submitted_at DATETIME NULL,
  decided_at DATETIME NULL,
  decided_by INT UNSIGNED NULL,
  decision_note TEXT NULL,
  KEY idx_rev_project (project_id, status),
  KEY idx_rev_status (status, submitted_at),
  KEY idx_rev_category (category_id),
  CONSTRAINT fk_rev_project FOREIGN KEY (project_id) REFERENCES projects (id) ON DELETE CASCADE,
  CONSTRAINT fk_rev_category FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Textes d'une version, par langue de fiche (fr, ar, en). La langue d'origine est obligatoire.
CREATE TABLE IF NOT EXISTS project_revision_texts (
  revision_id INT UNSIGNED NOT NULL,
  lang CHAR(2) NOT NULL,
  tagline VARCHAR(160) NOT NULL,
  description TEXT NOT NULL,
  features TEXT NULL,
  PRIMARY KEY (revision_id, lang),
  CONSTRAINT fk_texts_rev FOREIGN KEY (revision_id) REFERENCES project_revisions (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Captures d'écran d'une version (ordre d'affichage par sort_order)
CREATE TABLE IF NOT EXISTS project_images (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  revision_id INT UNSIGNED NOT NULL,
  path VARCHAR(255) NOT NULL,
  width SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  height SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  sort_order SMALLINT NOT NULL DEFAULT 0,
  KEY idx_images_rev (revision_id, sort_order),
  CONSTRAINT fk_images_rev FOREIGN KEY (revision_id) REFERENCES project_revisions (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS favorites (
  user_id INT UNSIGNED NOT NULL,
  project_id INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, project_id),
  KEY idx_fav_project (project_id),
  CONSTRAINT fk_fav_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_fav_project FOREIGN KEY (project_id) REFERENCES projects (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reports (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id INT UNSIGNED NOT NULL,
  reporter_id INT UNSIGNED NULL,
  reason ENUM('broken_link','misleading','inappropriate','other') NOT NULL,
  message VARCHAR(1000) NULL,
  ip VARCHAR(45) NULL,
  status ENUM('open','dismissed','forwarded','resolved') NOT NULL DEFAULT 'open',
  handled_by INT UNSIGNED NULL,
  handled_at DATETIME NULL,
  handling_note VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_reports_status (status, created_at),
  KEY idx_reports_project (project_id),
  CONSTRAINT fk_reports_project FOREIGN KEY (project_id) REFERENCES projects (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Mesures séparées par jour : vues de fiche, ajouts aux favoris, départs vers le Web, Google Play, App Store.
-- Un clic vers une boutique est un départ, jamais une installation.
CREATE TABLE IF NOT EXISTS project_stats_daily (
  project_id INT UNSIGNED NOT NULL,
  day DATE NOT NULL,
  views INT UNSIGNED NOT NULL DEFAULT 0,
  favorites INT UNSIGNED NOT NULL DEFAULT 0,
  clicks_web INT UNSIGNED NOT NULL DEFAULT 0,
  clicks_android INT UNSIGNED NOT NULL DEFAULT 0,
  clicks_ios INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (project_id, day),
  KEY idx_stats_day (day),
  CONSTRAINT fk_stats_project FOREIGN KEY (project_id) REFERENCES projects (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- « Sélection de la rédaction » : choisie par l'équipe, jamais vendue
CREATE TABLE IF NOT EXISTS editorial_picks (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id INT UNSIGNED NOT NULL,
  sort_order SMALLINT NOT NULL DEFAULT 0,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pick_project (project_id),
  CONSTRAINT fk_pick_project FOREIGN KEY (project_id) REFERENCES projects (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO schema_migrations (version) VALUES ('002_lot2_catalogue');

-- ===== 003_lot3_espace_dev.sql =====
-- Pépite : migration 003 (lot 3 : espace développeur)
-- À importer une seule fois dans phpMyAdmin après le patch 003. Sans risque si importé deux fois.

SET NAMES utf8mb4;

-- Réglages d'une version qui ne doivent changer en ligne qu'après validation (couleur d'accent).
CREATE TABLE IF NOT EXISTS project_revision_extras (
  revision_id INT UNSIGNED NOT NULL PRIMARY KEY,
  accent_color CHAR(7) NULL,
  CONSTRAINT fk_extras_rev FOREIGN KEY (revision_id) REFERENCES project_revisions (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO schema_migrations (version) VALUES ('003_lot3_espace_dev');

-- ===== 005_lot5_boost.sql =====
-- Pépite : migration 005 (lot 5 : Boost, commandes, paiements CCP / BaridiMob, campagnes)
-- À importer une seule fois dans phpMyAdmin après le patch 005. Sans risque si importé deux fois.

SET NAMES utf8mb4;

-- Offres définies par l'administrateur
CREATE TABLE IF NOT EXISTS boost_offers (
  id SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(30) NOT NULL,
  name_fr VARCHAR(60) NOT NULL,
  name_ar VARCHAR(60) NOT NULL,
  name_en VARCHAR(60) NOT NULL,
  price_da INT UNSIGNED NOT NULL,
  duration_days SMALLINT UNSIGNED NOT NULL,
  placement ENUM('home','catalogue','category') NOT NULL,
  max_slots SMALLINT UNSIGNED NOT NULL DEFAULT 4,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order SMALLINT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_offer_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Commandes. Tout ce qui a été communiqué au développeur est figé ici au moment de l'achat
-- (offre, montant, durée, emplacement, titulaire, RIB, e-mail des reçus).
CREATE TABLE IF NOT EXISTS boost_orders (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  reference CHAR(13) NOT NULL,
  project_id INT UNSIGNED NOT NULL,
  developer_id INT UNSIGNED NOT NULL,
  offer_id SMALLINT UNSIGNED NULL,
  offer_name_fr VARCHAR(60) NOT NULL,
  offer_name_ar VARCHAR(60) NOT NULL,
  offer_name_en VARCHAR(60) NOT NULL,
  price_da INT UNSIGNED NOT NULL,
  duration_days SMALLINT UNSIGNED NOT NULL,
  placement ENUM('home','catalogue','category') NOT NULL,
  pay_holder VARCHAR(170) NOT NULL,
  pay_rib VARCHAR(40) NOT NULL,
  pay_receipt_email VARCHAR(190) NOT NULL,
  status ENUM('awaiting_payment','paid','refused','cancelled','expired') NOT NULL DEFAULT 'awaiting_payment',
  expires_at DATETIME NOT NULL,
  receipt_noted_at DATETIME NULL,
  transfer_ref VARCHAR(40) NULL,
  decided_by INT UNSIGNED NULL,
  decided_at DATETIME NULL,
  refusal_reason VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_order_reference (reference),
  UNIQUE KEY uq_order_transfer (transfer_ref),
  KEY idx_order_status (status, created_at),
  KEY idx_order_project (project_id),
  KEY idx_order_dev (developer_id),
  CONSTRAINT fk_order_project FOREIGN KEY (project_id) REFERENCES projects (id) ON DELETE RESTRICT,
  CONSTRAINT fk_order_dev FOREIGN KEY (developer_id) REFERENCES users (id) ON DELETE RESTRICT,
  CONSTRAINT fk_order_offer FOREIGN KEY (offer_id) REFERENCES boost_offers (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Campagnes : créées à la confirmation du paiement. La mise en avant s'arrête d'elle-même à ends_at.
CREATE TABLE IF NOT EXISTS campaigns (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  project_id INT UNSIGNED NOT NULL,
  placement ENUM('home','catalogue','category') NOT NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  cancelled_at DATETIME NULL,
  cancel_reason VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_campaign_order (order_id),
  KEY idx_campaign_live (placement, starts_at, ends_at),
  KEY idx_campaign_project (project_id),
  CONSTRAINT fk_campaign_order FOREIGN KEY (order_id) REFERENCES boost_orders (id) ON DELETE RESTRICT,
  CONSTRAINT fk_campaign_project FOREIGN KEY (project_id) REFERENCES projects (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Offres de départ (modifiables dans Administration › Offres Boost)
INSERT IGNORE INTO boost_offers (code, name_fr, name_ar, name_en, price_da, duration_days, placement, max_slots, sort_order) VALUES
('vitrine',    'Vitrine',            'واجهة',        'Showcase',      6000, 14, 'home',      4, 10),
('decouverte', 'Découverte',         'اكتشاف',       'Discovery',     2500,  7, 'catalogue', 3, 20),
('categorie',  'Tête de catégorie',  'صدارة الفئة',  'Category lead', 4500, 30, 'category',  2, 30);

INSERT IGNORE INTO schema_migrations (version) VALUES ('005_lot5_boost');

-- ===== 006_lot6_traductions.sql =====
-- Pépite : migration 006 (lot 6 : textes de l'interface modifiables depuis l'administration)
-- À importer une seule fois dans phpMyAdmin après le patch 006. Sans risque si importé deux fois.

SET NAMES utf8mb4;

-- Un texte modifié par l'administrateur remplace celui du fichier private/lang/{langue}.php.
-- Supprimer la ligne rétablit le texte d'origine.
CREATE TABLE IF NOT EXISTS translation_overrides (
  lang CHAR(2) NOT NULL,
  tkey VARCHAR(120) NOT NULL,
  value TEXT NOT NULL,
  updated_by INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (lang, tkey)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO schema_migrations (version) VALUES ('006_lot6_traductions');
