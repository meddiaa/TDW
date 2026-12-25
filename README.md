# Plateforme nationale de suivi et d'aide à la décision — Projets de coopération et de recherche internationaux

Projet du module **TDW** — 2CS-SIL, École Supérieure d'Informatique (ESI), année 2026/2027.

Plateforme nationale de suivi et d'aide à la décision pour les projets universitaires de coopération et de recherche
internationaux. Elle comprend un **espace pour les porteurs de projet**, une **interface de gestion et d'administration**
et un **espace ministériel de consultation et d'analyse** (tableaux de bord, analyse des causes d'échec, partenaires
internationaux, carte mondiale interactive) pour le pilotage et l'aide à la décision.

> 🚧 Projet en cours de développement — livraison et démonstration le **17/01/2027**.

## Technologies

HTML5 · CSS3 · JavaScript · jQuery · Ajax · PHP (POO, architecture **MVC**, PDO) · MySQL (WampServer)

Bibliothèques externes (après accord de l'enseignant) : *à compléter* (ex. Leaflet + OpenStreetMap pour la carte).

## Installation

1. Copier le dossier du projet dans `www/` (WampServer).
2. Ouvrir phpMyAdmin et importer `database/TDW.sql`
   (crée la base **`TDW`**, interclassement **`utf8mb4_bin`**).
3. Connexion MySQL : utilisateur `root`, mot de passe vide. Le port MySQL est paramétrable dans `app/config/`
   (3308 sur le poste de développement, 3306 par défaut sur WampServer).
4. Ouvrir `http://localhost/<nom-du-dossier>/index.php`.

## Comptes de démonstration

| Rôle | Utilisateur | Mot de passe |
|---|---|---|
| Administrateur | `admin` | `admin` |
| Utilisateur (porteur de projet) | `user` | `user` |

## Fonctionnalités (volets)

1. Gestion et classification des projets
2. Suivi du cycle de vie et analyse des échecs
3. Interface nationale de consultation et de filtrage
4. Tableau de bord national
5. Analyse des causes d'échec et des besoins d'accompagnement
6. Gestion et analyse des partenaires internationaux
7. Carte mondiale interactive des collaborations

## Structure

```
app/        config, core (classes MVC de base), helpers, controllers, models, views
assets/     css, js, images, données statiques, bibliothèques locales
uploads/    fichiers téléversés (demo/ = fichiers des données de démonstration)
database/   scripts SQL et export phpMyAdmin (TDW.sql)
docs/       analyse des besoins, architecture, modèle de données, planning
```

## Auteur

Projet individuel — *Nom Prénom*, ESI Alger.
