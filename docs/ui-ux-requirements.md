# Revue UI/UX des phases 1 à 3

Ce document fixe les règles d’interface à conserver pour les prochaines pages. Il complète les exigences fonctionnelles sans ouvrir la phase 4.

## Constats de la revue

- La navigation publique est claire et dynamique, mais les espaces connectés doivent toujours proposer une action de retour explicite.
- Les listes qui ouvrent une fiche doivent offrir une action nommée et visible. Le titre seul ne doit pas être l’unique lien d’ouverture.
- Les bandeaux de type « kicker » répètent souvent le titre qui suit. Ils sont supprimés lorsqu’ils n’ajoutent pas d’information.
- Le tableau du porteur mélange consultation et création dans une longue page. Le bouton « Déclarer un dossier » doit conduire directement au formulaire.
- Les filtres de consultation doivent garder leurs valeurs après une requête et annoncer le nombre de résultats mis à jour.
- Les actions qui modifient l’état d’un dossier restent des boutons de formulaire protégés par CSRF.

## Règles pour les prochaines pages

1. Chaque page d’espace commence par un titre unique, une courte information de contexte et une action de retour ou de sortie.
2. Toute ligne ouvrant une fiche utilise un bouton secondaire « Ouvrir » ou « Voir la fiche » en plus du titre accessible.
3. Les tableaux réutilisent `TableView` dès qu’ils ont un tri ou une recherche par colonne. Les actions sont rendues comme HTML sûr dans une colonne dédiée.
4. Les titres de sections décrivent le contenu. Aucun sous-titre décoratif en capitales ou libellé au-dessus d’un titre sans information nouvelle.
5. Les formulaires suivent l’ordre de lecture, regroupent les champs liés, affichent l’aide près du champ concerné et gardent une action principale unique.
6. Les états vide, erreur, chargement, désactivé et succès doivent être lisibles sans dépendre d’une couleur seule.
7. Les liens de navigation utilisent les mêmes libellés partout. « Mon espace », « Accueil public », « Retour à mon espace » et « Ouvrir » sont les libellés de référence.
8. Le responsive doit conserver les actions dans le viewport mobile. Les tableaux peuvent défiler horizontalement, les boutons restent atteignables.
9. Le mouvement est limité aux interactions utiles et respecte `prefers-reduced-motion`.
10. Toute nouvelle page doit être vérifiée avec Playwright sur desktop et mobile avant validation.

## Parcours de référence

- Visiteur → accueil → connexion ou inscription chercheur.
- Porteur → mon espace → « Déclarer un dossier » ou « Ouvrir » → fiche projet → « Retour à mon espace ».
- Ministère/admin → consultation nationale → filtres → « Ouvrir » → fiche projet → « Retour aux résultats » avec les filtres conservés.
- Toute confirmation ou erreur reste visible après redirection via le composant d’alerte réutilisable.

## Points à préserver

- Palette institutionnelle ardoise, émeraude et ocre.
- Menu horizontal dynamique à deux niveaux, diaporama CSS à quatre images, tableau public avec tri/recherche jQuery.
- Composants OOP existants (`PublicLayoutView`, `EspaceLayoutView`, `TableView`, `AlertView`, `NavbarView`).
- Aucun framework ni dépendance externe supplémentaire.


## Application et contrôles du 26 décembre 2026

La comparaison a porté sur le code des composants de Project-TDW. ProjectHeader propose un retour, ProjectFilter une remise à zéro, ProjectEditForm et ProjectPartners une annulation. Ces conventions sont reprises avec les classes PHP et les bibliothèques locales du projet. Le contenu métier et les dépendances de la référence restent indépendants.

