# Requirements Analysis — Projet TDW 2CS-SIL (2026/2027)

> Sources, by priority: **(1) professor's answers/clarifications & course sprints (Courses 1–6)** >
> **(2) subject PDF** *"Plateforme nationale de suivi et d'aide à la décision pour les projets de coopération et de
> recherche internationaux"* > (3) our working assumptions.
> This file is the **single source of truth** for agents.

## 1. Goal in one sentence

A national platform for tracking and decision support on **university cooperation & international research projects**,
with **three spaces**: a **porteur (researcher) space**, a **management & administration interface**, and a
**ministry space for consultation and analysis** (national table, dashboards, failure analysis, partners, world map).

## 2. Actors

| Actor | Space | Main capabilities |
|---|---|---|
| Visitor | Public | Dynamic public home page & pages (presentation, programmes, open calls, news, video, contact); registration (institutional e-mail only) & login. |
| **Porteur / chercheur** — `user/user` | Porteur space | Declares intentions (including **confidential** ideas with minimal details); moves them himself to *brouillon* then *préparation*; fills project details & team members from the brouillon; can directly declare a project or an already-made submission; enters **external feedback** (acceptance, revision request, refusal + reason) within a deadline; **archives and restores** his own items; follows his history. |
| **Gestionnaire** (establishment) | Management interface | Pre-seeded for at least 3 establishments (e.g. **ESI**, **ESTIN**, **USTHB**); approves researchers joining the establishment; assigns/acknowledges confidential intentions and follows the establishment's projects; takes over feedback/refusal-reason entry when the porteur misses the deadline. |
| **Ministère** | Ministry space | Consolidated national consultation, filters, dashboards, failure & partner analysis, world map. Transmits establishment accounts created by admin to establishments. |
| **Administrateur** — `admin/admin` | Administration | Creates establishment (gestionnaire) accounts; configures admissible institutional e-mail domains & blacklisted public providers; manages **portées** and **natures**, programmes, calls, regions, causes, countries, deadlines, and **all dynamic public content & images** (menus, slideshow, news, video, pages). |

## 3. Clarifications & Course Specifications (Consolidated)

### 3.1 Strict AI Policy (Course 1, p. 53 — CRITICAL)
- Direct blind code generation by AI without understanding is **prohibited**; repetitive/boilerplate assistance, Q&A, and debugging are permitted.
- **A correct feature is ONLY graded if the student can explain every line without ambiguity. Unexplained AI-generated code receives 0/20.**
- Consequence for agents: keep code clean, modular, atomic, and idiomatic to the course slides (PDO `prepare`/`bindValue`/`execute`, `PDO::ATTR_EMULATE_PREPARES => false`, `htmlspecialchars`, jQuery `$.ajax`, explicit OOP classes for Model, View, and Controller). Always provide clear study explanations.

### 3.2 Public Home Page & Course Sprints (Objectifs 1–9)
The project extends the semester's lab objectives. All public pages and images must be **100% dynamic** (stored in DB / `uploads/`), following the structure built across the course PDFs:
- **Sticky Top Horizontal Navigation Bar** (Objectif 1 & 3, Course 6):
  - Distinct background color, **always visible on scroll** (`position: sticky` / `fixed`).
  - Level-1 items dynamically loaded from DB (seeded with the course structure: *Accueil / Home*, *Appels / Calls*, *Projets / Project*, *Mobilité / Mobility*, *À propos / About*, *Contact*, plus auth links).
  - **Level-2 dropdown submenus** appear **only on mouse hover** over the parent item (e.g. *Calls* → Horizon Europe, Erasmus+, PRIMA; *Projets* → Horizon, CBHE, PNR, CNEPRU; *Mobilité* → Nationale, Erasmus, Échange).
- **Page Title & Diaporama (Slideshow)** (Objectif 1, 2 & 4, Course 6):
  - Prominent stylized page title + platform description (dynamic from DB).
  - **4-image (or N-image dynamic) horizontal slideshow**: full page width with **5% side margins**, images separated by a **2% black gap**, scrolling **left-to-right at a slow speed in an infinite loop**, and **pausing on mouse hover** (`animation-play-state: paused`).
