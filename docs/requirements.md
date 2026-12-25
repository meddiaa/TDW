# Requirements Analysis — Projet TDW 2CS-SIL (2026/2027)

> Source: professor's subject PDF *"Plateforme nationale de suivi et d'aide à la décision pour les projets
> de coopération et de recherche internationaux"*. This file is the **single source of truth** for agents.
> If something here conflicts with the PDF, the PDF wins — and the professor's interpretation wins over both
> (see [questions-prof.md](questions-prof.md)).

## 1. Goal in one sentence

A national web platform where **university establishments** prepare, classify, submit and record the outcome of
their projects, and where the **ministry** consolidates, filters, analyses (failures, partners) and visualises
everything (dashboards + interactive world map) to support **data-driven decision making**.

## 2. Actors (proposed — to confirm, see Q1)

| Actor | Interface | Main capabilities |
|---|---|---|
| Visitor | Public | Browse public pages (presentation, open calls, programmes, news — all dynamic). |
| Porteur (project holder) — `user/user` | Public / personal space | Create intentions & drafts, edit until submitted, attach documents/partners/budget, follow own history, express support needs. |
| Gestionnaire (establishment manager) | Back-office | Follow lifecycle of the establishment's projects, declare submission, record decision, reasons for abandon/refusal, evaluator comments. |
| Responsable ministériel | Ministry space | National table + search/filters, dashboard, failure analysis, partner analysis, world map (read/analysis). |
| Administrateur — `admin/admin` | Back-office | Everything: users/roles, reference data (types, programmes, calls, regions, establishments, failure causes, countries), public content & images. |

## 3. The main work streams ("volets")

Grading: 7 functional modules = **19 pts** + **1 pt** innovation = 20. Scale is "approximatif".

