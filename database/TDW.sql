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

-- ============================================================================
-- Projet TDW 2CS-SIL (2026/2027) — Données initiales significatives (>= 3 lignes/table)
-- Contexte algérien réaliste : MESRS, ESI, ESTIN, USTHB, UFMC1, Oran 1, Ouargla
-- Comptes obligatoires : admin/admin et user/user + 3 gestionnaires + ministère
-- ============================================================================

USE `TDW`;
SET NAMES utf8mb4 COLLATE utf8mb4_bin;

-- 1. Rôles (4 occurrences)
INSERT INTO `role` (`id_role`, `code`, `libelle`, `description`) VALUES
(1, 'admin', 'Administrateur national', 'Gestion des référentiels, des comptes établissements, des domaines institutionnels et du contenu dynamique'),
(2, 'ministere', 'Responsable ministériel', 'Consultation consolidée nationale, tableaux de bord, analyse des échecs et cartographie des partenariats'),
(3, 'gestionnaire', 'Gestionnaire d''établissement', 'Validation des chercheurs de l''établissement, suivi du cycle de vie et relais de saisie après échéance'),
(4, 'porteur', 'Porteur de projet (Chercheur)', 'Déclaration d''intentions et de projets, soumission, saisie des retours externes et archivage personnel');

-- 2. Régions universitaires algériennes (4 occurrences)
INSERT INTO `region` (`id_region`, `code`, `nom`) VALUES
(1, 'CENTRE', 'Région Centre'),
(2, 'EST', 'Région Est'),
(3, 'OUEST', 'Région Ouest'),
(4, 'SUD', 'Région Sud');

-- 3. Wilayas (6 occurrences)
INSERT INTO `wilaya` (`id_wilaya`, `code`, `nom`, `id_region`) VALUES
(1, '16', 'Alger', 1),
(2, '06', 'Béjaïa', 2),
(3, '25', 'Constantine', 2),
(4, '31', 'Oran', 3),
(5, '13', 'Tlemcen', 3),
(6, '30', 'Ouargla', 4);

-- 4. Établissements universitaires algériens (5 occurrences)
INSERT INTO `etablissement` (`id_etablissement`, `nom`, `sigle`, `type_etab`, `id_wilaya`, `logo`, `site_web`, `email_contact`, `latitude`, `longitude`) VALUES
(1, 'École Nationale Supérieure d''Informatique', 'ESI', 'École Supérieure', 1, 'uploads/demo/logo_esi.svg', 'https://www.esi.dz', 'relex@esi.dz', 36.705030, 3.173915),
(2, 'École Supérieure en Sciences et Technologies de l''Informatique et du Numérique', 'ESTIN', 'École Supérieure', 2, 'uploads/demo/logo_estin.svg', 'https://www.estin.dz', 'cooperation@estin.dz', 36.663410, 4.912540),
(3, 'Université des Sciences et de la Technologie Houari Boumediene', 'USTHB', 'Université', 1, 'uploads/demo/logo_usthb.svg', 'https://www.usthb.dz', 'vr-relex@usthb.dz', 36.711850, 3.180510),
(4, 'Université Frères Mentouri Constantine 1', 'UFMC1', 'Université', 3, 'uploads/demo/logo_uc1.svg', 'https://www.umc.edu.dz', 'relex@umc.edu.dz', 36.340830, 6.620000),
(5, 'Université Oran 1 Ahmed Ben Bella', 'UOA1', 'Université', 4, 'uploads/demo/logo_uo1.svg', 'https://www.univ-oran1.dz', 'cooperation@univ-oran1.dz', 35.676110, -0.641670);

-- 5. Règles de domaines d'adresses électroniques (13 occurrences)
INSERT INTO `domaine_email` (`id_domaine`, `domaine`, `type_regle`, `id_etablissement`, `actif`) VALUES
(1, 'gmail.com', 'interdit', NULL, 1),
(2, 'yahoo.com', 'interdit', NULL, 1),
(3, 'yahoo.fr', 'interdit', NULL, 1),
(4, 'outlook.com', 'interdit', NULL, 1),
(5, 'hotmail.com', 'interdit', NULL, 1),
(6, 'live.com', 'interdit', NULL, 1),
(7, 'icloud.com', 'interdit', NULL, 1),
(8, 'esi.dz', 'autorise', 1, 1),
(9, 'estin.dz', 'autorise', 2, 1),
(10, 'usthb.dz', 'autorise', 3, 1),
(11, 'umc.edu.dz', 'autorise', 4, 1),
(12, 'univ-oran1.dz', 'autorise', 5, 1),
(13, 'mesrs.dz', 'autorise', NULL, 1);

-- 6. Continents (5 occurrences)
INSERT INTO `continent` (`id_continent`, `code`, `nom`) VALUES
(1, 'EUR', 'Europe'),
(2, 'AFR', 'Afrique'),
(3, 'ASI', 'Asie'),
(4, 'AMN', 'Amérique du Nord'),
(5, 'AMS', 'Amérique du Sud');

-- 7. Pays partenaires (8 occurrences — code_iso3 aligné sur ADM0_A3 Natural Earth)
INSERT INTO `pays` (`id_pays`, `code_iso3`, `code_iso2`, `nom`, `id_continent`, `latitude`, `longitude`) VALUES
(1, 'SWE', 'SE', 'Suède', 1, 60.128161, 18.643501),
(2, 'FRA', 'FR', 'France', 1, 46.227638, 2.213749),
(3, 'ESP', 'ES', 'Espagne', 1, 40.463667, -3.749220),
(4, 'DEU', 'DE', 'Allemagne', 1, 51.165691, 10.451526),
(5, 'ITA', 'IT', 'Italie', 1, 41.871940, 12.567380),
(6, 'TUN', 'TN', 'Tunisie', 2, 33.886917, 9.537499),
(7, 'CAN', 'CA', 'Canada', 4, 56.130366, -106.346771),
(8, 'JPN', 'JP', 'Japon', 3, 36.204824, 138.252924);

