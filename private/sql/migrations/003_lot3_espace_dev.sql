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
