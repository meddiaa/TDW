SET NAMES utf8mb4 COLLATE utf8mb4_bin;
UPDATE partenaire SET logo = 'uploads/demo/partner-kth.svg' WHERE id_partenaire = 1;
UPDATE partenaire SET logo = 'uploads/demo/partner-lund.svg' WHERE id_partenaire = 2;
UPDATE partenaire SET logo = 'uploads/demo/partner-sorbonne.svg' WHERE id_partenaire = 3;
UPDATE partenaire SET logo = 'uploads/demo/partner-upc.svg' WHERE id_partenaire = 4;
UPDATE partenaire SET logo = 'uploads/demo/partner-tum.svg' WHERE id_partenaire = 5;
UPDATE partenaire SET logo = 'uploads/demo/partner-utm.svg' WHERE id_partenaire = 6;

INSERT INTO partenaire (id_partenaire, nom, nom_normalise, id_pays, ville, etablissement_associe, type_partenaire, site_web, logo, latitude, longitude) VALUES
(7, 'Politecnico di Milano', 'politecnico di milano', 5, 'Milan', 'Dipartimento di Elettronica, Informazione e Bioingegneria', 'Université', 'https://www.polimi.it', 'uploads/demo/partner-polimi.svg', 45.478100, 9.227250),
(8, 'Université de Montréal', 'université de montréal', 7, 'Montréal', 'Mila — Institut québécois d''intelligence artificielle', 'Université', 'https://www.umontreal.ca', 'uploads/demo/partner-udem.svg', 45.504800, -73.613200),
(9, 'The University of Tokyo', 'the university of tokyo', 8, 'Tokyo', 'Graduate School of Information Science and Technology', 'Université', 'https://www.u-tokyo.ac.jp', 'uploads/demo/partner-utokyo.svg', 35.712678, 139.761989),
(10, 'Centre National de la Recherche Scientifique', 'centre national de la recherche scientifique', 2, 'Paris', 'INS2I — Institut des sciences de l''information', 'Organisme de recherche', 'https://www.cnrs.fr', 'uploads/demo/partner-cnrs.svg', 48.847600, 2.264300)
ON DUPLICATE KEY UPDATE
    site_web = VALUES(site_web),
    logo = VALUES(logo);

INSERT INTO parametre_site (cle, valeur, description)
VALUES ('lib_titre_partenaires', 'Partenaires internationaux', 'Libellé accueil')
ON DUPLICATE KEY UPDATE valeur = VALUES(valeur);
