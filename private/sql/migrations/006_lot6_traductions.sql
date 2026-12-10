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
