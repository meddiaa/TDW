# Data model (draft — conceptual, no SQL yet)

> Conceptual draft to discuss/validate before writing `database/schema.sql`.
> Names are French, `snake_case`, singular. All tables: `utf8mb4` + `utf8mb4_bin`. Business tables carry
> `archived_at` (archive instead of delete) and `created_at` / `updated_at`.

## Reference data (managed by admin)

| Entity | Key attributes | Notes |
|---|---|---|
| `role` | code, libellé | admin, ministere, gestionnaire, porteur |
| `region` | nom | Algerian regions (see Q3) |
| `wilaya` | code, nom, region | optional depending on Q3 |
| `etablissement` | nom, sigle, type, wilaya/region, logo, lat/lng | Algerian universities / schools |
| `continent` | nom | navigation continent → country (volet 7) |
| `pays` | nom, code ISO, continent, lat/lng | map markers / choropleth |
| `programme_financement` | nom, organisme, description, portée | e.g. Erasmus+, PRIMA, Horizon Europe, PNR, PHC Tassili |
| `appel` (call for proposals) | programme, intitulé, année, date ouverture, date clôture | "open calls first" (volet 3) |
| `type_projet` / `nature_projet` | libellé | national/international + recherche/coopération/mobilité/formation (see Q2) |
| `statut` | code, libellé, ordre | intention → … → accepté/refusé, abandonné |
| `cause_echec` | catégorie, libellé | éligibilité, partenaires, délais, budget, qualité scientifique, critères |
| `type_besoin` | libellé | support needs categories (volet 5) |

## Core business data

| Entity | Key attributes | Relations |
|---|---|---|
| `utilisateur` | login, mot de passe (hash), nom, email, actif | → role, → etablissement |
| `projet` | titre, résumé, dates (intention, soumission, décision, début, fin), budget demandé / accordé, statut courant, archivé | → appel/programme, → etablissement, → porteur (utilisateur), → type(s) |
| `historique_statut` | ancien statut, nouveau statut, date, commentaire | → projet, → utilisateur (author) |
| `projet_cause` | précision | projet ↔ cause_echec (N–N) |
| `evaluation` / `commentaire_evaluateur` | commentaire, recommandation, note?, date | → projet |
| `besoin_accompagnement` | description | → projet, → type_besoin |
| `document` | nom, chemin, type MIME, taille | → projet |
| `partenaire` | nom, ville, site web, logo | → pays, (→ etablissement associé, see Q4) |
| `projet_partenaire` | rôle (coordinateur, partenaire…) | projet ↔ partenaire (N–N) |

## Public / dynamic content (admin)

| Entity | Purpose |
|---|---|
| `diapositive` | Home slideshow (image, titre, lien, ordre) |
| `actualite` | News items (titre, contenu, image, date) |
| `parametre` / `page` | Site settings, editable static pages (about, contact) |

## Seed data guidelines

- ≥ 3 **meaningful** rows per table (penalty otherwise); richer is better for the demo.
- Realistic Algerian context: real establishments (ESI, USTHB, Univ. Constantine 1, Univ. Oran 1, Univ. Tlemcen…),
  real programmes (Erasmus+, PRIMA, Horizon Europe, PHC Tassili, PNR…), real foreign universities across several continents
  (e.g. KTH & Lund in Sweden to support the professor's example).
- Cover every status and every failure cause so dashboards and analyses are non-empty; spread over several years.
- Mandatory accounts: `admin/admin`, `user/user` (passwords stored hashed).
