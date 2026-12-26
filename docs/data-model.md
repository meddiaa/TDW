# Data Model (Validated Conceptual Schema — Ready for Phase 1 SQL)

> Naming: French, `snake_case`, singular.
> Database: **`TDW`**, character set `utf8mb4`, collation **`utf8mb4_bin`** on database **and every table**.
> Business tables never delete rows (`archived_at DATETIME NULL`). Every table will be seeded with **≥ 3 meaningful rows**.

## 1. Reference & Configuration Tables (Admin-Managed)

| Table | Key columns | Notes & initial seed (≥ 3 rows each) |
|---|---|---|
| `role` | `id_role`, `code`, `libelle` | `admin`, `ministere`, `gestionnaire`, `porteur` (4 rows) |
| `region` | `id_region`, `nom` | Centre, Est, Ouest, Sud (4 rows) |
| `wilaya` | `id_wilaya`, `code`, `nom`, `id_region` | Alger (16), Béjaïa (06), Constantine (25), Oran (31), Tlemcen (13)… |
| `etablissement` | `id_etablissement`, `nom`, `sigle`, `type_etab`, `id_wilaya`, `logo`, `site_web`, `latitude`, `longitude`, `archived_at` | **ESI** (Alger), **ESTIN** (Béjaïa), **USTHB** (Alger), Univ. Constantine 1, Univ. Oran 1… |
| `domaine_email` | `id_domaine`, `domaine`, `type_regle` (`autorise` \| `interdit`), `id_etablissement` (nullable), `actif` | **Interdit**: `gmail.com`, `yahoo.com`, `yahoo.fr`, `outlook.com`, `hotmail.com`, `live.com`… **Autorisé** (admin-configurable): `esi.dz` (→ ESI), `estin.dz` (→ ESTIN), `usthb.dz` (→ USTHB), `umc.edu.dz`, `univ-oran1.dz`… |
| `continent` | `id_continent`, `code`, `nom` | Europe, Afrique, Asie, Amérique du Nord, Amérique du Sud, Océanie |
| `pays` | `id_pays`, `code_iso3`, `code_iso2`, `nom`, `id_continent`, `latitude`, `longitude` | Matches Natural Earth `ADM0_A3` / `ISO_A3` codes (Suède `SWE`, France `FRA`, Espagne `ESP`, Allemagne `DEU`, Tunisie `TUN`, Canada `CAN`…) |
| `portee_projet` | `id_portee`, `code`, `libelle`, `actif` | **Admin-managed**. Seeded with: *Nationale*, *Internationale*, * Régionale / Bilatérale* (≥ 3 rows, with Nationale & Internationale primary). *(Or 2 rows if strict special case — subject explicitly allows "sauf cas particulier" for 2-value dimensions.)* |
| `nature_projet` | `id_nature`, `code`, `libelle`, `budget_requis` (bool), `actif` | **Admin-managed**. Seeded from subject & course: *Recherche* (`1`), *Conception* (`1`), *Coopération* (`1`), *Mobilité* (`0` — covers ECM), *Formation* (`1`). **A project has ONE `id_nature`.** |
| `programme_financement` | `id_programme`, `code`, `nom`, `organisme`, `id_portee`, `budget_requis` (bool), `description`, `archived_at` | Horizon Europe (Conseil européen / CE), Erasmus+ (incl. Mobilité ECM / CBHE), PRIMA, PHC Tassili, PNR, CNEPRU/PRFU |
| `appel_projet` | `id_appel`, `id_programme`, `code`, `intitule`, `annee`, `date_ouverture`, `date_cloture`, `statut_appel`, `description` | Supports "open calls first, closed calls of previous years on demand" (Volet 3) |
| `statut_projet` | `id_statut`, `code`, `libelle`, `ordre_pipeline`, `verrouille_edition` (bool) | `intention`, `brouillon`, `preparation`, `soumis` (locks edits), `evaluation`, `revision_demandee`, `accepte`, `refuse`, `abandonne` |
| `cause_echec` | `id_cause`, `categorie` (`non_soumission` \| `refus` \| `les_deux`), `code`, `libelle` | Éligibilité, Manque de partenaires, Délais dépassés, Budget inadéquat, Qualité scientifique, Critères d'évaluation |
| `type_besoin` | `id_type_besoin`, `libelle`, `description` | Recherche de partenaires, Montage budgétaire, Rédaction scientifique, Vérification d'éligibilité |
| `parametre_site` | `cle`, `valeur`, `description` | `titre_site`, `description_site`, `email_contact`, `video_accueil`, `delai_confirmation_heures` (`24`), `delai_retour_jours` (`30`) |

## 2. Accounts & Security Tables

| Table | Key columns | Notes |
|---|---|---|
| `utilisateur` | `id_utilisateur`, `login` (unique), `email` (unique), `mot_de_passe` (`password_hash`), `nom`, `prenom`, `grade`, `id_role`, `id_etablissement` (nullable), `email_confirme_le` (nullable), `token_confirmation` (nullable), `statut_adhesion` (`en_attente` \| `approuvee` \| `refusee`), `approuve_par` (nullable), `approuve_le` (nullable), `actif`, `archived_at`, `version_session`, `photo`, `created_at` | **Mandatory accounts**: `admin`/`admin` and `user`/`user` (pre-confirmed & approved). **Establishment gestionnaire accounts**: `gest_esi`, `gest_estin`, `gest_usthb`. **Ministry account**: `ministere`. Unconfirmed accounts (`email_confirme_le IS NULL` and `created_at < NOW() - 24h`) are deleted by lazy purge. |
| `courriel_simulation` | `id_courriel`, `destinataire`, `sujet`, `corps_html`, `lien_action`, `lu`, `created_at` | Local WampServer demo outbox so e-mail confirmation links can be tested/shown live during defense even without external SMTP. |