- **Dynamic Sections on the Home Page** (Objectif 1, 5, 6, 7, 8):
  - Featured open calls / programmes & latest news.
  - **Project Team / Members table** example or section demonstrating **merged common cells** (`rowspan` / `colspan` for shared grade/role, per Objectif 1.5), **dotted borders**, **light-grey first row & first column**, **alternating row colors** (Objectif 2), and **jQuery column sorting & searching** (Objectif 6).
  - **Project Proposal / Intention entry point**: the form is **only visible/accessible to authenticated users** (Objectif 7), offering *Enregistrer brouillon (Save Draft)* and *Soumettre (Submit)* actions, programme & call selection, partners, support needs, and document uploads (Objectif 1.4).
  - **Embedded HTML5 `<video>`** (dynamic source from DB / `uploads/demo/`) on the home page (Objectif 1.6).
  - **Footer** with dynamic contact information and a **`mailto:` contact link** (Objectif 1.7).
  - **Responsive design** adapted to smartphones (`@media` queries + Flexbox, Objectif 4).

### 3.3 Intentions, Confidential Projects & Lifecycle
- **Intention**: an idea declared by a porteur considering an application, possibly expressing support needs. Contact and accompaniment take place **outside the platform**.
- **Confidential project**: when a porteur fears his idea might be stolen before official assignment, he declares it as **confidential** — entering essentially **only the title and classification (portée + nature)** with no sensitive details until it is officially assigned to him, after which he fills in the rest.
- **Porteur-driven transitions**: the porteur himself declares `intention → brouillon → préparation → soumis`. Full details are filled starting at *brouillon*. He can also **directly declare a project or an already-made submission** without starting from an intention.
- **Archive & restore**: **never delete** business rows. **Only the porteur can archive and restore his own non-submitted items** (intentions / drafts / projects). Once submitted, core project data is locked against edits.

### 3.4 Classification — Two Admin-Managed Axes (Single Nature)
- **Portée** (admin-managed table, initially: *Nationale*, *Internationale*).
- **Nature** (admin-managed table, initially seeded from the subject/course: *Recherche*, *Conception*, *Coopération*, *Mobilité*, *Formation*).
- **A project has ONE `portée` and ONE `nature`** (1–N foreign keys on `projet`, not many-to-many).
- *(Open point for later)* Exact definition/handling of *mobilité ECM* (whether a specific nature row with `budget_requis = 0` or a programme).

### 3.5 Budget
- **Optional** when the project's nature/programme does not require one (e.g. mobilité / ECM).
- Otherwise, record an **estimated budget** only; final amounts are negotiated with the funder outside the platform.

### 3.6 External Feedback & Refusal Reasons
- After submission, the porteur has a **deadline** to enter the external feedback: **acceptation**, **demande de révision**, or **refus** (with the refusal reason communicated by the external body, e.g. *Conseil européen*, plus evaluator comments/recommendations).
- If missing once the deadline expires, the **gestionnaire takes over** and records the feedback / refusal reason. (Exact start point & duration of the deadline left open for later — configurable parameter in the meantime.)

### 3.7 Accounts (Establishments & Researchers)
- **Establishment accounts**: created by the **admin** (transmitted by the ministry). Seed data includes **at least 3 valid establishment gestionnaire accounts**: **ESI**, **ESTIN**, and **USTHB**.
- **Researcher registration**:
  1. Blocks ordinary personal e-mail providers (**Gmail, Yahoo, Outlook, Hotmail, Live, ProtonMail, iCloud…**).
  2. Checks against the **admin-configurable list of accepted institutional domains** (e.g. `esi.dz`, `estin.dz`, `usthb.dz`, …).
  3. Sends a confirmation e-mail; unconfirmed accounts after **24 hours** are **deleted** (lazy purge — the sole sanctioned exception to no-delete).
  4. Membership in the establishment also requires **approval by that establishment's gestionnaire**.
  5. **Demo credentials `admin/admin` and `user/user` must always remain valid and pre-confirmed/approved** for the professor (login by username or e-mail so `admin` and `user` work out of the box).

### 3.8 Approved Technologies & Local WampServer Environment
- **Core stack**: HTML5, CSS3, PHP 8.x (OOP, MVC with classes for Model, View, and Controller, PDO), JavaScript, jQuery, Ajax, MySQL on **WampServer**.
- **Professor-approved external libraries/datasets** (vendored locally in `assets/vendor/` and `assets/data/` so no CDN/build step is required):
  - **jQuery** (DOM & Ajax)
  - **Leaflet** + **OpenStreetMap** tiles (interactive world map)
  - **Chart.js** (dashboard & failure analysis charts)
  - **Natural Earth 1:110m countries GeoJSON** (country boundaries & continent→country navigation)
  - **Bootstrap** / **Tailwind** (approved by the professor; note: custom CSS rules from Objectifs 2–4 like the CSS `@keyframes` diaporama, sticky hover dropdowns, and dotted/striped table styles must still be clearly demonstrated in our modular CSS).
