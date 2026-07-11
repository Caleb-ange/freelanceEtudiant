-- Mise à jour pour ajouter la gestion CV + rôle administrateur
USE freelance_etudiant;

ALTER TABLE utilisateurs
MODIFY type_compte ENUM('etudiant', 'entreprise', 'admin') NOT NULL DEFAULT 'etudiant';

ALTER TABLE candidatures
ADD COLUMN IF NOT EXISTS cv_fichier VARCHAR(255) NULL,
ADD COLUMN IF NOT EXISTS cv_nom_original VARCHAR(255) NULL,
ADD COLUMN IF NOT EXISTS cv_taille INT NULL,
ADD COLUMN IF NOT EXISTS cv_type VARCHAR(100) NULL;

-- Compte admin de test
-- Email : admin@test.fr
-- Mot de passe : test123
INSERT INTO utilisateurs (prenom, nom, email, mot_de_passe, telephone, type_compte)
SELECT 'Admin', 'Principal', 'admin@test.fr', '$2y$12$25hD.vXNKSdHFciJJil8hOoj5bKRqoYmN0zTzRHhfE2oQ7QpIWE4m', '0100000000', 'admin'
WHERE NOT EXISTS (SELECT 1 FROM utilisateurs WHERE email = 'admin@test.fr');
