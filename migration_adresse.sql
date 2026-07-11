-- ============================================================
-- Migration : ajout colonne `adresse` dans `entreprises`
-- À exécuter UNE SEULE FOIS dans MySQL Workbench ou en ligne de commande
-- ============================================================

ALTER TABLE `entreprises`
    ADD COLUMN `adresse` VARCHAR(255) DEFAULT NULL AFTER `secteur`;
