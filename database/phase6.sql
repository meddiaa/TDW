-- Une seule fois sur une base phase 5 existante. Déjà inclus dans TDW.sql.
ALTER TABLE utilisateur
    ADD COLUMN archived_at DATETIME DEFAULT NULL AFTER actif,
    ADD COLUMN version_session INT UNSIGNED NOT NULL DEFAULT 1 AFTER archived_at,
    ADD COLUMN photo VARCHAR(255) DEFAULT NULL AFTER version_session;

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

INSERT INTO page_publique (titre, contenu, ordre, publie) VALUES
('Déclarer une intention', 'Dans « Mon espace », choisissez « Déclarer un dossier ». Indiquez le titre, la portée et la nature du projet. Pour une idée confidentielle, attendez son assignation officielle avant de compléter le dossier.', 1, 1),
('Accès chercheur', 'Utilisez votre adresse institutionnelle. Confirmez votre courriel dans les 24 heures, puis attendez la validation du gestionnaire de votre établissement.', 2, 1),
('Suivre une soumission', 'Dans « Mes dossiers », ouvrez « Déjà soumis ». La fiche indique la date de décision attendue et la date limite de saisie du retour. Après cette échéance, le gestionnaire prend le relais.', 3, 1);
INSERT INTO parametre_site (cle,valeur,description) VALUES
('nom_court','Projets Universitaires DZ','nom court'),
('texte_pied','Ministère de l’Enseignement Supérieur et de la Recherche Scientifique — Suivi national des projets universitaires de recherche et de coopération internationale.','texte pied'),
('couleur_principale','#0f2336','couleur principale'),
('couleur_action','#0b6e4f','couleur action'),
('limite_actualites','3','limite actualites'),
('logo_site','','logo site'),
('titre_appels','Appels ouverts','titre appels'),
('titre_equipes','Équipes et projets','titre equipes'),
('titre_actualites','Actualités','titre actualites'),
('bouton_depot','Déclarer une intention','bouton depot');

ALTER TABLE membre_projet ADD COLUMN archived_at DATETIME DEFAULT NULL;
ALTER TABLE projet_partenaire ADD COLUMN archived_at DATETIME DEFAULT NULL;
ALTER TABLE historique_statut ADD COLUMN lu_porteur_le DATETIME DEFAULT NULL, ADD COLUMN masque_porteur_le DATETIME DEFAULT NULL;
