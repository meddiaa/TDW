# Phase 4 — Tableau de bord national

Connectez-vous avec le profil Ministère ou administrateur. Dans « Mon espace », ouvrez « Analyse nationale » et choisissez « Tableau de bord », « Répartitions » ou « Échecs et besoins ».

## À expliquer en soutenance

1. Router dirige la requête vers StatistiqueController. La méthode afficher vérifie le rôle puis contrôle chaque filtre dans les choix lus en base. Le filtrage est une lecture GET.
2. StatistiqueModel::bilan construit les conditions à partir de colonnes fixes et lie les valeurs par PDO. Les sommes de conditions MySQL comptent les dossiers qui satisfont chaque critère. Les relations multiples sont interrogées séparément pour éviter de multiplier les lignes de projet.
3. StatistiqueView::resultats produit le même fragment pour la page complète et la réponse JSON. GraphiqueView alimente le graphique et le tableau à partir des mêmes lignes.
4. Dans statistiques.js, $.ajax envoie la sélection. Après succès, destroy() libère chaque ancien graphique avant le remplacement du fragment. Le formulaire et les tableaux restent utilisables sans JavaScript.

## Lire les indicateurs

- Les archives sont exclues. L’année utilise YEAR(date_intention), y compris pour les déclarations directes. La consultation de phase 3 privilégie la date de soumission.
- Le parcours distingue le statut actuel « Intention » de l’origine du dossier. La transformation divise les intentions ayant une date de soumission par toutes les déclarations initiales en mode intention.
- L’acceptation divise les acceptations par les acceptations et refus réunis. Une révision reste en attente d’une décision définitive. Une base vide donne « Non calculable ».
- COUNT(DISTINCT ...) compte chaque partenaire une fois par groupe. Un partenaire de plusieurs régions peut figurer dans chacune.
- Chaque dossier compte une fois par motif structuré. Les abandons et non-soumissions sont regroupés dans le classement et distingués dans le tableau. La saisie structurée reste à compléter en phase 2. Les motifs libres sont consultables dans les retours et ne sont pas classés automatiquement.
- Les besoins distinguent demandes, priorités hautes et dossiers distincts. Les avis excluent les dossiers confidentiels non assignés.

## Contrôles locaux du 26 décembre 2026

Les valeurs dépendent du contenu de TDW au moment de la démonstration.

| Essai | Résultat observé |
|---|---|
| Ensemble national | 7 dossiers, 3 dépôts, 1 acceptation, 1 refus, 1 en attente |
| Taux | 2 intentions déposées sur 5, soit 40 %. 1 acceptation sur 2 décisions, soit 50 % |
| Année 2026 | 5 dossiers, transformation de 25 %, acceptation non calculable |
| Établissement 3 en 2024 puis 2025, puis sans filtre | 0, 1 puis 7 dossiers. 0, 5 puis 5 graphiques actifs sur Répartitions |
| Requêtes Ajax | 401 sans session, 403 pour chercheur ou gestionnaire, 400 pour filtre invalide avec rôle autorisé |
| Playwright MCP | Contrôle visuel à 1360 et 390 px, ouverture des valeurs et des avis |

## Démonstration après la revue UX

- Avec le compte Ministère, filtrer le tableau de bord sur 2026 puis ouvrir Répartitions. Vérifier que l’année est reprise. Choisir « Soumis ». Chart.js utilise setDatasetVisibility sur les trois graphiques de projets. La sélection reste active pendant les requêtes Ajax de cette page et revient à « Dossiers » au rechargement.
- Déplier un tableau pour comparer toutes les séries. Les chiffres sur les barres et le total au centre de l’anneau sont dessinés par afterDatasetsDraw, après le tracé des séries visibles.
- Avec le porteur, ouvrir un dossier en préparation et revenir à la liste. Tester la déclaration confidentielle et l’accès aux archives. Avec un gestionnaire ou un administrateur, consulter les adhésions et les idées à assigner.
- Playwright MCP a vérifié les parcours des quatre profils, dont le retour vers « À assigner » avec le compte administrateur. Les essais n’ont enregistré aucune déclaration, assignation ou décision.
