-- ============================================================================
-- Projet TDW 2CS-SIL (2026/2027) — Plateforme nationale de suivi et d'aide à
-- la décision pour les projets de coopération et de recherche internationaux
-- Schéma relationnel MySQL — Base : TDW — Interclassement : utf8mb4_bin
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `TDW`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_bin;

USE `TDW`;

SET NAMES utf8mb4 COLLATE utf8mb4_bin;
SET FOREIGN_KEY_CHECKS = 0;

-- Nettoyage ordonné pour réimportation propre via phpMyAdmin
DROP TABLE IF EXISTS `inscriptions`;
DROP TABLE IF EXISTS `projets`;
DROP TABLE IF EXISTS `universites`;
DROP TABLE IF EXISTS `utilisateurs`;
DROP TABLE IF EXISTS `page_publique`;
DROP TABLE IF EXISTS `actualite`;
DROP TABLE IF EXISTS `diapositive`;
DROP TABLE IF EXISTS `menu_navigation`;
DROP TABLE IF EXISTS `document_projet`;
DROP TABLE IF EXISTS `besoin_accompagnement`;
DROP TABLE IF EXISTS `projet_cause_echec`;
DROP TABLE IF EXISTS `retour_externe`;
DROP TABLE IF EXISTS `historique_statut`;
DROP TABLE IF EXISTS `projet_partenaire`;
DROP TABLE IF EXISTS `membre_projet`;
DROP TABLE IF EXISTS `projet`;
DROP TABLE IF EXISTS `partenaire`;
DROP TABLE IF EXISTS `courriel_simulation`;
DROP TABLE IF EXISTS `utilisateur`;
DROP TABLE IF EXISTS `parametre_site`;
DROP TABLE IF EXISTS `type_besoin`;
DROP TABLE IF EXISTS `cause_echec`;
DROP TABLE IF EXISTS `statut_projet`;
DROP TABLE IF EXISTS `appel_projet`;
DROP TABLE IF EXISTS `programme_financement`;
DROP TABLE IF EXISTS `nature_projet`;
DROP TABLE IF EXISTS `portee_projet`;
DROP TABLE IF EXISTS `pays`;
DROP TABLE IF EXISTS `continent`;
DROP TABLE IF EXISTS `domaine_email`;
DROP TABLE IF EXISTS `etablissement`;
DROP TABLE IF EXISTS `wilaya`;
DROP TABLE IF EXISTS `region`;
DROP TABLE IF EXISTS `role`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Référentiels géographiques et institutionnels
-- ----------------------------------------------------------------------------

