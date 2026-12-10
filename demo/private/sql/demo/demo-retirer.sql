-- Pépite : retire toutes les données de démonstration (projets, studios, statistiques, sélections).
-- Supprimez ensuite le dossier public/uploads/demo/ dans le Gestionnaire de fichiers.
SET NAMES utf8mb4;
-- Les fiches, versions, textes, images, favoris, signalements, statistiques et sélections
-- des projets de démonstration sont supprimés en cascade.
DELETE FROM projects WHERE is_demo = 1;
DELETE u FROM users u JOIN studio_profiles sp ON sp.user_id = u.id WHERE sp.is_demo = 1;