-- 8. Portées de projet — axe 1 géré par l'administrateur (3 occurrences)
INSERT INTO `portee_projet` (`id_portee`, `code`, `libelle`, `description`, `actif`) VALUES
(1, 'nationale', 'Nationale', 'Projets financés par les programmes nationaux de recherche (PNR, PRFU/CNEPRU)', 1),
(2, 'internationale', 'Internationale', 'Consortiums multilatéraux internationaux (Horizon Europe, Erasmus+ CBHE, PRIMA)', 1),
(3, 'bilaterale', 'Bilatérale', 'Programmes de coopération bilatérale inter-gouvernementale (PHC Tassili, accords bilatéraux)', 1);

-- 9. Natures de projet — axe 2 géré par l'administrateur, choix unique par projet (5 occurrences)
INSERT INTO `nature_projet` (`id_nature`, `code`, `libelle`, `budget_requis`, `actif`) VALUES
(1, 'recherche', 'Recherche', 1, 1),
(2, 'conception', 'Conception', 1, 1),
(3, 'cooperation', 'Coopération internationale', 1, 1),
(4, 'mobilite', 'Mobilité (dont ECM)', 0, 1),
(5, 'formation', 'Formation', 1, 1);

-- 10. Programmes de financement (6 occurrences)
INSERT INTO `programme_financement` (`id_programme`, `code`, `nom`, `organisme`, `id_portee`, `budget_requis`, `description`) VALUES
(1, 'HORIZON-EU', 'Horizon Europe', 'Commission européenne / Conseil européen de la recherche', 2, 1, 'Programme-cadre de l''Union européenne pour la recherche et l''innovation technologique.'),
(2, 'ERASMUS-CBHE', 'Erasmus+ CBHE', 'Agence exécutive européenne pour l''éducation et la culture (EACEA)', 2, 1, 'Renforcement des capacités dans l''enseignement supérieur et modernisation pédagogique.'),
(3, 'ERASMUS-ECM', 'Erasmus+ Mobilité Internationale de Crédits (ECM)', 'Commission européenne — Agences nationales Erasmus+', 2, 0, 'Mobilité académique d''étudiants, doctorants et enseignants-chercheurs (budget géré par bourses forfaitaires).'),
(4, 'PRIMA-MED', 'PRIMA Méditerranée', 'Fondation PRIMA (Partenariat Euro-Méditerranéen)', 2, 1, 'Recherche appliquée sur la gestion de l''eau, l''agriculture résiliente et les chaînes agroalimentaires.'),
(5, 'PHC-TASSILI', 'Partenariat Hubert Curien (PHC) Tassili', 'MESRS Algérie & MEAE / MESR France', 3, 1, 'Coopération scientifique bilatérale algéro-française soutenant la formation doctorale conjointe.'),
(6, 'PNR-DZ', 'Programme National de Recherche (PNR)', 'DGRSDT — Ministère de l''Enseignement Supérieur et de la Recherche Scientifique', 1, 1, 'Projets nationaux prioritaires alignés sur la sécurité énergétique, alimentaire et la santé du citoyen.');

-- 11. Appels à projets — appels ouverts en 2027 + appels clos antérieurs (6 occurrences)
INSERT INTO `appel_projet` (`id_appel`, `id_programme`, `code`, `intitule`, `annee`, `date_ouverture`, `date_cloture`, `description`) VALUES
(1, 1, 'HE-2027-CL4-AI', 'Horizon Europe Cluster 4 — Intelligence artificielle sobre et systèmes sûrs', 2027, '2026-10-15', '2027-03-20', 'Appel ouvert aux consortiums euro-méditerranéens sur l''IA explicable, la cybersécurité et le calcul distribué.'),
(2, 4, 'PRIMA-2027-SEC2-EAU', 'PRIMA Section 2 — Gestion intelligente du stress hydrique en zone semi-aride', 2027, '2026-11-01', '2027-02-28', 'Projets conjoints impliquant au moins trois pays riverains de la Méditerranée.'),
(3, 3, 'ERAS-ECM-2027-NORD', 'Erasmus+ ICM 2027 — Mobilité académique Algérie – Pays Nordiques', 2027, '2026-11-15', '2027-04-10', 'Échanges de chercheurs et doctorants avec les universités partenaires suédoises et européennes.'),
(4, 6, 'PNR-2027-NUM-SANTE', 'PNR 4ème Édition — Numérique pour le diagnostic hospitalier', 2027, '2026-12-01', '2027-03-31', 'Appel national destiné aux laboratoires universitaires algériens associés au secteur hospitalier.'),
(5, 2, 'CBHE-2025-CURRICULA', 'Erasmus+ CBHE 2025 — Gouvernance numérique et cursus ingénieurs', 2025, '2024-11-10', '2025-02-15', 'Appel clos de la campagne 2025 portant sur la transformation numérique des établissements.'),
(6, 5, 'TASSILI-2026-IA', 'PHC Tassili Campagne 2026 — Modélisation et sciences des données', 2026, '2025-09-01', '2025-11-30', 'Appel bilatéral clos pour les projets démarrant en 2026.');

-- 12. Statuts du cycle de vie des projets (9 occurrences)
INSERT INTO `statut_projet` (`id_statut`, `code`, `libelle`, `ordre_pipeline`, `verrouille_edition`, `couleur_badge`) VALUES
(1, 'intention', 'Intention de soumettre', 1, 0, 'slate'),
(2, 'brouillon', 'Brouillon (Draft)', 2, 0, 'amber'),
(3, 'preparation', 'En préparation', 3, 0, 'blue'),
(4, 'soumis', 'Soumis', 4, 1, 'indigo'),
(5, 'evaluation', 'En évaluation externe', 5, 1, 'purple'),
(6, 'revision_demandee', 'Révision demandée', 6, 0, 'ochre'),
(7, 'accepte', 'Accepté', 7, 1, 'emerald'),
(8, 'refuse', 'Refusé', 8, 1, 'crimson'),
(9, 'abandonne', 'Abandonné / Non soumis', 9, 1, 'muted');

