# Plateforme nationale de suivi et d'aide à la décision — Projets de coopération et de recherche internationaux

Projet individuel du module **TDW** — 2CS-SIL, École Supérieure d'Informatique (ESI), année universitaire 2026/2027.

Plateforme nationale permettant aux **porteurs de projet (chercheurs)** et aux **établissements universitaires** de préparer,
classifier et soumettre leurs projets (recherche, conception, coopération, mobilité, formation…) puis d'enregistrer les
retours obtenus, et au **ministère** de centraliser, filtrer et analyser ces données (tableaux de bord dynamiques, analyse
des causes d'échec et besoins d'accompagnement, partenaires internationaux, carte mondiale interactive) pour le pilotage
et l'aide à la décision.

> 🚧 Projet en cours de développement — démonstration et livrable final le **17/01/2027**.

## Technologies & Bibliothèques approuvées

- **Socle** : HTML5 · CSS3 (responsive, animations CSS3) · JavaScript · **jQuery** · **Ajax** · PHP 8 (POO, architecture **MVC en classes**, **PDO** avec requêtes préparées) · MySQL (**WampServer**)
- **Bibliothèques et données externes (accord de l'enseignant, hébergées localement dans `assets/vendor/` et `assets/data/`)** :
  - **Leaflet** + tuiles **OpenStreetMap** & **Natural Earth 1:110m Countries GeoJSON** (carte mondiale interactive)
  - **Chart.js** (visualisations statistiques et tableaux de bord)
  - **Bootstrap** / **Tailwind** (en complément des feuilles CSS modulaires du projet)

## Installation (WampServer)

1. Placer le dossier du projet dans `C:\wamp64\www\` (ou configurer un alias Apache vers le dossier sous WampServer).
2. Ouvrir **phpMyAdmin** et importer `database/TDW.sql`
   (crée la base **`TDW`** avec l'interclassement **`utf8mb4_bin`** sur la base et toutes les tables).
3. Vérifier la connexion MySQL dans `app/config/` : utilisateur `root`, mot de passe vide `''`, port configurable
   (`3308` sur le poste de développement, `3306` par défaut).
4. Accéder à `http://localhost/Projet_vf/index.php`.

## Comptes de démonstration

| Rôle | Identifiant | Mot de passe | Périmètre |
|---|---|---|---|
| Administrateur | `admin` | `admin` | Administration complète, référentiels, comptes établissements, contenu dynamique |
| Porteur de projet | `user` | `user` | Déclaration d'intentions/projets (dont projets confidentiels), soumission, suivi, archivage |
| Gestionnaires d'établissement | *créés dans le seed* | *voir seed* | Comptes dédiés **ESI**, **ESTIN**, **USTHB** (approbation chercheurs, suivi, relais hors délai) |
| Responsable ministériel | *créé dans le seed* | *voir seed* | Consultation nationale, tableaux de bord, analyses d'échecs, partenaires et carte mondiale |

## Principaux volets fonctionnels

0. **Accueil public 100 % dynamique** (menu horizontal fixe avec sous-menus au survol, diaporama CSS, appels en cours, tableau interactif triable/filtrable, vidéo, contact)
1. **Gestion et classification des projets** (axes *Portée* × *Nature* gérés par l'admin, projets confidentiels, archivage/restauration par le porteur)
2. **Suivi du cycle de vie et analyse des échecs** (étapes, retours externes sous délai avec relais gestionnaire, historique)
3. **Interface nationale de consultation et de filtrage** (recherche multicritère Ajax, appels en cours affichés en premier)
4. **Tableau de bord national dynamique** (indicateurs, taux de transformation et d'acceptation, pipeline, graphiques Chart.js)
5. **Analyse des causes d'échec et des besoins d'accompagnement**
6. **Gestion et analyse des partenaires internationaux** (dédoublonnage automatique, statistiques par pays/continent)
7. **Carte mondiale interactive des collaborations** (Leaflet + Natural Earth GeoJSON, navigation continent → pays → partenaires & projets)

## Structure du dépôt

```
app/        config, core (classes MVC & PDO), helpers, controllers, models, views (en classes)
assets/     css modulaires, js/jQuery, images UI, data (GeoJSON), vendor (bibliothèques approuvées)
uploads/    fichiers téléversés (demo/ = médias et documents des données de démonstration)
database/   scripts SQL (schema.sql, seed.sql) et export final phpMyAdmin (TDW.sql)
docs/       cahier des charges analysé, architecture, modèle de données, décisions, planning
```

## Auteur

Projet individuel — *ESI Alger (2CS-SIL)*.