| Écran | Problème constaté | Règle retenue |
|---|---|---|
| Navigation | Le bandeau mobile occupait 271 px et les sous-menus dépendaient du survol. | À 390 px, le bandeau fermé mesure environ 55 px. Menu annonce son état et Échap rend le focus. Sur grand écran, garder le menu horizontal sticky, le survol et le focus clavier. |
| Notifications | Une confirmation déplaçait toute la page. | AlertView affiche un message compact en bas à droite. Succès et informations se ferment après 4,5 s sauf survol ou focus. Les avertissements et erreurs restent jusqu’à fermeture. Prévoir l’annonce vocale et la fermeture manuelle. |
| Accueil | Le rafraîchissement perdait le statut et les filtres. La cible Mobilité manquait. | AccueilView::equipes définit une fois les six colonnes. Conserver les critères de navigation en Ajax et proposer une remise à zéro. Garder les quatre diapositives, marges 5 %, intervalle noir 2 %, pause au survol et mouvement réduit. |
| Comptes | Retour absent, champs trop larges, listes vides muettes. | Garder un formulaire de connexion étroit, une sortie explicite et les consignes de confirmation sous 24 h. Indiquer quand aucune demande ne reste. |
| Dossiers | Le formulaire occupait toute la page et les actions étaient hors écran. | ProjetTableView prépare les cellules de TableView. Montrer le titre, la référence, le statut et Ouvrir. Sous 768 px, empiler les données de chaque dossier. Déplier la création sur demande. Annuler réinitialise et rend le focus. |
| Fiche | Deux titres principaux, sections d’actions vides et contrôles proposés hors délai. | Réserver h1 au dossier. Montrer les actions permises, contrôler les droits sur le serveur, afficher les états vides et proposer le retour vers la liste source. |
| Consultation | Deux boutons de recherche, critères après les boutons, résultats perdus au retour. | Filtrer soumet en GET ou en Ajax. Conserver les critères dans l’URL et annoncer le nombre de résultats. Les filtres de partenaires et de projets se conservent mutuellement. Les totaux des partenaires sont nationaux. |

### Tests à rejouer avant toute nouvelle page

- Vérifier les largeurs 390 et 1360 px, les titres longs, les accents, la navigation clavier et l’absence de débordement de page. Sur petit écran, garder le défilement horizontal local aux grandes tables comparatives.
- Contrôler le scénario vide, un échec de validation, une action autorisée et une action interdite. Utiliser des données isolées ou une transaction annulée pour les modifications de démonstration.
- Vérifier que la recherche par nom, le tri clavier et les résultats après actualisation fonctionnent. Une fiche ouverte depuis le ministère revient à la consultation filtrée.
- Sur un dossier confidentiel, contrôler les données réellement envoyées et les restrictions serveur avant assignation. Après dépôt, vérifier le verrouillage et le relais de saisie selon la date.

### Écarts encore ouverts dans les phases 1 à 3

- Les textes éditoriaux, menus et médias sont issus de la base. Plusieurs libellés publics sont encore littéraux dans les vues. L’exigence de contenu public entièrement dynamique reste à vérifier.
- L’équipe est affichée et le porteur est ajouté à la création. La phase 6 ajoute les membres et leurs rôles. La gestion complète des pièces depuis la fiche reste à compléter.
- Les causes structurées d’abandon et de non-soumission et le suivi détaillé de l’établissement restent ouverts. Vérifier aussi le contrôle serveur du budget selon la nature et le programme.
- La consultation couvre l’année. La période libre et la définition exacte des partenaires actifs restent à confirmer. Vérifier les volumes de données de démonstration table par table avant livraison.
- Les tests de navigation ne valident pas à eux seuls les écritures de soumission, de retour, de téléversement ou le cycle complet de validation d’un compte.

## Phase 4 — Tableaux de bord

