
-- ===== Comptes de test (XAMPP uniquement) =====
-- Mot de passe de tous les comptes : pepite-test-2026
INSERT IGNORE INTO users (email, password_hash, display_name, role, preferred_lang) VALUES
('admin@pepite.local', '{HASH}', 'Admin Local', 'admin', 'fr'),
('moderateur@pepite.local', '{HASH}', 'Modérateur Local', 'moderator', 'fr'),
('dev@pepite.local', '{HASH}', 'Studio Local', 'developer', 'fr'),
('client@pepite.local', '{HASH}', 'Client Local', 'client', 'ar');

-- Coordonnées de paiement FICTIVES pour tester les commandes Boost (aucun compte réel).
UPDATE settings SET value = 'TEST' WHERE name = 'ccp_holder_last_name';
UPDATE settings SET value = 'Compte fictif' WHERE name = 'ccp_holder_first_name';
UPDATE settings SET value = '000 00000 0000000000 00' WHERE name = 'ccp_rib';
UPDATE settings SET value = 'recus@pepite.local' WHERE name = 'receipt_email';
UPDATE settings SET value = 'contact@pepite.local' WHERE name = 'contact_email';
