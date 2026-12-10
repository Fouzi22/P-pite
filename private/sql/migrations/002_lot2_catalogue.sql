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
