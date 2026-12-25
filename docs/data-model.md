# Data model (draft — conceptual, no SQL yet)

> Conceptual draft to validate before writing `database/schema.sql` (blocked by P1 questions in
> [questions-prof.md](questions-prof.md)). Names are French, `snake_case`, singular. All tables `utf8mb4` + `utf8mb4_bin`.
> Business tables carry `archived_at` (archive instead of delete) and `created_at` / `updated_at`.

## Reference data (managed by admin)

| Entity | Key attributes | Notes |
|---|---|---|
| `role` | code, libellé | porteur, gestionnaire, ministere, admin |
| `region` | nom | Algerian regions (Q3) |
| `wilaya` | code, nom, region | optional depending on Q3 |
| `etablissement` | nom, sigle, type, wilaya/region, logo, lat/lng | Algerian universities / schools |
| `domaine_institutionnel` | domaine (e.g. `esi.dz`), etablissement, actif | allowed registration domains (Q19) |
| `domaine_interdit` | domaine (gmail.com, outlook.com, yahoo.fr…) | explicit blacklist of public providers |
| `continent` | nom | continent → country navigation (volet 7) |
| `pays` | nom, code ISO, continent, lat/lng | map |
| `programme_financement` | nom, organisme (e.g. Conseil européen), description | Erasmus+, PRIMA, Horizon Europe, PHC Tassili, PNR… |
| `appel` | programme, intitulé, année, date ouverture, date clôture | "open calls first" (volet 3) |
| `portee` | libellé | nationale, internationale (could be an ENUM column instead) |
| `nature` | libellé, budget_requis (bool) | recherche, conception, coopération, mobilité ECM (budget optional), formation… (Q2) |
| `statut` | code, libellé, ordre | intention, brouillon, preparation, soumis, evaluation, revision, accepte, refuse, abandonne |
| `cause_echec` | catégorie, libellé | éligibilité, partenaires, délais, budget, qualité scientifique, critères, autre |
| `type_besoin` | libellé | support need categories (volet 5) |
| `parametre` | clé, valeur | e.g. feedback deadline (days), confirmation delay (24 h) |

## Accounts

| Entity | Key attributes | Notes |
|---|---|---|
| `utilisateur` | login, email, mot de passe (hash), nom, prénom, role, etablissement, actif | |
| (in `utilisateur` or separate `confirmation_email`) | token (hashed), created_at, confirmed_at | unconfirmed after 24 h → **row deleted** (sanctioned exception to no-delete) |
| `adhesion` (or columns in `utilisateur`) | etablissement, statut (en_attente / approuvee / refusee), decided_by, decided_at | establishment approval |
| `courriel` (demo outbox, if Q21 says so) | destinataire, sujet, corps, envoyé_le | shows confirmation links during the demo |

## Core business data

| Entity | Key attributes | Relations |
|---|---|---|
| `projet` | titre, résumé, portée, dates (intention, soumission, décision attendue, décision, début, fin), **budget_estime (nullable)**, statut courant, **confidentiel** (Q4), **saisi_par** (porteur or gestionnaire), declared_directly (bool), archived_at | → appel/programme, → etablissement, → porteur |
| `projet_nature` | | projet ↔ nature (N–N if multiple natures allowed) |
| `historique_statut` | ancien, nouveau, date, commentaire | → projet, → utilisateur (author) |
| `retour_externe` | type (acceptation / revision / refus), organisme, date réception, motif de refus, commentaires & recommandations, **saisi_par**, **saisi_apres_delai** (bool) | → projet; gestionnaire entry only after the deadline |
| `projet_cause` | précision | projet ↔ cause_echec (abandon, non-submission, refusal) |
| `besoin_accompagnement` | description | → projet (intention), → type_besoin |
| `document` | nom, chemin, type MIME, taille | → projet |
| `partenaire` | nom, ville, site web, logo, nom_normalise | → pays (dedup on normalised name + country, Q5) |
| `projet_partenaire` | rôle | projet ↔ partenaire |

## Public / dynamic content (admin)

| Entity | Purpose |
|---|---|
| `diapositive` | Home slideshow |
| `actualite` | News |
| `page` | Editable static pages (about, contact) |

## Seed data guidelines

- ≥ 3 **meaningful** rows per table; richer is better for the demo.
- Realistic Algerian context: real establishments (ESI, USTHB, Univ. Constantine 1, Oran 1, Tlemcen…) with their real e-mail domains,
  real programmes, real foreign universities on several continents (e.g. KTH & Lund in Sweden for the professor's example).
- Cover every status (incl. revision, abandon, direct declarations, overdue feedback taken over by a gestionnaire, confidential project),
  every failure cause, several years, mobilité ECM projects without budget.
- Mandatory accounts: `admin/admin`, `user/user` (hashed, confirmed, approved).
