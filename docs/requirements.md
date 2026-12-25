# Requirements Analysis — Projet TDW 2CS-SIL (2026/2027)

> Sources, by priority: **(1) professor's answers/clarifications** (section 3, and answers in
> [questions-prof.md](questions-prof.md)) > **(2) subject PDF** *"Plateforme nationale de suivi et d'aide à la décision
> pour les projets de coopération et de recherche internationaux"* > (3) our working assumptions.
> This file is the **single source of truth** for agents.

## 1. Goal in one sentence

A national platform for tracking and decision support on **university cooperation & international research projects**,
with **three spaces**: a **porteur (researcher) space**, a **management & administration interface**, and a
**ministry space for consultation and analysis** (national table, dashboards, failure analysis, partners, world map).

## 2. Actors

| Actor | Space | Main capabilities |
|---|---|---|
| Visitor | Public | Public pages (presentation, programmes, open calls, news — all dynamic); registration (institutional e-mail only) & login. |
| **Porteur / chercheur** — `user/user` | Porteur space | Declares intentions; moves them himself to *brouillon* then *préparation*; fills project details from the brouillon; can directly declare a project or an already-made submission; enters the **external feedback** (acceptance, revision request, refusal + reason) within a deadline; follows his history. |
| **Gestionnaire** (establishment) | Management interface | Approves researchers joining the establishment; takes over feedback/refusal-reason entry when the porteur misses the deadline; may enter a project for a porteur who wants to keep the idea confidential (scope to confirm, Q4); follows the establishment's projects. |
| **Ministère** | Ministry space | Consolidated national consultation, filters, dashboards, failure & partner analysis, world map. Transmits the establishment account to each establishment. |
| **Administrateur** — `admin/admin` | Administration | Users & roles, establishment accounts, institutional domains, reference data (natures, programmes, calls, regions, causes, countries), deadlines, public content & images. |

> The exact split of account creation between admin / ministère / gestionnaire is still open (Q15).

## 3. Professor's clarifications (received 25/12/2026)

### 3.1 Intentions & lifecycle
- An **intention** is an idea declared by a porteur who is considering applying and **may need help**.
  Contacting the porteur and any support happen **outside the platform** (the platform only records the intention and the expressed need).
- The **porteur himself** declares: intention → **brouillon** → **préparation**. Project details are filled **from the brouillon stage**.
- The porteur can also **directly declare a project or a submission already made**, without going through an intention.
- The course mentions **entry by the gestionnaire** when a porteur wants to keep his idea **confidential** → circumstances, collected data and visibility to be clarified (Q4).

### 3.2 Classification — two distinct axes
- **Portée**: nationale | internationale.
- **Nature**: describes the project, e.g. *recherche*, *conception* (course examples); subject also lists coopération, mobilité, formation.
  Full list and **multi-nature** possibility to be validated (Q2).

### 3.3 Budget
- **Optional** for **mobilité ECM** projects.
- For research and other projects that need one: record an **estimate** only. Final amounts are negotiated with the funder **outside the platform**.

### 3.4 External feedback & refusal reasons
- After submission, the porteur has a **deadline** to enter the feedback received: **acceptation**, **demande de révision**, or **refus**.
- If nothing is entered within the deadline, the **gestionnaire takes over**. Start point, duration and when the gestionnaire may act → Q16.
- On refusal, the porteur records the **reason given by the external body** (course example: *Conseil européen*).
  If the reason is missing at the deadline, the **gestionnaire must fill it**. Same deadline as the feedback? → Q17.
- **Keep history and reasons** for abandon, non-submission and refusal for **national analysis**. Exact scope of **archiving rights** → Q18.

### 3.5 Accounts (establishments & researchers)
- An account is created **for each university**; the **ministry transmits it** to the establishment
  (who creates it — "le gestionnaire" per the clarification —, to whom it is attached and how it is transmitted → Q15).