- **Database**:
  - Name: **`TDW`** · User: **`root`** · Password: **`''` (empty)** · Collation: **`utf8mb4_bin`** (professor confirmed `utfmb4_bin` was a typo in the PDF).
  - Local WampServer (`C:\wamp64`) is running Apache 2.4.71 (port `80`), PHP 8.x, and MySQL 9.7.4 on **`127.0.0.1:3308`** (with database `tdw` in `utf8mb4_bin` already reachable). Host and port live in `app/config/` so switching between `3308` and `3306` is a one-line change.

## 4. The Main Work Streams ("Volets")

Grading: 7 functional modules = **19 pts** + **1 pt** innovation = 20 pts.

| # | Volet | Pts | Key requirements |
|---|---|---|---|
| 1 | **Gestion & classification des projets** | 3 | Two admin-managed axes: **1 portée** × **1 nature**. Confidential declaration option (title + type only until official assignment). Link to établissement, région, programme/appel, porteur. Dates, team members, partners, **optional/estimated budget**, documents. Porteur declares submission & outcome; direct declaration allowed. History tracking. **Editable only before `soumis`. No delete — porteur can archive & restore his items.** |
| 2 | **Cycle de vie & analyse des échecs** | 3 | Stages: intention → brouillon → préparation → soumis → évaluation → accepté / révision demandée / refusé (+ abandonné). Identify unrealised intentions & unsubmitted drafts. Reasons for abandon / non-submission / refusal (external body's motif). Feedback deadline with gestionnaire takeover. Evaluator comments & recommendations. Progress history timeline. |
| 3 | **Interface nationale de consultation & filtrage** | 3 | National consolidated table (ministry space). Search by title, établissement, porteur, programme. Combinable Ajax filters (portée, nature, statut, période, région, établissement, résultat…). Project detail + comments. Global or per-establishment view. **Open calls first; closed calls of previous years only on demand.** |
| 4 | **Tableau de bord national** | 3 | Dynamic Chart.js + KPI dashboard: intentions, drafts in prep / unsubmitted, submitted, accepted / refused / pending; intention→submission transformation rate; acceptance rate; breakdowns by programme, établissement, région, année; partners per region & country. Cards, histograms, pies, evolution curves, **pipeline**. |
| 5 | **Causes d'échec & besoins d'accompagnement** | 2 | Rank causes of non-submission & refusal, most frequent reasons, compare across programmes & establishments, analyse support needs expressed by porteurs, display evaluator comments/recommendations, Chart.js graphs + summary tables. |
| 6 | **Partenaires internationaux** | 2 | Partner: nom, pays, continent, ville, établissement associé. Link to projects (**add only if not already existing** — case-normalised dedup on `utf8mb4_bin`). Counts per country & continent, most active partners, distinguish submitted vs accepted collaborations, filter by pays, programme, établissement, période. |
| 7 | **Carte mondiale interactive** | 3 | **Leaflet + OpenStreetMap + Natural Earth 1:110m GeoJSON**: zoom/pan, highlight countries with partners, partner/project counts per country, **continent → country navigation**, click country/marker → partners & projects + links to detail sheets (e.g. Europe → Sweden). |
| ★ | Innovation / initiative | 1 | QR codes on project sheets, CSV/print export, deadline early-warning alerts, ministry-questions quick answers. |

## 5. Hard Constraints & Penalties Checklist

| Constraint | Penalty |
|---|---|
| Database named **`TDW`**, MySQL user **`root`**, password **empty** | −1 |
| DB **and every table** use collation **`utf8mb4_bin`** | −1 |
| App account **`admin` / `admin`** (lowercase) works | −1 |
| App account **`user` / `user`** (lowercase) works | −1 |
| ≥ 3 **meaningful** rows per table (realistic Algerian context: ESI, ESTIN, USTHB…) | −1 |
| Individual work & **ability to explain every line of code** | **0/20** |
| MVC with **classes for Model, View, AND Controller** (Objectif 9, Course 6) | — |
| No `.htaccess`; PDO prepared statements (`ATTR_EMULATE_PREPARES = false`) + `htmlspecialchars` + server-side validation (Course 5) | — |