-- 13. Causes structurées d'échec, d'abandon et de refus (6 occurrences)
INSERT INTO `cause_echec` (`id_cause`, `categorie`, `code`, `libelle`, `description`) VALUES
(1, 'les_deux', 'eligibilite', 'Critères d''éligibilité non satisfaits', 'Taille minimale du consortium ou statut administratif d''un partenaire non conforme au règlement.'),
(2, 'non_soumission', 'manque_partenaires', 'Manque de partenaires internationaux', 'Impossibilité de consolider à temps les lettres d''engagement des partenaires étrangers requis.'),
(3, 'non_soumission', 'delais', 'Contraintes de délais de préparation', 'Calendrier de soumission trop court pour finaliser les annexes techniques et administratives.'),
(4, 'les_deux', 'budget', 'Inadéquation du montage budgétaire', 'Ventilation financière hors plafonds éligibles ou cofinancement insuffisant.'),
(5, 'refus', 'qualite_scientifique', 'Maturité ou impact scientifique jugé insuffisant', 'État de l''art ou méthodologie expérimentale nécessitant un approfondissement.'),
(6, 'refus', 'criteres_evaluation', 'Score sous le seuil sur les critères d''impact et gouvernance', 'Plan de dissémination ou gouvernance du consortium noté en deçà du seuil de financement.');

-- 14. Types de besoins d'accompagnement exprimés par les porteurs (4 occurrences)
INSERT INTO `type_besoin` (`id_type_besoin`, `code`, `libelle`, `description`) VALUES
(1, 'recherche_partenaires', 'Identification de partenaires internationaux', 'Mise en relation avec des universités étrangères actives sur la thématique ciblée.'),
(2, 'montage_budget', 'Aide au chiffrage et règles financières', 'Vérification des coûts éligibles selon le barème du bailleur international.'),
(3, 'redaction_dossier', 'Relecture scientifique et structuration du canevas', 'Appui méthodologique pour aligner la proposition sur la grille des évaluateurs.'),
(4, 'propriete_intellectuelle', 'Protection de l''idée et accord de confidentialité', 'Sécurisation juridique d''une idée innovante avant partage avec le consortium.');

-- 15. Paramètres dynamiques du site public et des délais (8 occurrences)
INSERT INTO `parametre_site` (`id_parametre`, `cle`, `valeur`, `description`) VALUES
(1, 'titre_site', 'Plateforme Nationale de Suivi des Projets Universitaires', 'Titre principal affiché dans l''en-tête public'),
(2, 'sous_titre_site', 'Coopération internationale, recherche scientifique et aide à la décision ministérielle', 'Sous-titre institutionnel'),
(3, 'description_site', 'Portail national du Ministère de l''Enseignement Supérieur et de la Recherche Scientifique permettant aux chercheurs et aux établissements algériens de préparer, classifier et suivre leurs projets de recherche et de coopération internationale, tout en offrant un pilotage consolidé par la donnée.', 'Texte descriptif de la page d''accueil'),
(4, 'email_contact', 'cooperation-scientifique@mesrs.dz', 'Adresse électronique du lien de contact en pied de page'),
(5, 'telephone_contact', '+213 (0) 23 23 80 00', 'Standard de la Direction de la Coopération et des Échanges Universitaires'),
(6, 'video_accueil', 'uploads/demo/presentation_plateforme.mp4', 'Chemin de la vidéo HTML5 présentée sur la page d''accueil'),
(7, 'poster_video_accueil', 'uploads/demo/poster_video.svg', 'Image d''aperçu de la vidéo d''accueil'),
(8, 'delai_confirmation_heures', '24', 'Délai en heures accordé pour confirmer l''adresse électronique institutionnelle'),
(9, 'delai_retour_jours', '30', 'Délai en jours accordé au porteur pour consigner le retour externe avant relais du gestionnaire');