| # | Volet | Pts | Key requirements |
|---|---|---|---|
| 1 | **Gestion & classification des projets** | 3 | Types: national, international, recherche, coopération, mobilité, formation. Link to établissement, région, programme de financement, porteur. Store important dates, partners, budgets, documents. Declare effective submission + final decision via user accounts. Users follow their history. **Editable only while not submitted. No deletion — archive only.** |
| 2 | **Cycle de vie & analyse des échecs** | 3 | Stages: intention → draft → préparation → soumission → évaluation → acceptation / refus. Detect unrealised intentions and never-submitted drafts. Record reasons for abandon / non-submission / refusal. Keep evaluator comments & recommendations. Show progress history per project. Causes: éligibilité, manque de partenaires, délais, budget, qualité scientifique, critères d'évaluation. (Gestionnaire + admin accounts.) |
| 3 | **Interface nationale de consultation & filtrage** | 3 | National table. Search by title, établissement, porteur, programme. Filter by type, statut, période, région, établissement, résultat… **Combinable filters**. Project detail page + comments. Global results or one establishment. **Projects of open calls first; closed calls of previous years only on demand.** |
| 4 | **Tableau de bord national** | 3 | Counts: intentions, drafts (in prep / not submitted), submitted, accepted / refused / pending. Rates: intention→submission transformation, acceptance rate of evaluated projects. Breakdown by programme, établissement, région, année. Partners per region & per country. Visuals: stat cards, histograms, pie charts, evolution curves, **pipeline** representation. |
| 5 | **Analyse des causes d'échec & besoins d'accompagnement** | 2 | Classify causes of non-submission & refusal, most frequent reasons, compare by programme & établissement, analyse support needs expressed by porteurs, show evaluator comments/recommendations, charts + summary tables. |
| 6 | **Partenaires internationaux** | 2 | Partner: nom, pays, continent, ville, établissement associé. Link partners ↔ projects (**create partner only if it doesn't already exist**). Collaborations per country & continent. Most active partners (by shared projects). Distinguish collaborations that led to submitted / accepted projects. Filter partners by pays, programme, établissement, période. |
| 7 | **Carte mondiale interactive** | 3 | Zoom & pan world map. Countries hosting partners highlighted. Count of partners/projects per country. **Continent → country navigation.** Click country/marker → partners & projects. Link to partner / project detail. Suggested: **Leaflet + OpenStreetMap**. Example: Europe → Sweden → Swedish partner universities, Algerian establishments involved, joint projects. |
| ★ | Innovation / initiative | 1 | Free proposals (see ideas in [roadmap.md](roadmap.md#innovation-ideas-1-pt)). |

### Transversal volets (not graded separately but required everywhere)

- **T1 – MVC core**: classes for Model, View **and** Controller; generic reusable components (layouts, header/footer/menus, generic HTML table), centralised utility library, modular CSS.
- **T2 – Auth, roles & security**: sessions, password hashing, role-based access, CSRF, XSS escaping, prepared statements, safe uploads.
- **T3 – Public interface** for porteurs (ergonomic, responsive, CSS animations e.g. slideshow, dynamic menus).
- **T4 – Admin interface**: manage resources & interactions; **all information and images must be dynamic** (stored in DB / uploaded, not hard-coded).
- **T5 – Database & seed data**: relational schema, ≥ 3 **meaningful** rows per table, realistic Algerian context.
- **T6 – Deliverable**: GitHub repo + phpMyAdmin export, demo on **17/01/2027**.

## 4. Questions the final app must answer (acceptance test)

| Ministry question | Answered by |
|---|---|
| How many projects were envisaged, prepared, submitted, accepted, refused? | Volet 4 (+2) |
| Which establishments and regions are most active? | Volet 4, 3 |
| Which programmes have the best results? | Volet 4, 5 |
| Why are some projects never submitted? | Volet 2, 5 |
| Main reasons for refusal? | Volet 2, 5 |
| Which countries / partners collaborate most with Algerian establishments? | Volet 6, 7 |
| Which projects were done with a given partner or country? | Volet 6, 7, 3 |

## 5. Hard constraints & penalties (check before every demo)

| Constraint | Penalty |
|---|---|
| Database named **`TDW`**, user **`root`**, password **empty** | −1 |
| DB **and tables** use collation **`utf8mb4_bin`** (PDF typo: "utfmb4_bin") | −1 |
| Admin account **`admin` / `admin`** (lowercase) | −1 |
| User account **`user` / `user`** (lowercase) | −1 |
| ≥ 3 **meaningful** rows per table (nonsense data penalised) | −1 |
| Individual work only; third-party work | **0/20** |
| Must understand & explain every line (abusive AI use without understanding is penalised) | per feature |
| External libraries / tools **only with professor's prior approval** | — |
| MVC with **classes, including views** | — |
| Stack: HTML5, CSS3, PHP, JavaScript, jQuery, Ajax; WAMP or XAMPP (not CLI PHP/MySQL) | — |
| Avoid `.htaccess` unless generalisable and mastered → **no `.htaccess`** | — |
| Progress evaluated at **every session** → commit often | — |

## 6. Technical gotchas spotted while reading

1. **`utf8mb4_bin` is case- and accent-sensitive.** Searching "esi" won't match "ESI" with plain `LIKE`.
   Search must normalise (e.g. compare lowercase on both sides or use an explicit collation in the query).
   Same for partner deduplication ("add only if it doesn't exist"): normalise name + country before comparing.
2. **Windows MySQL lowercases database names** (`lower_case_table_names=1`), so `TDW` may appear as `tdw`.
   Always write `TDW` in scripts/config; mention it in the README.
3. **No deletion**: every business table needs an archive flag/date; UI must never offer "delete".
4. **Edit lock**: once a project reaches "soumis", core fields become read-only (only lifecycle/evaluation data
   continues to be added).
5. **"Open calls first"** implies a *call for proposals* (`appel`) entity with open/close dates linked to a programme.
6. **Map tiles need internet** (OpenStreetMap). Keep Leaflet + a country-borders GeoJSON locally in `assets/vendor` / `assets/data`
   so only tiles depend on the network.
7. All images (logos, slideshow, partner logos…) must come from DB/uploads → demo images must be committed in `uploads/demo/`.
