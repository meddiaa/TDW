# Roadmap

Deadline: **demo + final deliverable on 17/01/2027** (Course 1 p. 51: *Semaine 02/01 Séance projet*, *Semaine 09/01 Évaluation intermédiaire*, *Semaine 16/01 Évaluation finale — 5 min/étudiant*).
Agents: work one task at a time, keep commits small, update checkboxes, and explain every piece of code for the defense (Course 1 p. 53).

## Phase 0 — Scaffold, requirements & local WampServer check (25–26 Dec)
- [x] Read subject PDF & course slides (Courses 1–6), write [requirements.md](requirements.md)
- [x] Project folder structure, git repo, `.gitignore`, cross-agent `AGENTS.md`
- [x] Integrate professor's clarifications & answers (collation `utf8mb4_bin`, single nature, confidential projects, accounts, porteur-only archive/restore, approved libraries, dynamic home page structure)
- [x] Verify local WampServer (`C:\wamp64`, Apache :80, MySQL :3308, `TDW` DB) & finalize conceptual [data-model.md](data-model.md)

## Phase 1 — Foundations, Vendor Assets & Dynamic Public Home Page (26–31 Dec) · T1, T2, T3, T5
- [x] Download local copies of approved libraries/data into `assets/vendor/` & `assets/data/` (jQuery, Bootstrap/Tailwind, Chart.js, Leaflet, Natural Earth 1:110m countries GeoJSON)
- [x] Write & import `database/schema.sql` (`TDW`, `utf8mb4_bin` on DB and every table) + initial `database/seed.sql` (≥ 3 meaningful Algerian rows per table: **ESI, ESTIN, USTHB**, `admin/admin`, `user/user`, menus, slides, natures, portées, programmes, calls…)
- [x] MVC core classes (`app/config/`, separate `Database` PDO class with `ATTR_EMULATE_PREPARES = false`, base `Model`, `View`, `Controller`, `Router`, `Session`, `Auth`, `Csrf`, `Validator`, `Upload`) + `index.php`
- [x] Reusable OOP View components (`PublicLayoutView`, `EspaceLayoutView`, `NavbarView` sticky + hover level-2 dropdowns, `DiaporamaView` 4-image CSS `@keyframes` slideshow, generic `TableView` with jQuery sort & column search, `FooterView` with `mailto:`)
- [x] **Dynamic Public Home Page** (`AccueilController` + `AccueilView`) fulfilling Course Objectifs 1–6 (sticky menu, slideshow, description, calls/news, members/projects table with merged cells + dotted/grey/alternating CSS + jQuery sort/search, HTML5 video, footer)
- [x] Auth & Accounts (`AuthController` + `AuthView` — Course 6 Objectif 9): login (`admin/admin`, `user/user`, establishment gestionnaires), logout, researcher registration blocking Gmail/Yahoo/etc. + checking admin domain whitelist, 24 h email confirmation (with local demo outbox + lazy purge), establishment gestionnaire approval

## 🎯 Milestone 1 — Week of 02/01/2027 (*Séance projet*)
Foundations, DB `TDW` (`utf8mb4_bin`), dynamic public home page, and complete authentication/registration flows working.

## Phase 2 — Volets 1 & 2: Project Management, Confidential Ideas & Lifecycle (01–05 Jan) · 6 pts
- [x] Porteur space: declare intention (standard or **confidential**: title + portée + nature only until official assignment by gestionnaire), express support needs
- [x] Porteur transitions `intention → brouillon → préparation → soumis`, plus direct project / past-submission declaration
- [ ] Full project form & detail sheet (team entry and document management remain open): single `portée` + single `nature`, programme & call, dates, team members table, partners, documents upload, optional/estimated budget
- [x] Edit lock once `soumis`; **porteur-only archive & restore** (`archived_at`); full status history timeline
- [x] External feedback (`acceptation`, `revision_demandee`, `refus` + external body motif + evaluator comments/recommendations) with deadline & gestionnaire takeover
- [ ] Abandon / non-submission structured failure causes; gestionnaire establishment dashboard