CREATE TABLE `role` (
    `id_role` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(30) NOT NULL,
    `libelle` VARCHAR(80) NOT NULL,
    `description` VARCHAR(255) NOT NULL,
    PRIMARY KEY (`id_role`),
    UNIQUE KEY `uk_role_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE `region` (
    `id_region` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(20) NOT NULL,
    `nom` VARCHAR(80) NOT NULL,
    PRIMARY KEY (`id_region`),
    UNIQUE KEY `uk_region_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE `wilaya` (
    `id_wilaya` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(5) NOT NULL,
    `nom` VARCHAR(80) NOT NULL,
    `id_region` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`id_wilaya`),
    UNIQUE KEY `uk_wilaya_code` (`code`),
    CONSTRAINT `fk_wilaya_region` FOREIGN KEY (`id_region`) REFERENCES `region` (`id_region`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE `etablissement` (
    `id_etablissement` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nom` VARCHAR(180) NOT NULL,
    `sigle` VARCHAR(30) NOT NULL,
    `type_etab` VARCHAR(60) NOT NULL,
    `id_wilaya` INT UNSIGNED NOT NULL,
    `logo` VARCHAR(255) DEFAULT NULL,
    `site_web` VARCHAR(255) DEFAULT NULL,
    `email_contact` VARCHAR(150) DEFAULT NULL,
    `latitude` DECIMAL(9,6) DEFAULT NULL,
    `longitude` DECIMAL(9,6) DEFAULT NULL,
    `archived_at` DATETIME DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_etablissement`),
    UNIQUE KEY `uk_etablissement_sigle` (`sigle`),
    CONSTRAINT `fk_etablissement_wilaya` FOREIGN KEY (`id_wilaya`) REFERENCES `wilaya` (`id_wilaya`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE `domaine_email` (
    `id_domaine` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `domaine` VARCHAR(120) NOT NULL,
    `type_regle` ENUM('autorise', 'interdit') NOT NULL,
    `id_etablissement` INT UNSIGNED DEFAULT NULL,
    `actif` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_domaine`),
    UNIQUE KEY `uk_domaine_email` (`domaine`),
    CONSTRAINT `fk_domaine_etablissement` FOREIGN KEY (`id_etablissement`) REFERENCES `etablissement` (`id_etablissement`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE `continent` (
    `id_continent` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(15) NOT NULL,
    `nom` VARCHAR(80) NOT NULL,
    PRIMARY KEY (`id_continent`),
    UNIQUE KEY `uk_continent_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE `pays` (
    `id_pays` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code_iso3` CHAR(3) NOT NULL COMMENT 'Correspond à ADM0_A3 dans Natural Earth GeoJSON',
    `code_iso2` CHAR(2) NOT NULL,
    `nom` VARCHAR(100) NOT NULL,
    `id_continent` INT UNSIGNED NOT NULL,
    `latitude` DECIMAL(9,6) NOT NULL,
    `longitude` DECIMAL(9,6) NOT NULL,
    PRIMARY KEY (`id_pays`),
    UNIQUE KEY `uk_pays_iso3` (`code_iso3`),
    CONSTRAINT `fk_pays_continent` FOREIGN KEY (`id_continent`) REFERENCES `continent` (`id_continent`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- ----------------------------------------------------------------------------
-- 2. Classification des projets, programmes, appels et référentiels métier
-- ----------------------------------------------------------------------------

CREATE TABLE `portee_projet` (
    `id_portee` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(30) NOT NULL,
    `libelle` VARCHAR(80) NOT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    `actif` TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`id_portee`),
    UNIQUE KEY `uk_portee_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE `nature_projet` (
    `id_nature` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(30) NOT NULL,
    `libelle` VARCHAR(80) NOT NULL,
    `budget_requis` TINYINT(1) NOT NULL DEFAULT 1,
    `actif` TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`id_nature`),
    UNIQUE KEY `uk_nature_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE `programme_financement` (
    `id_programme` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(40) NOT NULL,
    `nom` VARCHAR(150) NOT NULL,
    `organisme` VARCHAR(150) NOT NULL,
    `id_portee` INT UNSIGNED NOT NULL,
    `budget_requis` TINYINT(1) NOT NULL DEFAULT 1,
    `description` TEXT NOT NULL,
    `archived_at` DATETIME DEFAULT NULL,
    PRIMARY KEY (`id_programme`),
    UNIQUE KEY `uk_programme_code` (`code`),
    CONSTRAINT `fk_programme_portee` FOREIGN KEY (`id_portee`) REFERENCES `portee_projet` (`id_portee`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE `appel_projet` (
    `id_appel` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_programme` INT UNSIGNED NOT NULL,
    `code` VARCHAR(50) NOT NULL,
    `intitule` VARCHAR(200) NOT NULL,
    `annee` SMALLINT UNSIGNED NOT NULL,
    `date_ouverture` DATE NOT NULL,
    `date_cloture` DATE NOT NULL,
    `description` TEXT NOT NULL,
    `archived_at` DATETIME DEFAULT NULL,
    PRIMARY KEY (`id_appel`),
    UNIQUE KEY `uk_appel_code` (`code`),
    CONSTRAINT `fk_appel_programme` FOREIGN KEY (`id_programme`) REFERENCES `programme_financement` (`id_programme`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE `statut_projet` (
    `id_statut` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(35) NOT NULL,
    `libelle` VARCHAR(80) NOT NULL,
    `ordre_pipeline` TINYINT UNSIGNED NOT NULL,
    `verrouille_edition` TINYINT(1) NOT NULL DEFAULT 0,
    `couleur_badge` VARCHAR(25) NOT NULL DEFAULT 'secondary',
    PRIMARY KEY (`id_statut`),
    UNIQUE KEY `uk_statut_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE `cause_echec` (
    `id_cause` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `categorie` ENUM('non_soumission', 'refus', 'les_deux') NOT NULL DEFAULT 'les_deux',
    `code` VARCHAR(40) NOT NULL,
    `libelle` VARCHAR(120) NOT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    PRIMARY KEY (`id_cause`),
    UNIQUE KEY `uk_cause_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE `type_besoin` (
    `id_type_besoin` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(40) NOT NULL,
    `libelle` VARCHAR(120) NOT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    PRIMARY KEY (`id_type_besoin`),
    UNIQUE KEY `uk_type_besoin_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE `parametre_site` (
    `id_parametre` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `cle` VARCHAR(60) NOT NULL,
    `valeur` TEXT NOT NULL,
    `description` VARCHAR(255) NOT NULL,
    PRIMARY KEY (`id_parametre`),
    UNIQUE KEY `uk_parametre_cle` (`cle`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- ----------------------------------------------------------------------------
-- 3. Comptes utilisateurs et boîte d'envoi de démonstration (confirmation 24h)
-- ----------------------------------------------------------------------------

CREATE TABLE `utilisateur` (
    `id_utilisateur` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `login` VARCHAR(60) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `mot_de_passe` VARCHAR(255) NOT NULL,
    `nom` VARCHAR(80) NOT NULL,
    `prenom` VARCHAR(80) NOT NULL,
    `grade` VARCHAR(80) DEFAULT NULL,
    `id_role` INT UNSIGNED NOT NULL,
    `id_etablissement` INT UNSIGNED DEFAULT NULL,
    `email_confirme_le` DATETIME DEFAULT NULL,
    `token_confirmation` VARCHAR(100) DEFAULT NULL,
    `statut_adhesion` ENUM('en_attente', 'approuvee', 'refusee') NOT NULL DEFAULT 'en_attente',
    `approuve_par` INT UNSIGNED DEFAULT NULL,
    `approuve_le` DATETIME DEFAULT NULL,
    `actif` TINYINT(1) NOT NULL DEFAULT 1,
    `archived_at` DATETIME DEFAULT NULL,
    `version_session` INT UNSIGNED NOT NULL DEFAULT 1,
    `photo` VARCHAR(255) DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_utilisateur`),
    UNIQUE KEY `uk_utilisateur_login` (`login`),
    UNIQUE KEY `uk_utilisateur_email` (`email`),
    CONSTRAINT `fk_utilisateur_role` FOREIGN KEY (`id_role`) REFERENCES `role` (`id_role`),
    CONSTRAINT `fk_utilisateur_etablissement` FOREIGN KEY (`id_etablissement`) REFERENCES `etablissement` (`id_etablissement`),
    CONSTRAINT `fk_utilisateur_approbateur` FOREIGN KEY (`approuve_par`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE `courriel_simulation` (
    `id_courriel` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `destinataire` VARCHAR(150) NOT NULL,
    `sujet` VARCHAR(200) NOT NULL,
    `corps_html` TEXT NOT NULL,
    `lien_action` VARCHAR(255) DEFAULT NULL,
    `type_courriel` VARCHAR(40) NOT NULL DEFAULT 'confirmation',
    `lu` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_courriel`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- ----------------------------------------------------------------------------
-- 4. Partenaires internationaux, projets, équipes et cycle de vie
-- ----------------------------------------------------------------------------

CREATE TABLE `partenaire` (
    `id_partenaire` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nom` VARCHAR(180) NOT NULL,
    `nom_normalise` VARCHAR(180) NOT NULL COMMENT 'Nom minuscule normalisé pour éviter les doublons sous utf8mb4_bin',
    `id_pays` INT UNSIGNED NOT NULL,
    `ville` VARCHAR(100) NOT NULL,
    `etablissement_associe` VARCHAR(180) DEFAULT NULL,
    `type_partenaire` VARCHAR(60) NOT NULL DEFAULT 'Université',
    `site_web` VARCHAR(255) DEFAULT NULL,
    `logo` VARCHAR(255) DEFAULT NULL,
    `latitude` DECIMAL(9,6) DEFAULT NULL,
    `longitude` DECIMAL(9,6) DEFAULT NULL,
    `archived_at` DATETIME DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_partenaire`),
    UNIQUE KEY `uk_partenaire_dedup` (`nom_normalise`, `id_pays`),
    CONSTRAINT `fk_partenaire_pays` FOREIGN KEY (`id_pays`) REFERENCES `pays` (`id_pays`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE `projet` (
    `id_projet` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code_interne` VARCHAR(40) NOT NULL,
    `titre` VARCHAR(240) NOT NULL,
    `acronyme` VARCHAR(40) DEFAULT NULL,
    `resume` TEXT DEFAULT NULL,
    `id_portee` INT UNSIGNED NOT NULL,
    `id_nature` INT UNSIGNED NOT NULL,
    `id_programme` INT UNSIGNED DEFAULT NULL,
    `id_appel` INT UNSIGNED DEFAULT NULL,
    `id_etablissement` INT UNSIGNED NOT NULL,
    `id_porteur` INT UNSIGNED NOT NULL,
    `id_statut` INT UNSIGNED NOT NULL,
    `est_confidentiel` TINYINT(1) NOT NULL DEFAULT 0,
    `officiellement_assigne` TINYINT(1) NOT NULL DEFAULT 1,
    `assigne_par` INT UNSIGNED DEFAULT NULL,
    `assigne_le` DATETIME DEFAULT NULL,
    `mode_declaration` ENUM('intention', 'direct_projet', 'direct_soumission') NOT NULL DEFAULT 'intention',
    `budget_estime` DECIMAL(15,2) DEFAULT NULL,
    `devise` VARCHAR(10) NOT NULL DEFAULT 'DZD',
    `date_intention` DATE DEFAULT NULL,
    `date_soumission` DATE DEFAULT NULL,
    `date_decision_attendue` DATE DEFAULT NULL,
    `date_decision` DATE DEFAULT NULL,
    `date_debut` DATE DEFAULT NULL,
    `date_fin` DATE DEFAULT NULL,
    `archived_at` DATETIME DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_projet`),
    UNIQUE KEY `uk_projet_code` (`code_interne`),
    CONSTRAINT `fk_projet_portee` FOREIGN KEY (`id_portee`) REFERENCES `portee_projet` (`id_portee`),
    CONSTRAINT `fk_projet_nature` FOREIGN KEY (`id_nature`) REFERENCES `nature_projet` (`id_nature`),
    CONSTRAINT `fk_projet_programme` FOREIGN KEY (`id_programme`) REFERENCES `programme_financement` (`id_programme`),
    CONSTRAINT `fk_projet_appel` FOREIGN KEY (`id_appel`) REFERENCES `appel_projet` (`id_appel`),
    CONSTRAINT `fk_projet_etablissement` FOREIGN KEY (`id_etablissement`) REFERENCES `etablissement` (`id_etablissement`),
    CONSTRAINT `fk_projet_porteur` FOREIGN KEY (`id_porteur`) REFERENCES `utilisateur` (`id_utilisateur`),
    CONSTRAINT `fk_projet_statut` FOREIGN KEY (`id_statut`) REFERENCES `statut_projet` (`id_statut`),
    CONSTRAINT `fk_projet_assignateur` FOREIGN KEY (`assigne_par`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE `membre_projet` (
    `id_membre` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_projet` INT UNSIGNED NOT NULL,
    `id_utilisateur` INT UNSIGNED DEFAULT NULL,
    `nom_complet` VARCHAR(140) NOT NULL,
    `grade` VARCHAR(80) NOT NULL,
    `role_projet` VARCHAR(80) NOT NULL,
    `etablissement_origine` VARCHAR(120) NOT NULL,
    `ordre_affichage` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `archived_at` DATETIME DEFAULT NULL,
    PRIMARY KEY (`id_membre`),
    CONSTRAINT `fk_membre_projet` FOREIGN KEY (`id_projet`) REFERENCES `projet` (`id_projet`),
    CONSTRAINT `fk_membre_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE `projet_partenaire` (
    `id_projet` INT UNSIGNED NOT NULL,
    `id_partenaire` INT UNSIGNED NOT NULL,
    `role_partenaire` VARCHAR(80) NOT NULL DEFAULT 'Partenaire scientifique',
    `date_ajout` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `archived_at` DATETIME DEFAULT NULL,
    PRIMARY KEY (`id_projet`, `id_partenaire`),
    CONSTRAINT `fk_pp_projet` FOREIGN KEY (`id_projet`) REFERENCES `projet` (`id_projet`),
    CONSTRAINT `fk_pp_partenaire` FOREIGN KEY (`id_partenaire`) REFERENCES `partenaire` (`id_partenaire`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE `historique_statut` (
    `id_historique` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_projet` INT UNSIGNED NOT NULL,
    `id_ancien_statut` INT UNSIGNED DEFAULT NULL,
    `id_nouveau_statut` INT UNSIGNED NOT NULL,
    `id_auteur` INT UNSIGNED NOT NULL,
    `commentaire` TEXT DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `lu_porteur_le` DATETIME DEFAULT NULL,
    `masque_porteur_le` DATETIME DEFAULT NULL,
    PRIMARY KEY (`id_historique`),
    CONSTRAINT `fk_hist_projet` FOREIGN KEY (`id_projet`) REFERENCES `projet` (`id_projet`),
    CONSTRAINT `fk_hist_ancien` FOREIGN KEY (`id_ancien_statut`) REFERENCES `statut_projet` (`id_statut`),
    CONSTRAINT `fk_hist_nouveau` FOREIGN KEY (`id_nouveau_statut`) REFERENCES `statut_projet` (`id_statut`),
    CONSTRAINT `fk_hist_auteur` FOREIGN KEY (`id_auteur`) REFERENCES `utilisateur` (`id_utilisateur`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE `retour_externe` (
    `id_retour` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_projet` INT UNSIGNED NOT NULL,
    `decision` ENUM('acceptation', 'revision', 'refus') NOT NULL,
    `organisme_externe` VARCHAR(150) NOT NULL,
    `date_retour` DATE NOT NULL,
    `motif_refus` TEXT DEFAULT NULL,
    `commentaires_evaluateurs` TEXT DEFAULT NULL,
    `recommandations` TEXT DEFAULT NULL,
    `saisi_par` INT UNSIGNED NOT NULL,
    `saisi_par_relais_gestionnaire` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_retour`),
    CONSTRAINT `fk_retour_projet` FOREIGN KEY (`id_projet`) REFERENCES `projet` (`id_projet`),
    CONSTRAINT `fk_retour_auteur` FOREIGN KEY (`saisi_par`) REFERENCES `utilisateur` (`id_utilisateur`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE `projet_cause_echec` (
    `id_projet_cause` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_projet` INT UNSIGNED NOT NULL,
    `id_cause` INT UNSIGNED NOT NULL,
    `type_echec` ENUM('abandon', 'non_soumission', 'refus') NOT NULL,
    `precision_motif` TEXT DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_projet_cause`),
    CONSTRAINT `fk_pce_projet` FOREIGN KEY (`id_projet`) REFERENCES `projet` (`id_projet`),
    CONSTRAINT `fk_pce_cause` FOREIGN KEY (`id_cause`) REFERENCES `cause_echec` (`id_cause`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE `besoin_accompagnement` (
    `id_besoin` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_projet` INT UNSIGNED NOT NULL,
    `id_type_besoin` INT UNSIGNED NOT NULL,
    `description` TEXT NOT NULL,
    `priorite` ENUM('normale', 'haute') NOT NULL DEFAULT 'normale',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_besoin`),
    CONSTRAINT `fk_besoin_projet` FOREIGN KEY (`id_projet`) REFERENCES `projet` (`id_projet`),
    CONSTRAINT `fk_besoin_type` FOREIGN KEY (`id_type_besoin`) REFERENCES `type_besoin` (`id_type_besoin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE `document_projet` (
    `id_document` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_projet` INT UNSIGNED NOT NULL,
    `nom_original` VARCHAR(180) NOT NULL,
    `nom_stocke` VARCHAR(180) NOT NULL,
    `chemin` VARCHAR(255) NOT NULL,
    `type_document` VARCHAR(60) NOT NULL DEFAULT 'canevas',
    `mime_type` VARCHAR(100) NOT NULL,
    `taille_octets` INT UNSIGNED NOT NULL,
    `uploaded_by` INT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_document`),
    CONSTRAINT `fk_doc_projet` FOREIGN KEY (`id_projet`) REFERENCES `projet` (`id_projet`),
    CONSTRAINT `fk_doc_auteur` FOREIGN KEY (`uploaded_by`) REFERENCES `utilisateur` (`id_utilisateur`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- ----------------------------------------------------------------------------
-- 5. Contenu public 100 % dynamique (Menu, Diaporama, Actualités)
-- ----------------------------------------------------------------------------

CREATE TABLE `menu_navigation` (
    `id_menu` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_parent` INT UNSIGNED DEFAULT NULL,
    `titre` VARCHAR(80) NOT NULL,
    `url` VARCHAR(255) NOT NULL,
    `ordre` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `espace` VARCHAR(30) NOT NULL DEFAULT 'public',
    `actif` TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`id_menu`),
    CONSTRAINT `fk_menu_parent` FOREIGN KEY (`id_parent`) REFERENCES `menu_navigation` (`id_menu`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE `diapositive` (
    `id_diapo` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `titre` VARCHAR(160) NOT NULL,
    `sous_titre` VARCHAR(255) DEFAULT NULL,
    `chemin_image` VARCHAR(255) NOT NULL,
    `lien_cible` VARCHAR(255) DEFAULT NULL,
    `ordre` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `actif` TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`id_diapo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE `page_publique` (
    `id_page` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `titre` VARCHAR(200) NOT NULL,
    `contenu` TEXT NOT NULL,
    `chemin_image` VARCHAR(255) NOT NULL DEFAULT '',
    `ordre` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `publie` TINYINT(1) NOT NULL DEFAULT 0,
    `archived_at` DATETIME DEFAULT NULL,
    PRIMARY KEY (`id_page`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE `actualite` (
    `id_actualite` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `titre` VARCHAR(200) NOT NULL,
    `resume` VARCHAR(300) NOT NULL,
    `contenu` TEXT NOT NULL,
    `chemin_image` VARCHAR(255) NOT NULL,
    `date_publication` DATE NOT NULL,
    `publie` TINYINT(1) NOT NULL DEFAULT 1,
    `archived_at` DATETIME DEFAULT NULL,
    PRIMARY KEY (`id_actualite`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE IF NOT EXISTS `journal_audit` (
    `id_audit` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_utilisateur` INT UNSIGNED DEFAULT NULL,
    `action` VARCHAR(60) NOT NULL,
    `description` VARCHAR(255) NOT NULL,
    `cible_type` VARCHAR(40) DEFAULT NULL,
    `cible_id` INT UNSIGNED DEFAULT NULL,
    `adresse_ip` VARCHAR(45) NOT NULL DEFAULT '',
    `agent` VARCHAR(255) NOT NULL DEFAULT '',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_audit`),
    KEY `idx_audit_date` (`created_at`),
    KEY `idx_audit_action` (`action`),
    CONSTRAINT `fk_audit_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE IF NOT EXISTS `message_contact` (
    `id_message` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nom` VARCHAR(120) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `sujet` VARCHAR(180) NOT NULL,
    `message` TEXT NOT NULL,
    `lu` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_message`),
    KEY `idx_message_date` (`created_at`),
    KEY `idx_message_lu` (`lu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
