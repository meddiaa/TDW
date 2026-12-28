SET NAMES utf8mb4 COLLATE utf8mb4_bin;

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

INSERT INTO `message_contact` (`nom`, `email`, `sujet`, `message`, `lu`, `created_at`)
SELECT * FROM (
    SELECT 'Dr Yacine Hamidi' AS n, 'y_hamidi@usthb.dz' AS e, 'Éligibilité appel PRIMA 2027' AS s, 'Bonjour, pouvez-vous confirmer le nombre minimal de partenaires méditerranéens pour la section 2 ?' AS m, 1 AS l, '2026-12-20 10:15:00' AS d
    UNION ALL SELECT 'Pr Salima Benali', 's_benali@umc.edu.dz', 'Ouverture de compte établissement', 'Nous souhaitons rattacher deux nouveaux enseignants-chercheurs à notre université.', 0, '2026-12-24 14:30:00'
    UNION ALL SELECT 'Dr Karim Mansour', 'k_mansour@esi.dz', 'Délai de retour externe', 'Merci de nous préciser la procédure de saisie lorsqu’une révision est demandée après soumission.', 0, '2026-12-27 09:45:00'
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM `message_contact` LIMIT 1);