-- 16. Comptes utilisateurs (9 occurrences)
-- Mots de passe de démonstration :
--   admin      -> admin
--   user       -> user
--   gest_esi   -> esi2027
--   gest_estin -> estin2027
--   gest_usthb -> usthb2027
--   ministere  -> ministere2027
--   k_benali / s_mansouri / n_meziane -> chercheur2027
INSERT INTO `utilisateur` (`id_utilisateur`, `login`, `email`, `mot_de_passe`, `nom`, `prenom`, `grade`, `id_role`, `id_etablissement`, `email_confirme_le`, `token_confirmation`, `statut_adhesion`, `approuve_par`, `approuve_le`, `actif`, `created_at`) VALUES
(1, 'admin', 'admin@mesrs.dz', '$2y$10$gIs.pN6rMb321Tm16QVnVu./awA6Onl7TypR//Td0R1XZqHZh0usa', 'Boudiaf', 'Karim', 'Administrateur Système', 1, NULL, '2026-10-01 09:00:00', NULL, 'approuvee', NULL, '2026-10-01 09:00:00', 1, '2026-10-01 09:00:00'),
(2, 'ministere', 'pilotage@mesrs.dz', '$2y$10$F7y.KHQtwa3GFzJxiSpTl.ozm4WukqTN04r991JPWbK7arcm7kcR.', 'Zerhouni', 'Nadia', 'Directrice Centrale', 2, NULL, '2026-10-01 09:15:00', NULL, 'approuvee', 1, '2026-10-01 09:15:00', 1, '2026-10-01 09:15:00'),
(3, 'gest_esi', 'gest_relex@esi.dz', '$2y$10$oRokAzNGTw5Lxv5YmgwZSuTbKHSuVtWGL1QGDlLT9iOZ/d0fxN.Ny', 'Khelifi', 'Mourad', 'Professeur', 3, 1, '2026-10-02 10:00:00', NULL, 'approuvee', 1, '2026-10-02 10:00:00', 1, '2026-10-02 10:00:00'),
(4, 'gest_estin', 'gest_relex@estin.dz', '$2y$10$4v2fTF.wxP2lr6qBm5NgCunXzC8lY1b8N36WkSYypzs1CMeBsE5na', 'Ait-Ali', 'Samira', 'Maître de Conférences A', 3, 2, '2026-10-02 10:15:00', NULL, 'approuvee', 1, '2026-10-02 10:15:00', 1, '2026-10-02 10:15:00'),
(5, 'gest_usthb', 'gest_relex@usthb.dz', '$2y$10$92NBMtHNdYTRNWgc830HE.YsObhQAnrvCDvBlLuV7bXbPe.MT35wO', 'Hadjadj', 'Rachid', 'Professeur', 3, 3, '2026-10-02 10:30:00', NULL, 'approuvee', 1, '2026-10-02 10:30:00', 1, '2026-10-02 10:30:00'),
(6, 'user', 'a_merabet@esi.dz', '$2y$10$CVoHNdj0H5wde6vFg2Hd4e8B7sFr1DYrbS92NuvJjDsIG/sj86iMy', 'Merabet', 'Amine', 'Professeur', 4, 1, '2026-10-05 11:00:00', NULL, 'approuvee', 3, '2026-10-05 14:00:00', 1, '2026-10-05 10:45:00'),
(7, 'k_benali', 'k_benali@estin.dz', '$2y$10$i3wfzo1s3nqgYinnKHiZa.hU8E2G4ZyRJVb1GVl/tunJcPgHWBgLm', 'Benali', 'Kenza', 'Maître de Conférences A', 4, 2, '2026-10-08 09:30:00', NULL, 'approuvee', 4, '2026-10-08 15:20:00', 1, '2026-10-08 09:10:00'),
(8, 's_mansouri', 's_mansouri@usthb.dz', '$2y$10$i3wfzo1s3nqgYinnKHiZa.hU8E2G4ZyRJVb1GVl/tunJcPgHWBgLm', 'Mansouri', 'Sofiane', 'Professeur', 4, 3, '2026-10-10 10:00:00', NULL, 'approuvee', 5, '2026-10-10 16:00:00', 1, '2026-10-10 09:40:00'),
(9, 'n_meziane', 'n_meziane@esi.dz', '$2y$10$i3wfzo1s3nqgYinnKHiZa.hU8E2G4ZyRJVb1GVl/tunJcPgHWBgLm', 'Meziane', 'Nassim', 'Maître de Conférences B', 4, 1, '2026-12-24 14:10:00', NULL, 'en_attente', NULL, NULL, 1, '2026-12-24 14:00:00');

-- 17. Boîte de courriels simulés pour démonstration locale sans serveur SMTP externe (3 occurrences)
INSERT INTO `courriel_simulation` (`id_courriel`, `destinataire`, `sujet`, `corps_html`, `lien_action`, `type_courriel`, `lu`, `created_at`) VALUES
(1, 'gest_relex@esi.dz', 'Transmission ministérielle du compte gestionnaire — ESI Alger', '<p>Le Ministère de l''Enseignement Supérieur a activé l''accès gestionnaire de l''École Nationale Supérieure d''Informatique (identifiant : <strong>gest_esi</strong>).</p>', 'index.php?c=auth&a=login', 'transmission_compte', 1, '2026-10-02 10:01:00'),
(2, 'n_meziane@esi.dz', 'Adresse électronique confirmée — Adhésion ESI en attente de validation', '<p>Votre adresse institutionnelle <strong>n_meziane@esi.dz</strong> a bien été confirmée dans le délai de 24 heures. Votre rattachement à l''ESI est en attente d''approbation par le gestionnaire.</p>', 'index.php?c=auth&a=login', 'confirmation', 1, '2026-12-24 14:10:00'),
(3, 'gest_relex@esi.dz', 'Nouvelle demande d''adhésion chercheur à approuver — Dr Nassim Meziane', '<p>Le chercheur <strong>Nassim Meziane</strong> (n_meziane@esi.dz) a confirmé son adresse institutionnelle et sollicite son rattachement à l''ESI.</p>', 'index.php?c=auth&a=adhesions', 'approbation_requise', 0, '2026-12-24 14:11:00');

-- 18. Partenaires internationaux (10 occurrences avec logos ronds dédiés à la vitrine interactive)
INSERT INTO `partenaire` (`id_partenaire`, `nom`, `nom_normalise`, `id_pays`, `ville`, `etablissement_associe`, `type_partenaire`, `site_web`, `logo`, `latitude`, `longitude`) VALUES
(1, 'KTH Royal Institute of Technology', 'kth royal institute of technology', 1, 'Stockholm', 'School of Electrical Engineering and Computer Science', 'Université', 'https://www.kth.se', 'uploads/demo/partner-kth.svg', 59.349809, 18.070257),
(2, 'Lund University', 'lund university', 1, 'Lund', 'Faculty of Engineering (LTH)', 'Université', 'https://www.lu.se', 'uploads/demo/partner-lund.svg', 55.711948, 13.203493),
(3, 'Sorbonne Université', 'sorbonne université', 2, 'Paris', 'LIP6 — Laboratoire d''Informatique de Paris 6', 'Université', 'https://www.sorbonne-universite.fr', 'uploads/demo/partner-sorbonne.svg', 48.846910, 2.356090),
(4, 'Universitat Politècnica de Catalunya', 'universitat politècnica de catalunya', 3, 'Barcelone', 'Barcelona Supercomputing Center Consortium', 'Université', 'https://www.upc.edu', 'uploads/demo/partner-upc.svg', 41.388960, 2.113090),
(5, 'Technical University of Munich', 'technical university of munich', 4, 'Munich', 'TUM School of Computation, Information and Technology', 'Université', 'https://www.tum.de', 'uploads/demo/partner-tum.svg', 48.149660, 11.567790),
(6, 'Université de Tunis El Manar', 'université de tunis el manar', 6, 'Tunis', 'École Nationale d''Ingénieurs de Tunis (ENIT)', 'Université', 'https://www.utm.rnu.tn', 'uploads/demo/partner-utm.svg', 36.831110, 10.147220),
(7, 'Politecnico di Milano', 'politecnico di milano', 5, 'Milan', 'Dipartimento di Elettronica, Informazione e Bioingegneria', 'Université', 'https://www.polimi.it', 'uploads/demo/partner-polimi.svg', 45.478100, 9.227250),
(8, 'Université de Montréal', 'université de montréal', 7, 'Montréal', 'Mila — Institut québécois d''intelligence artificielle', 'Université', 'https://www.umontreal.ca', 'uploads/demo/partner-udem.svg', 45.504800, -73.613200),
(9, 'The University of Tokyo', 'the university of tokyo', 8, 'Tokyo', 'Graduate School of Information Science and Technology', 'Université', 'https://www.u-tokyo.ac.jp', 'uploads/demo/partner-utokyo.svg', 35.712678, 139.761989),
(10, 'Centre National de la Recherche Scientifique', 'centre national de la recherche scientifique', 2, 'Paris', 'INS2I — Institut des sciences de l''information', 'Organisme de recherche', 'https://www.cnrs.fr', 'uploads/demo/partner-cnrs.svg', 48.847600, 2.264300);