- Garder la sélection dans l’URL et entre les onglets. Réinitialiser uniquement les filtres. Prévoir un retour à l’espace personnel.
- Afficher le numérateur et le dénominateur avec chaque taux. Distinguer zéro, taux non calculable et sélection vide.
- Accompagner chaque graphique d’un tableau de valeurs accessible au clavier, ouvert sans JavaScript. Utiliser des légendes chiffrées et des libellés sur plusieurs lignes sur mobile.
- Signaler le chargement et le résultat du filtrage dans une zone de statut. En cas d’échec, conserver les résultats précédents. Détruire les anciennes instances Chart.js avant de remplacer les données.
- Vérifier les deux vues à 390 et 1360 px, y compris les motifs longs, le détail des avis et les sélections sans dossier.

## Espaces personnels et graphiques — revue des phases 1 à 4

La revue du code de Project-TDW a porté sur le menu catégorisé de includes/admin_header.php, les onglets de UserDashboard.php et les barres chiffrées de ProjectStats.php. Reprendre ces principes en conservant les composants PHP et la palette du projet.

- Réutiliser EspaceLayoutView. Définir la rubrique active dans le contexte, afficher uniquement les tâches du profil et conserver le menu public. Sur petit écran, « Rubriques » déplie le menu personnel. Sans JavaScript, les liens restent visibles.
- Garder une tâche principale par page. Déclarer un dossier et consulter les archives ont chacun une destination. Les rubriques « En préparation » et « Déjà soumis » affichent leurs effectifs. « À assigner » peut recouper « En préparation ». Ne pas additionner ces compteurs.
- Transmettre la catégorie à la fiche, valider sa valeur et reconstruire le retour interne. Conserver le retour spécifique de la consultation nationale.
- Distinguer le bilan, les répartitions et les difficultés. Conserver année, région, établissement et programme dans les liens après un filtrage Ajax.
- Afficher les valeurs en bout de barre et le total des segments visibles au centre de l’anneau. Sur les répartitions, synchroniser l’indicateur des trois graphiques de projets. Les graphiques de partenaires et les tableaux gardent leurs propres unités.
- Tester les profils porteur, gestionnaire, Ministère et administrateur, le clavier, le menu mobile, les retours depuis une fiche et les filtres vides avant d’ajouter une rubrique.

## Phase 5 — Carte des collaborations

- Placer « Carte mondiale » dans « Analyse nationale » et proposer un accès depuis les partenaires de la consultation.
- Utiliser les onglets Monde et continents représentés. Afficher la légende, les nombres exacts et les liens de pays à côté de la carte. Une couleur seule ne suffit pas pour comparer les effectifs.
- Garder le défilement de la page à la molette. Fournir les commandes de zoom et de recentrage. Relier les repères et les pays à la même destination que les liens utilisables au clavier.
- Sur mobile, présenter la fiche partenaire avant la carte. Depuis une fiche projet, revenir au partenaire ou au pays d’origine.
- Tester un pays à plusieurs partenaires, un projet partagé, les erreurs réseau, le refus d’accès et les sélections incohérentes.

## Phase 6 — Administration et suivi personnel

- Référence Project-TDW relue dans AdminUsersView, UsersFilter, SettingsView, MemberController et ProjectController. Reprendre la séparation recherche, actions par ligne, confirmation et configuration. Les réservations, équipements, publications et événements du laboratoire restent hors périmètre. Le contact passe par le mailto prévu au sujet.
- Rendre la création visible à côté du titre. Conserver les filtres au retour. Séparer les changements d’état des modifications de profil. Expliquer le maintien de la suspension après restauration.
- Distinguer les opérations personnelles, les adhésions et l’administration. Préserver l’accès aux actions sur téléphone avec des lignes empilées et un sélecteur de rubrique. Garder les liens sans JavaScript.
- Prévisualiser les couleurs et refuser celles qui rendent le blanc illisible. Afficher les médias actuels et éviter de perdre les valeurs saisies en cas d’erreur. Ne jamais réafficher les mots de passe.
- Faciliter la comparaison entre la publication et son résultat public. Conserver une destination de retour sur la fiche et depuis les notifications.
- Pour les sauvegardes, expliquer le format, la portée, les médias exclus et la création d’une base séparée. Retirer les contrôles interactifs de l’impression.
