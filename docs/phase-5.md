# Phase 5 — Carte mondiale des collaborations

## Démonstration

1. Se connecter comme Ministère ou administrateur. Dans « Analyse nationale », ouvrir [Carte mondiale](http://localhost/Projet_vf/index.php?c=carte&a=index).
2. Choisir Europe, zoomer, déplacer la carte puis utiliser Recentrer. Cliquer sur la Suède, son repère ou son nom dans la liste.
3. Vérifier les deux partenaires, KTH à Stockholm et Lund University à Lund. Les projets réunissent l’ESI et l’ESTIN avec leurs partenaires respectifs.
4. Ouvrir la fiche KTH puis un projet. Revenir au partenaire, au pays et à la liste. Comparer avec Lund qui participe uniquement au projet de mobilité.
5. Activer le fond OpenStreetMap pour les détails géographiques. Il nécessite Internet et se désactive à chaque nouvelle page. Les contours et les repères fonctionnent sur WampServer sans Internet.

## À expliquer à la soutenance

- Router dirige la lecture GET vers CarteController::index. requireRole contrôle le profil. Les codes pays et continent doivent exister dans les résultats de la base. Le partenaire doit appartenir au pays demandé.
- PartenaireModel::paysCarte groupe par pays. LEFT JOIN conserve un partenaire sans projet visible. COUNT(DISTINCT p.id_projet) compte une fois le projet commun à KTH et Lund. Additionner les comptes de plusieurs pays compterait plusieurs fois les projets internationaux.
- PartenaireModel::collaborations lie le code pays par PDO. Le contrôleur indexe les partenaires et les projets par identifiant pour éviter les doublons. Sur une fiche partenaire, il filtre les associations avant cette déduplication.
- CarteView génère les liens et échappe les valeurs, y compris le JSON dans data-pays. ProjetController et ProjetView reconstruisent le retour en interne. Le contrôle d’accès à la fiche projet reste indépendant.
- carte.js utilise $.getJSON pour lire les 177 géométries locales. L.geoJSON rapproche ADM0_A3 puis ISO_A3 du code en base. Pour la France, ISO_A3 vaut -99. Les repères utilisent les coordonnées nationales, sans prétendre localiser les campus. La couleur distingue un partenaire de plusieurs partenaires.
- Le bouton Recentrer utilise les limites du territoire contenant le repère pour les pays composés de plusieurs polygones. Le niveau de détail des frontières reste celui du jeu Natural Earth à 1:110 millions.

## Contrôles sur les données locales

| Pays | Partenaires | Projets distincts |
|---|---:|---:|
| Allemagne | 1 | 1 |
| Espagne | 1 | 1 |
| France | 1 | 2 |
| Suède | 2 | 2 |
| Tunisie | 1 | 1 |

Playwright MCP a vérifié la carte sur ordinateur et mobile, les liens depuis la consultation, le zoom, le déplacement, le recentrage, le clic sur le territoire et le repère suédois et le retour depuis une fiche. Les tuiles ont été chargées puis leur indisponibilité a été simulée. Une panne séparée du GeoJSON conserve les cinq repères et la liste.

Les profils Ministère et administrateur accèdent à la carte. Le visiteur est redirigé vers la connexion, le porteur et le gestionnaire vers leur espace. Un pays inconnu, une valeur de type tableau ou une combinaison incohérente de continent, pays ou partenaire ramène à la vue mondiale avec un message.