-- 19. Projets universitaires (7 occurrences couvrant tout le cycle de vie + projet confidentiel + mobilité ECM)
INSERT INTO `projet` (`id_projet`, `code_interne`, `titre`, `acronyme`, `resume`, `id_portee`, `id_nature`, `id_programme`, `id_appel`, `id_etablissement`, `id_porteur`, `id_statut`, `est_confidentiel`, `officiellement_assigne`, `assigne_par`, `assigne_le`, `mode_declaration`, `budget_estime`, `devise`, `date_intention`, `date_soumission`, `date_decision_attendue`, `date_decision`, `date_debut`, `date_fin`) VALUES
(1, 'PRJ-2027-ESI-01', 'Intelligence artificielle fédérée explicable pour le dépistage précoce en imagerie hospitalière', 'FedMed-AI', 'Consortium algéro-suédois développant des modèles d''apprentissage fédéré préservant la confidentialité des données cliniques entre CHU algériens et hôpitaux universitaires européens.', 2, 1, 1, 1, 1, 6, 4, 0, 1, 3, '2026-10-20 10:00:00', 'intention', 24500000.00, 'DZD', '2026-10-18', '2026-12-15', '2027-02-15', NULL, '2027-05-01', '2030-04-30'),
(2, 'PRJ-2027-ESTIN-02', 'Mobilité doctorale et co-encadrement en cybersécurité industrielle Algérie-Suède', 'NordSec-ICM', 'Programme d''échange de doctorants et d''enseignants-chercheurs entre l''ESTIN Béjaïa, l''ESI Alger et Lund University autour de la sécurité des systèmes cyber-physiques.', 2, 4, 3, 3, 2, 7, 3, 0, 1, 4, '2026-11-22 11:30:00', 'direct_projet', NULL, 'EUR', '2026-11-20', NULL, '2027-05-15', NULL, '2027-09-01', '2029-08-31'),
(3, 'PRJ-2025-USTHB-03', 'Optimisation hydro-agricole par capteurs frugaux dans le bassin méditerranéen', 'HydroMed-DZ', 'Déploiement de réseaux de capteurs sobres et modèles prédictifs d''irrigation sur trois périmètres agricoles pilotes en Algérie, Tunisie et Espagne.', 2, 3, 4, 2, 3, 8, 7, 0, 1, 5, '2025-11-10 09:00:00', 'intention', 18500000.00, 'DZD', '2025-11-05', '2026-02-10', '2026-05-15', '2026-05-28', '2026-09-01', '2029-08-31'),
(4, 'PRJ-2025-ESI-04', ' modernisation des cursus d''ingénierie logicielle et gouvernance numérique ouverte', 'OpenCurricula-DZ', 'Refonte de maquettes pédagogiques en génie logiciel et mise en place de laboratoires virtuels partagés entre cinq établissements algériens et européens.', 2, 5, 2, 5, 1, 6, 8, 0, 1, 3, '2024-11-25 14:00:00', 'direct_soumission', 14200000.00, 'DZD', '2024-11-20', '2025-02-12', '2025-06-30', '2025-07-14', NULL, NULL),
(5, 'PRJ-2027-ESI-05', 'Architecture matérielle post-quantique pour la signature souveraine de documents publics', NULL, NULL, 1, 2, NULL, NULL, 1, 6, 1, 1, 0, NULL, NULL, 'intention', NULL, 'DZD', '2026-12-20', NULL, NULL, NULL, NULL, NULL),
(6, 'PRJ-2026-ESTIN-06', 'Jumeaux numériques sobres pour la surveillance des réseaux électriques intelligents', 'GridTwin-Med', 'Brouillon de proposition bilatérale visant la détection précoce d''anomalies sur micro-réseaux solaires hybrides.', 3, 1, 5, 6, 2, 7, 2, 0, 1, 4, '2026-11-04 10:00:00', 'intention', 6800000.00, 'DZD', '2026-11-02', NULL, NULL, NULL, NULL, NULL),
(7, 'PRJ-2026-USTHB-07', 'Valorisation biotechnologique des micro-algues sahariennes en biocarburants', 'BioAlgae-Sud', 'Intention abandonnée avant soumission faute d''avoir réuni le troisième partenaire européen exigé par le règlement de l''appel.', 2, 1, 1, 1, 3, 8, 9, 0, 1, 5, '2026-10-25 09:00:00', 'intention', 31000000.00, 'DZD', '2026-10-22', NULL, NULL, NULL, NULL, NULL);

