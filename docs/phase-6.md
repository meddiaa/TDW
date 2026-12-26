# Phase 6 — Administration et suivi

## Démonstration en cinq minutes

1. Se connecter comme administrateur et ouvrir [Utilisateurs](http://localhost/Projet_vf/index.php?c=compte&a=liste). Filtrer par établissement et rechercher un nom. Créer un gestionnaire avec son courriel et son établissement. Les profils nationaux ne demandent aucun établissement.
2. Ouvrir [Mon compte](http://localhost/Projet_vf/index.php?c=compte&a=index) avec un compte ordinaire. Modifier le nom, le grade ou la photo. Confirmer les changements d’identifiant et de mot de passe avec le mot de passe actuel. Les accès admin/admin et user/user restent fixes pour l’évaluation.
3. Ouvrir [Accueil et apparence](http://localhost/Projet_vf/index.php?c=admin&a=index). Tester l’aperçu des couleurs puis les valeurs d’origine. Les onglets permettent de créer une actualité, publier un guide en pied de page, organiser quatre diapositives et régler les menus à deux niveaux.
4. Ouvrir [Référentiels](http://localhost/Projet_vf/index.php?c=admin&a=gestion). Retrouver domaines, portées, natures, programmes, appels, territoires, établissements, causes et besoins.
5. Dans la consultation nationale, filtrer sur « mobilité », exporter les résultats et imprimer une fiche. Avec un porteur, ouvrir les notifications, puis un dossier modifiable pour montrer l’équipe et les partenaires.

## Installation et données

Sur la base locale existante, la migration a déjà été appliquée. Pour un autre poste sous phase 5, sauvegarder la base puis appliquer une seule fois [phase6.sql](../database/phase6.sql) dans TDW. Pour une installation vide, utiliser [TDW.sql](../database/TDW.sql) ou schema.sql puis seed.sql. Le script complet recrée les tables. Ne pas le réimporter sur une base à conserver.

Dans [Sauvegardes](http://localhost/Projet_vf/index.php?c=sauvegarde), le SQL s’importe dans une base vide. Le JSON est destiné à la restauration depuis l’interface avec la même structure et le même ordre des colonnes. La limite de restauration est de 5 Mo, sous réserve des limites PHP. La copie créée porte un nom unique tdw_copie_… et se consulte dans phpMyAdmin. L’application continue d’utiliser TDW. Les sauvegardes contiennent des informations privées et doivent rester hors du dépôt. Conserver séparément le dossier uploads.

## Points de soutenance

- **CompteController et CompteModel.** Les rôles sont contrôlés côté serveur. Les requêtes préparées lient les données des formulaires. password_verify vérifie l’ancien secret et password_hash enregistre le nouveau. Le routeur contrôle la version de session à chaque requête. Un changement d’état incrémente cette version, ce qui empêche une ancienne session de reprendre après réactivation.
- **Saisie et Validator.** Saisie lit les champs POST administratifs et signale les valeurs absentes, trop longues ou hors limites. Validator conserve les règles communes, notamment pour les dates et les identifiants. Les attributs HTML complètent le contrôle PHP.
- **Administration.** Les noms de tables et de colonnes viennent du catalogue fermé AdminModel::SECTIONS. Un paramètre PDO peut représenter une valeur, pas un nom de table. Les réglages d’accueil sont écrits dans une transaction. Les couleurs doivent garder un contraste minimal de 4,5 avec le blanc.
- **Contenu.** ContenuModel sélectionne les actualités publiées dont la date est atteinte. Une page en brouillon ou archivée répond 404. Le logo, les images et la vidéo passent par Upload, qui contrôle extension, type MIME et taille puis génère un nom aléatoire.
- **Sauvegarde.** SauvegardeModel exporte les données en lecture transactionnelle. La restauration relit les structures locales, vérifie les clés du fichier et lie les valeurs lors de l’insertion. La création du schéma MySQL précède la transaction des données. Une erreur d’insertion peut laisser une base de copie vide. Utiliser uniquement une sauvegarde de confiance.
- **Fiche.** Le QR contient l’URL canonique sans jeton. Le script local encode les octets, ajoute les octets correcteurs Reed-Solomon et dessine les modules sur un canvas. Limite de 106 octets pour la version 5-L. Au-delà, l’adresse est affichée. Une adresse localhost ne fonctionne que sur le poste serveur. Après identification, la fiche vérifie à nouveau le droit d’accès.
- **Alertes et équipe.** ProjetModel::echeance sert au calcul des alertes et du relais. Les indicateurs de lecture et masquage du porteur ne suppriment aucun événement. EquipeModel verrouille le projet avec FOR UPDATE avant de modifier une association. Une suppression de lien reste réversible et ne retire pas le partenaire du répertoire.
- **CSV et impression.** Le lien d’export reprend les critères après le filtrage jQuery. Le contrôleur réutilise la recherche nationale. Les valeurs ressemblant à des formules sont préfixées et fputcsv protège les séparateurs. La règle @media print masque les commandes.

## Vérifications effectuées

- Import isolé du SQL complet, 30 tables en utf8mb4_bin, 9 comptes, 3 pages. Comparaison des colonnes avec la base de travail.
- Playwright MCP sur ordinateur et téléphone. Contrôle des retours, filtres, formulaires, affichage public, impression et accès par rôle. Les essais d’écriture ont utilisé une copie distincte avec PHP 8.5.13 et MySQL.
- Création, changement d’identifiant et de mot de passe, reconnexion, rôle, suspension dans une deuxième session, archivage, restauration et réactivation. Refus des identifiants protégés, des adresses personnelles pour les chercheurs, des images invalides et des jetons CSRF manquants.
- Modification des 16 rubriques du catalogue. Vérification du brouillon, de la publication, des dates futures, du logo, de la photo et des couleurs. Export SQL et restauration JSON dans une base distincte.
- Lecture et masquage des notifications. Ajout, modification et retrait d’un membre, protection du porteur, retrait et réassociation d’un partenaire sans doublon. Décodage indépendant du QR sur le poste de test, sans dépendance ajoutée à l’application.