## Phase 3 — Volets 6 & 3: International Partners & National Consultation (05–08 Jan) · 5 pts
- [x] International partners module: add-if-not-exists (case-normalised dedup on `utf8mb4_bin`), link to projects, partner stats & filters (country, continent, active partners, submitted vs accepted)
- [x] Ministry national consultation table: search (title, establishment, porteur, programme) + combinable Ajax filters (portée, nature, status, period, region, establishment, outcome) + **open calls first / closed calls on demand** + detailed project view

## Revue UI/UX des phases 1–3 (26 Dec)
- [x] Audit des parcours et des pages avec Playwright, comparaison UX du projet de référence et règles documentées dans [ui-ux-requirements.md](ui-ux-requirements.md)
- [x] Mutualiser les tableaux de dossiers et les notifications, corriger les retours filtrés, le menu mobile et les contrôles de confidentialité.
- [ ] Reprendre les écarts des phases 1–3 recensés dans [la revue](ui-ux-requirements.md#écarts-encore-ouverts-dans-les-phases-1-à-3) avant la validation du jalon.

## 🎯 Milestone 2 — Week of 09/01/2027 (*Évaluation intermédiaire du projet*)
Volets 1, 2, 3, and 6 fully functional and demonstrable across Porteur, Gestionnaire, and Ministère accounts.

## Phase 4 — Volets 4 & 5: National Dashboard & Failure/Support Analytics (09–12 Jan) · 5 pts
- [x] `StatistiqueModel` + JSON Ajax endpoints
- [x] National Dashboard (**Chart.js** + KPI cards + visual project pipeline): intentions, drafts, submitted, accepted/refused/pending, transformation & acceptance rates, breakdowns by programme, establishment, region, year, and partners by region/country
- [x] Failure causes & support needs analytics: rankings of non-submission & refusal motifs, programme/establishment comparisons, support needs expressed by porteurs, evaluator comments synthesis
- [x] Revue UX des phases 1 à 4 — navigation par rôle, déclaration séparée, listes de travail et graphiques comparatifs. Voir [les règles UX](ui-ux-requirements.md).

[Phase 4 — calculs, vérifications et soutenance](phase-4.md)

## Phase 5 — Volet 7: Interactive World Map of Collaborations (12–14 Jan) · 3 pts
- [x] **Leaflet + OpenStreetMap + Natural Earth 1:110m GeoJSON** interactive map: zoom/pan, choropleth/markers for partner countries, partner & project counts per country, **continent → country navigation** (e.g. Europe → Sweden → Swedish partner universities, Algerian establishments, joint projects), links to partner & project sheets

[Phase 5 — parcours de démonstration, calculs et vérifications](phase-5.md)

## Phase 6 — Admin Back-Office & Innovation Polish (14–15 Jan) · T4, ★
- [x] Complete Admin space: create establishment accounts, configure accepted/blocked email domains, manage `portée` & `nature` lists, programmes/calls, causes, and **all dynamic public content & images** (menus, diaporama slides, news, home video, site settings)
- [x] Innovation feature (1 pt): QR code on project detail sheets + CSV/printable export + deadline early-warning badges
- [x] Comptes, rôles, archives, contrôle des sessions, guides publics, thèmes, sauvegarde et restauration isolée.
- [x] Notifications de suivi du porteur et gestion de l’équipe et des liens partenaires sur dossiers modifiables.

[Phase 6 — démonstration, contrôles et soutenance](phase-6.md)

## 🎯 Milestone 3 — Week of 16/01 & 17/01/2027 (*Évaluation finale — 5 min/étudiant*)
- [ ] Rich, realistic Algerian seed data verified across every table (≥ 3 meaningful rows/table)
- [ ] Run [submission-checklist.md](submission-checklist.md), export final `database/TDW.sql` via phpMyAdmin, push clean repo to GitHub
- [ ] Defense study guide review (ensure 100% line-by-line mastery of every PHP/JS/SQL/CSS file)