- Researcher **self-registration restricted to institutional e-mail addresses**; personal domains (Gmail, Outlook, Yahoo, …) are rejected.
  Admissible domains and who configures them → Q19.
- **Confirmation e-mail** on account creation. An account whose e-mail is **not confirmed within 24 h** of creation is **deleted**.
- Joining an establishment also requires **approval by that establishment's administration** (independent of the 24 h, which only concerns e-mail confirmation).

### 3.6 Evaluation constraints (restated)
- HTML5, CSS3, PHP, JavaScript, jQuery, Ajax per subject & courses. **Any framework / library / external tool needs prior approval** —
  including Leaflet + OpenStreetMap (suggested by the subject, still to be validated).
- **WampServer** for local development. On this machine **MySQL listens on `127.0.0.1:3308`** → the **port must be configurable** for the delivery.
- phpMyAdmin for import/export. Avoid a `.htaccess` whose portability isn't mastered → **no `.htaccess`**.
- DB **`TDW`**, MySQL user **`root`** (lowercase), **empty password**; app demo accounts **`admin/admin`** and **`user/user`**.
- Binary collation on DB and tables: subject prints "utfmb4_bin" → spelling **`utf8mb4_bin`** to confirm before creating the schema (Q14).
- ≥ 3 meaningful rows per table (unless special case); information and images fed dynamically.
- Follow **course 5** for **PDO prepared statements** and **server-side input validation**.
- Progress evaluated each session; demo & final deliverable **17/01/2027**; course 1 calendar (p. 51) lists the weeks of
  **2, 9 and 16 January** → confirm session-by-session deliverables (Q20).

## 4. The main work streams ("volets")

Grading: 7 functional modules = **19 pts** + **1 pt** innovation. Scale is "approximatif".

