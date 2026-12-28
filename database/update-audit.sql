SET NAMES utf8mb4 COLLATE utf8mb4_bin;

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

INSERT INTO `journal_audit` (`id_utilisateur`, `action`, `description`, `cible_type`, `cible_id`, `adresse_ip`, `agent`, `created_at`)
SELECT * FROM (
    SELECT 1 AS u, 'connexion' AS a, 'Connexion administrateur initialisée.' AS d, 'utilisateur' AS ct, 1 AS ci, '127.0.0.1' AS ip, 'Initialisation locale' AS ag, '2026-12-28 09:00:00' AS dt
    UNION ALL SELECT 2, 'connexion', 'Consultation du tableau de bord national.', 'utilisateur', 2, '127.0.0.1', 'Initialisation locale', '2026-12-28 09:15:00'
    UNION ALL SELECT 1, 'administration', 'Mise à jour des partenaires internationaux de la vitrine.', 'partenaire', 1, '127.0.0.1', 'Initialisation locale', '2026-12-28 09:30:00'
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM `journal_audit` LIMIT 1);