-- 20. Membres des équipes de recherche (9 occurrences — grades/rôles communs consécutifs pour fusion rowspan)
INSERT INTO `membre_projet` (`id_membre`, `id_projet`, `id_utilisateur`, `nom_complet`, `grade`, `role_projet`, `etablissement_origine`, `ordre_affichage`) VALUES
(1, 1, 6, 'Pr Amine Merabet', 'Professeur', 'Porteur du projet', 'ESI Alger', 1),
(2, 1, 3, 'Pr Mourad Khelifi', 'Professeur', 'Responsable scientifique', 'ESI Alger', 2),
(3, 1, NULL, 'Dr YasmineBensalem', 'Maître de Conférences A', 'Chercheuse associée', 'ESI Alger', 3),
(4, 1, NULL, 'Dr Hichem Bouzid', 'Maître de Conférences A', 'Chercheuse associée', 'USTHB Alger', 4),
(5, 2, 7, 'Dr Kenza Benali', 'Maître de Conférences A', 'Porteur du projet', 'ESTIN Béjaïa', 1),
(6, 2, NULL, 'Lina Ait-Mokhtar', 'Doctorant', 'Doctorante en mobilité', 'ESTIN Béjaïa', 2),
(7, 2, NULL, 'mehdi Ouali', 'Doctorant', 'Doctorante en mobilité', 'ESI Alger', 3),
(8, 3, 8, 'Pr Sofiane Mansouri', 'Professeur', 'Porteur du projet', 'USTHB Alger', 1),
(9, 3, NULL, 'Dr Salima Derradji', 'Maître de Conférences B', 'Expérimentation terrain', 'UFMC1 Constantine', 2);

-- Correction typographique mineure d'affichage sur les membres 3, 4 et 7
UPDATE `membre_projet` SET `nom_complet` = 'Dr Yasmine Bensalem', `role_projet` = 'Chercheur associé' WHERE `id_membre` = 3;
UPDATE `membre_projet` SET `role_projet` = 'Chercheur associé' WHERE `id_membre` = 4;
UPDATE `membre_projet` SET `nom_complet` = 'Mehdi Ouali', `role_projet` = 'Doctorant en mobilité' WHERE `id_membre` = 7;
UPDATE `membre_projet` SET `role_projet` = 'Doctorant en mobilité' WHERE `id_membre` = 6;

-- 21. Association Projets <-> Partenaires internationaux (8 occurrences)
INSERT INTO `projet_partenaire` (`id_projet`, `id_partenaire`, `role_partenaire`, `date_ajout`) VALUES
(1, 1, 'Coordinateur européen (KTH)', '2026-11-01 10:00:00'),
(1, 3, 'Partenaire hospitalo-universitaire', '2026-11-03 11:15:00'),
(2, 2, 'Établissement d''accueil nordique (Lund)', '2026-11-25 09:30:00'),
(2, 1, 'Co-encadrement doctoral (KTH)', '2026-11-26 14:00:00'),
(3, 4, 'Coordinateur technique (UPC)', '2025-12-10 10:00:00'),
(3, 6, 'Site pilote maghrébin (ENIT Tunis)', '2025-12-12 16:00:00'),
(4, 5, 'Partenaire pédagogique (TU Munich)', '2025-01-15 09:00:00'),
(6, 3, 'Laboratoire partenaire pressenti', '2026-11-10 11:00:00');

-- 22. Historique complet d'avancement des projets (12 occurrences)
INSERT INTO `historique_statut` (`id_historique`, `id_projet`, `id_ancien_statut`, `id_nouveau_statut`, `id_auteur`, `commentaire`, `created_at`) VALUES
(1, 1, NULL, 1, 6, 'Déclaration initiale de l''intention suite à l''ouverture du Cluster 4 Horizon Europe.', '2026-10-18 09:30:00'),
(2, 1, 1, 2, 6, 'Passage en brouillon après accord de principe de KTH Stockholm.', '2026-11-02 14:15:00'),
(3, 1, 2, 3, 6, 'Dossier technique et estimation budgétaire consolidés avec les partenaires.', '2026-11-28 16:40:00'),
(4, 1, 3, 4, 6, 'Soumission effective sur le portail Funding & Tenders.', '2026-12-15 17:05:00'),
(5, 2, NULL, 2, 7, 'Déclaration directe du projet de mobilité Erasmus+ ICM avec Lund University.', '2026-11-20 10:15:00'),
(6, 2, 2, 3, 7, 'Finalisation des conventions pédagogiques de mobilité doctorale.', '2026-12-10 11:20:00'),
(7, 3, NULL, 1, 8, 'Intention déposée pour l''appel PRIMA Section 2.', '2025-11-05 10:00:00'),
(8, 3, 1, 4, 8, 'Soumission validée du consortium HydroMed-DZ.', '2026-02-10 15:30:00'),
(9, 3, 4, 7, 8, 'Notification officielle d''acceptation et de financement par la Fondation PRIMA.', '2026-05-28 11:00:00'),
(10, 4, NULL, 4, 6, 'Déclaration d''une soumission déjà effectuée sur l''appel CBHE 2025.', '2025-02-12 12:00:00'),
(11, 4, 4, 8, 3, 'Saisie du refus par relais du gestionnaire après expiration du délai de retour externe.', '2025-08-05 09:45:00'),
(12, 5, NULL, 1, 6, 'Déclaration d''idée confidentielle (titre et classification uniquement en attente d''assignation officielle).', '2026-12-20 18:00:00'),
(13, 7, NULL, 1, 8, 'Intention enregistrée sur la valorisation des micro-algues.', '2026-10-22 08:50:00'),
(14, 7, 1, 9, 8, 'Abandon avant clôture faute d''un troisième partenaire européen éligible.', '2026-12-05 16:10:00');

