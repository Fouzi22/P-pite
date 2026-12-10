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