| # | Volet | Pts | Key requirements (subject + clarifications) |
|---|---|---|---|
| 1 | **Gestion & classification des projets** | 3 | Two axes: **portée** (national/international) × **nature** (recherche, conception, coopération, mobilité, formation… — Q2). Link to établissement, région, programme de financement, porteur. Important dates, partners, **estimated budget (optional for mobilité ECM)**, documents. Porteur declares submission and enters the outcome; direct declaration of an existing project/submission allowed. Users follow their history. **Editable only while not submitted. No deletion — archive only.** |
| 2 | **Cycle de vie & analyse des échecs** | 3 | Stages: intention → brouillon → préparation → soumission → évaluation → acceptation / **révision demandée** / refus (+ abandon). Detect unrealised intentions and never-submitted drafts. Reasons for abandon / non-submission / refusal (refusal reason = given by the external body). **Feedback deadline** with gestionnaire takeover. Keep evaluator comments & recommendations received. Progress history per project. Causes: éligibilité, manque de partenaires, délais, budget, qualité scientifique, critères d'évaluation. |
| 3 | **Interface nationale de consultation & filtrage** | 3 | National table. Search by title, établissement, porteur, programme. Filters: type (portée/nature), statut, période, région, établissement, résultat… **combinable**. Project detail + comments. Global or per-establishment results. **Open calls first; closed calls of previous years only on demand.** |
| 4 | **Tableau de bord national** | 3 | Counts: intentions, drafts (in preparation / never submitted), submitted, accepted / refused / pending. Rates: intention→submission, acceptance of evaluated projects. Breakdown by programme, établissement, région, année. Partners per region & country. Visuals: stat cards, histograms, pies, evolution curves, **pipeline**. |
| 5 | **Causes d'échec & besoins d'accompagnement** | 2 | Classify non-submission & refusal causes, most frequent, compare by programme & établissement, analyse **support needs expressed at intention stage**, show evaluator comments/recommendations, charts + summary tables. |
| 6 | **Partenaires internationaux** | 2 | Partner: nom, pays, continent, ville, établissement associé. Link to projects (**create only if not existing**). Collaborations per country & continent; most active partners; distinguish collaborations leading to submitted / accepted projects; filter by pays, programme, établissement, période. |
| 7 | **Carte mondiale interactive** | 3 | Zoom/pan, countries with partners, counts per country, **continent → country** navigation, click → partners & projects, links to detail pages. Leaflet + OSM suggested (approval pending). |
| ★ | Innovation / initiative | 1 | See [roadmap.md](roadmap.md#innovation-ideas-1-pt). |

### Transversal volets
- **T1 – MVC core**: classes for Model, View **and** Controller; reusable layouts/components (generic table), helpers library, modular CSS.
- **T2 – Accounts, auth & security**: institutional-domain registration, e-mail confirmation (24 h), establishment approval, roles,
  sessions, `password_hash`, CSRF, XSS escaping, **PDO prepared statements + server-side validation (course 5)**, safe uploads.
- **T3 – Porteur space / public interface** (ergonomic, responsive, CSS animations).
- **T4 – Management & administration interface**: all information & images dynamic.
- **T5 – Database & seed data**: ≥ 3 meaningful rows per table, Algerian context.
- **T6 – Deliverable**: GitHub repo + phpMyAdmin export, configurable DB port, demo 17/01/2027.

## 5. Questions the final app must answer (acceptance test)

| Ministry question | Answered by |
|---|---|
| How many projects were envisaged, prepared, submitted, accepted, refused? | Volet 4 (+2) |
| Which establishments and regions are most active? | Volet 4, 3 |
| Which programmes have the best results? | Volet 4, 5 |
| Why are some projects never submitted? | Volet 2, 5 |
| Main reasons for refusal? | Volet 2, 5 |
| Which countries / partners collaborate most with Algerian establishments? | Volet 6, 7 |
| Which projects were done with a given partner or country? | Volet 6, 7, 3 |

## 6. Hard constraints & penalties

| Constraint | Penalty |
|---|---|
| Database named **`TDW`**, MySQL user **`root`**, password **empty** | −1 |
| DB **and tables** in **`utf8mb4_bin`** (spelling to confirm, Q14) | −1 |
| App account **`admin` / `admin`** | −1 |
| App account **`user` / `user`** | −1 |
| ≥ 3 **meaningful** rows per table | −1 |
| Individual work only | **0/20** |
| Explain every line (abusive AI use penalised) | per feature |
| External libraries/tools **only with prior approval** (Leaflet included) | — |
| MVC with **classes, including views** | — |
| WampServer; MySQL port configurable (3308 here) | — |
| No `.htaccess` | — |

## 7. Technical gotchas

1. **`utf8mb4_bin` is case/accent-sensitive** → normalise in search queries and in partner dedup.
2. **Windows MySQL lowercases DB names** (`TDW` → `tdw`) → keep `TDW` in scripts, mention in README (Q14).
3. **MySQL port 3308 on WampServer** (not the default 3306) → host/port/db/user/password in one config file; DSN built from it.
4. **No deletion of business data** (archive). **Exception explicitly required**: unconfirmed accounts are deleted after 24 h —
   these are not business data. Document this exception.
5. **No cron on WAMP**: the 24 h purge and the "feedback deadline passed" state must be evaluated **lazily**
   (purge run at login/registration requests; overdue status computed in queries from dates), not by a scheduled job.
6. **Sending e-mails from WampServer**: PHP `mail()` needs an SMTP server; PHPMailer would need approval.
   Fallback: a demo "outbox" (e-mails stored in DB / shown in the UI with the confirmation link) → Q21.
7. **Edit lock** once "soumis"; behaviour after *demande de révision* to confirm (Q22).
8. **"Open calls first"** → `appel` entity with open/close dates.
9. **Map tiles need internet**; keep approved JS libs and GeoJSON local in `assets/vendor` / `assets/data`.
10. Demo images referenced by seed data committed in `uploads/demo/`.