-- 23. Retours des instances externes et commentaires d'évaluateurs (3 occurrences)
INSERT INTO `retour_externe` (`id_retour`, `id_projet`, `decision`, `organisme_externe`, `date_retour`, `motif_refus`, `commentaires_evaluateurs`, `recommandations`, `saisi_par`, `saisi_par_relais_gestionnaire`) VALUES
(1, 3, 'acceptation', 'Fondation PRIMA — Comité d''évaluation scientifique', '2026-05-28', NULL, 'Proposition excellente (14/15). Complémentarité remarquable entre l''USTHB, l''UPC Barcelone et l''ENIT Tunis sur l''instrumentation hydrique.', 'Publier les jeux de données agrométéorologiques en accès ouvert dès la deuxième année.', 8, 0),
(2, 4, 'refus', 'Conseil européen / Agence exécutive EACEA', '2025-07-14', 'Score global de 66/100 inférieur au seuil d''admission fixé à 75/100 sur le critère de gouvernance et pérennité financière post-projet.', 'La pertinence académique du référentiel logiciel est reconnue, mais le plan d''assurance qualité inter-universitaire reste trop général.', 'Préciser les indicateurs d''employabilité des diplômés et associer un partenaire socio-économique algérien lors d''une prochaine soumission.', 3, 1),
(3, 1, 'revision', 'Commission européenne — Secrétariat Horizon Europe (pré-instruction)', '2026-12-22', NULL, 'Dossier recevable scientifiquement ; précision administrative attendue sur l''annexe éthique relative à l''anonymisation des images DICOM.', 'Joindre l''attestation du comité d''éthique hospitalier avant la clôture définitive du comité.', 6, 0);

-- 24. Association des projets aux causes d'échec / non-soumission / refus (3 occurrences)
INSERT INTO `projet_cause_echec` (`id_projet_cause`, `id_projet`, `id_cause`, `type_echec`, `precision_motif`) VALUES
(1, 4, 6, 'refus', 'Note du critère Impact et Gouvernance sous le seuil fixé par l''agence EACEA.'),
(2, 4, 4, 'refus', 'Répartition des coûts d''équipement dépassant le plafond de 30 % autorisé par l''appel CBHE.'),
(3, 7, 2, 'abandon', 'Désistement tardif du laboratoire italien pressenti trois semaines avant l''échéance.');

-- 25. Besoins d'accompagnement exprimés par les porteurs (4 occurrences)
INSERT INTO `besoin_accompagnement` (`id_besoin`, `id_projet`, `id_type_besoin`, `description`, `priorite`) VALUES
(1, 2, 4, 'Vérifier les clauses de confidentialité de la convention avec le partenaire suédois.', 'haute'),
(2, 6, 2, 'Vérification des règles de prise en charge des séjours doctoraux croisés dans le budget PHC Tassili.', 'normale'),
(3, 7, 1, 'Recherche d''un laboratoire européen spécialisé en photobioréacteurs pour une relance en 2027.', 'haute'),
(4, 1, 3, 'Appui à la mise en conformité du plan de gestion des données médicales (DMP Horizon Europe).', 'normale');

-- 26. Documents associés aux projets (3 occurrences pointant vers uploads/demo/)
INSERT INTO `document_projet` (`id_document`, `id_projet`, `nom_original`, `nom_stocke`, `chemin`, `type_document`, `mime_type`, `taille_octets`, `uploaded_by`) VALUES
(1, 1, 'canevas_horizon_ia.txt', 'canevas_horizon_ia.txt', 'uploads/demo/canevas_horizon_ia.txt', 'canevas', 'text/plain', 392, 6),
(2, 2, 'accord_consortium_kth.txt', 'accord_consortium_kth.txt', 'uploads/demo/accord_consortium_kth.txt', 'lettre_partenaire', 'text/plain', 298, 7),
(3, 3, 'budget_prima_eau.txt', 'budget_prima_eau.txt', 'uploads/demo/budget_prima_eau.txt', 'budget', 'text/plain', 334, 8);

-- 27. Menu de navigation public dynamique à 2 niveaux (16 occurrences — conforme à l'Objectif 1 & 3 du cours)
INSERT INTO `menu_navigation` (`id_menu`, `id_parent`, `titre`, `url`, `ordre`, `espace`, `actif`) VALUES
(1, NULL, 'Accueil', 'index.php', 1, 'public', 1),
(2, NULL, 'Appels', 'index.php#section-appels', 2, 'public', 1),
(3, NULL, 'Projets', 'index.php#section-projets', 3, 'public', 1),
(4, NULL, 'Mobilité', 'index.php#section-mobilite', 4, 'public', 1),
(5, NULL, 'À propos', 'index.php#section-apropos', 5, 'public', 1),
(6, NULL, 'Contact', 'index.php#section-contact', 6, 'public', 1),
-- Sous-menus de niveau 2 sous « Appels » (Horizons, Erasmus, Prima)
(7, 2, 'Horizon Europe', 'index.php?programme=HORIZON-EU#section-appels', 1, 'public', 1),
(8, 2, 'Erasmus+', 'index.php?programme=ERASMUS-CBHE#section-appels', 2, 'public', 1),
(9, 2, 'PRIMA Méditerranée', 'index.php?programme=PRIMA-MED#section-appels', 3, 'public', 1),
-- Sous-menus de niveau 2 sous « Projets » (Horizon, CBHE, PNR, CNEPRU)
(10, 3, 'Projets Horizon', 'index.php?filtre_prog=HORIZON-EU#section-projets', 1, 'public', 1),
(11, 3, 'Projets CBHE', 'index.php?filtre_prog=ERASMUS-CBHE#section-projets', 2, 'public', 1),
(12, 3, 'Projets PNR', 'index.php?filtre_prog=PNR-DZ#section-projets', 3, 'public', 1),
(13, 3, 'Projets PRFU / CNEPRU', 'index.php?portee=nationale#section-projets', 4, 'public', 1),
-- Sous-menus de niveau 2 sous « Mobilité » (Nationale, Erasmus, Échange)
(14, 4, 'Mobilité nationale', 'index.php?nature=mobilite&portee=nationale#section-projets', 1, 'public', 1),
(15, 4, 'Mobilité Erasmus+ ICM', 'index.php?programme=ERASMUS-ECM#section-appels', 2, 'public', 1),
(16, 4, 'Échanges bilatéraux', 'index.php?portee=bilaterale#section-projets', 3, 'public', 1);

-- 28. Diapositives du diaporama d'accueil (4 occurrences — conforme à l'Objectif 4 du cours)
INSERT INTO `diapositive` (`id_diapo`, `titre`, `sous_titre`, `chemin_image`, `lien_cible`, `ordre`, `actif`) VALUES
(1, 'Coopération scientifique internationale', 'Suivi consolidé des projets conjoints des établissements universitaires algériens sur cinq continents.', 'uploads/demo/slide1_cooperation.jpg', 'index.php#section-projets', 1, 1),
(2, 'Campagne 2027 des appels à projets', 'Accompagnement du dépôt d''intention jusqu''à la décision finale des organismes partenaires.', 'uploads/demo/slide2_horizon_prima.jpg', 'index.php#section-appels', 2, 1),
(3, 'Maillage national des établissements', 'Espaces dédiés aux chercheurs et aux gestionnaires des universités et écoles supérieures.', 'uploads/demo/slide3_reseau_universitaire.jpg', 'index.php#section-apropos', 3, 1),
(4, 'Pilotage ministériel par la donnée', 'Tableaux de bord nationaux, analyse des causes de refus et cartographie mondiale interactive.', 'uploads/demo/slide4_pilotage_national.jpg', 'index.php?c=auth&a=login', 4, 1);