## 3. Core Project, Lifecycle & International Partner Tables

| Table | Key columns | Relations & business rules |
|---|---|---|
| `projet` | `id_projet`, `code_interne`, `titre`, `acronyme`, `resume` (nullable when confidential), **`id_portee`** (FK), **`id_nature`** (FK — **single nature**), `id_programme` (FK, nullable at intention), `id_appel` (FK, nullable), `id_etablissement` (FK), `id_porteur` (FK `utilisateur`), `id_statut` (FK), **`est_confidentiel`** (bool), **`officiellement_assigne`** (bool), `assigne_par` (nullable), `assigne_le` (nullable), `mode_declaration` (`intention` \| `direct_projet` \| `direct_soumission`), `budget_estime` (DECIMAL, **nullable**), `devise` (`DZD` \| `EUR`), `date_intention`, `date_soumission`, `date_decision_attendue`, `date_decision`, `date_debut`, `date_fin`, **`archived_at`** (nullable — **porteur only**), `created_at`, `updated_at` | Editable only while `statut_projet.verrouille_edition = 0` (before `soumis`, or when unlocked for revision). Confidential projects only require `titre`, `id_portee`, `id_nature` until `officiellement_assigne = 1`. |
| `membre_projet` | `id_membre`, `id_projet`, `id_utilisateur` (nullable), `nom_complet`, `grade` (Professeur, MCA, MCB, Doctorant…), `role_projet` (Porteur, Co-porteur, Chercheur associé…), `etablissement_origine`, `ordre_affichage`, `archived_at` | Supports the **project members table with merged common grade/role cells** (Course 2 Objectif 1.5). |
| `historique_statut` | `id_historique`, `id_projet`, `id_ancien_statut` (nullable), `id_nouveau_statut`, `id_auteur` (`utilisateur`), `commentaire`, `created_at`, `lu_porteur_le`, `masque_porteur_le` | Complete audit trail & visual timeline (Volet 1 & 2). |
| `retour_externe` | `id_retour`, `id_projet`, `decision` (`acceptation` \| `revision` \| `refus`), `organisme_externe` (e.g. Conseil européen), `date_retour`, `motif_refus` (text), `commentaires_evaluateurs`, `recommandations`, `saisi_par` (`utilisateur`), `saisi_par_relais_gestionnaire` (bool), `created_at` | Entered by porteur before deadline, or by gestionnaire once deadline expires (`saisi_par_relais_gestionnaire = 1`). |
| `projet_cause_echec` | `id_projet`, `id_cause`, `type_echec` (`abandon` \| `non_soumission` \| `refus`), `precision_motif`, `created_at` | Links refusals, abandoned intentions, and unsubmitted drafts to structured failure causes for Volet 2 & 5 analytics. |
| `besoin_accompagnement` | `id_besoin`, `id_projet`, `id_type_besoin`, `description`, `priorite`, `created_at` | Expressed by porteurs at intention/draft stage; analysed nationally in Volet 5. |
| `document_projet` | `id_document`, `id_projet`, `nom_original`, `nom_stocke`, `chemin`, `type_document` (canevas, budget, lettre_partenaire, decision…), `mime_type`, `taille_octets`, `uploaded_by`, `created_at` | Metadata in DB, files in `uploads/documents/` (demo files in `uploads/demo/`). |
| `partenaire` | `id_partenaire`, `nom`, `nom_normalise` (lowercase trimmed for case-insensitive dedup under `utf8mb4_bin`), `id_pays`, `ville`, `etablissement_associe`, `type_partenaire` (Université, Centre de recherche, Entreprise, ONG), `site_web`, `logo`, `latitude`, `longitude`, `archived_at`, `created_at` | **Unique constraint / check on `(nom_normalise, id_pays)`**: only created if it does not already exist (Volet 6). |
| `projet_partenaire` | `id_projet`, `id_partenaire`, `role_partenaire` (Coordinateur, Partenaire scientifique, Partenaire associé), `date_ajout`, `archived_at` | Links international partners to projects (Volet 6 & 7). |

## 4. Dynamic Public Interface Tables (100% Dynamic Home Page & Content)

| Table | Key columns | Purpose (Course Objectifs 1–4 & Subject p. 1) |
|---|---|---|
| `menu_navigation` | `id_menu`, `id_parent` (nullable), `titre`, `url`, `ordre`, `espace` (`public`, `porteur`, …), `actif` | Feeds the **sticky top horizontal menu** and its **level-2 hover dropdowns** dynamically (Home/Accueil, Calls/Appels → Horizon/Erasmus/Prima, Project/Projets → Horizon/CBHE/PNR/CNEPRU, Mobility/Mobilité → National/Erasmus/Exchange, About, Contact). |
| `diapositive` | `id_diapo`, `titre`, `sous_titre`, `chemin_image`, `lien_cible`, `ordre`, `actif` | Feeds the **4-image CSS diaporama** on the home page (images stored in `uploads/demo/`). |
| `page_publique` | `id_page`, `titre`, `contenu`, `chemin_image`, `ordre`, `publie`, `archived_at` | Guides publiés en pied de page. |
| `actualite` | `id_actualite`, `titre`, `resume`, `contenu`, `chemin_image`, `date_publication`, `publie`, `archived_at` | Dynamic news / announcements on the public home page. |

Les paramètres de phase 6 incluent les couleurs, le logo, le nom court, les titres de section, le bouton de déclaration, le texte de pied de page et la limite des actualités. Voir [la migration incrémentale](../database/phase6.sql).