-- 29. Actualités dynamiques de la page d'accueil (3 occurrences)
INSERT INTO `actualite` (`id_actualite`, `titre`, `resume`, `contenu`, `chemin_image`, `date_publication`, `publie`) VALUES
(1, 'Ouverture de la campagne Horizon Europe 2027 — Cluster Numérique & Santé', 'Les équipes de recherche algériennes peuvent déclarer leurs intentions et besoins de partenariat jusqu''au 20 mars 2027.', 'La Direction générale de la recherche scientifique invite les laboratoires universitaires à enregistrer leurs intentions de soumission dès la phase de montage afin de faciliter la recherche de partenaires européens.', 'uploads/demo/actu_1.jpg', '2026-12-12', 1),
(2, 'Bilan PRIMA Méditerranée : progression des consortiums pilotés par l''Algérie', 'Quatorze projets impliquant l''USTHB, l''UFMC1 et l''Université d''Oran 1 ont franchi l''évaluation scientifique.', 'Les thématiques liées à l''irrigation sobre et à l''adaptation climatique enregistrent un taux d''acceptation supérieur à la moyenne régionale.', 'uploads/demo/actu_2.jpg', '2026-12-04', 1),
(3, 'Nouveaux accords de mobilité Erasmus+ ICM avec les universités suédoises', 'L''ESI Alger et l''ESTIN Béjaïa ouvrent les candidatures doctorales conjointes avec KTH Stockholm et Lund University.', 'Pour les projets relevant de la mobilité internationale de crédits (ECM), l''estimation budgétaire reste facultative lors du dépôt sur la plateforme.', 'uploads/demo/actu_3.jpg', '2026-11-26', 1);

INSERT INTO page_publique (titre, contenu, ordre, publie) VALUES
('Déclarer une intention', 'Dans « Mon espace », choisissez « Déclarer un dossier ». Indiquez le titre, la portée et la nature du projet. Pour une idée confidentielle, attendez son assignation officielle avant de compléter le dossier.', 1, 1),
('Accès chercheur', 'Utilisez votre adresse institutionnelle. Confirmez votre courriel dans les 24 heures, puis attendez la validation du gestionnaire de votre établissement.', 2, 1),
('Suivre une soumission', 'Dans « Mes dossiers », ouvrez « Déjà soumis ». La fiche indique la date de décision attendue et la date limite de saisie du retour. Après cette échéance, le gestionnaire prend le relais.', 3, 1);
INSERT INTO parametre_site (cle,valeur,description) VALUES
('nom_court','Projets Universitaires DZ','nom court'),
('langue_defaut','fr','Langue par défaut du site'),
('texte_pied','Ministère de l’Enseignement Supérieur et de la Recherche Scientifique — Suivi national des projets universitaires de recherche et de coopération internationale.','texte pied'),
('couleur_principale','#0f2336','couleur principale'),
('couleur_action','#0b6e4f','couleur action'),
('limite_actualites','3','limite actualites'),
('logo_site','uploads/demo/logo_site.png','logo site'),
('lib_contact','Contact national','Libellé du pied de page'),
('lib_standard','Standard','Libellé du pied de page'),
('lib_pays','Algérie','Libellé du pied de page'),
('lib_marque','MESRS','Libellé accueil'),
('lib_menu','Menu','Libellé accueil'),
('lib_espace','Mon espace','Libellé accueil'),
('lib_connexion','Connexion','Libellé accueil'),
('lib_inscription','Inscription','Libellé accueil'),
('lib_deconnexion','Déconnexion','Libellé accueil'),
('lib_projets','projets suivis','Libellé accueil'),
('lib_appels','appels ouverts','Libellé accueil'),
('lib_cloture','Clôture','Libellé accueil'),
('lib_lire','Lire l’article','Libellé accueil'),
('lib_sans_appel','Aucun appel ouvert pour cette sélection.','Libellé accueil'),
('lib_mobilite','Voir les projets de mobilité','Libellé accueil'),
('lib_tous_appels','Tous les appels ouverts','Libellé accueil'),
('lib_tous_projets','Tous les projets','Libellé accueil'),
('lib_titre_partenaires','Partenaires internationaux','Libellé accueil'),
('lib_actualiser','Actualiser','Libellé accueil'),
('lib_sans_actualite','Aucune actualité publiée.','Libellé accueil'),
('lib_retour','Retour à l’accueil','Libellé accueil'),
('lib_sans_page','Cette page n’est pas publiée.','Libellé accueil'),
('lib_sans_video','Votre navigateur ne prend pas en charge la vidéo.','Libellé accueil'),
('lib_col_projet','Projet','Libellé accueil'),
('lib_col_etablissement','Établissement','Libellé accueil'),
('lib_col_membre','Membre','Libellé accueil'),
('lib_col_grade','Grade','Libellé accueil'),
('lib_col_role','Rôle','Libellé accueil'),
('lib_col_statut','Statut','Libellé accueil'),
('titre_appels','Appels ouverts','titre appels'),
('titre_equipes','Équipes et projets','titre equipes'),
('titre_actualites','Actualités','titre actualites'),
('bouton_depot','Déclarer une intention','bouton depot');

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
