# AGENTS.md — instructions for any AI coding agent

> Canonical instruction file for **all** agents (Antigravity, Gemini CLI, Codex, Cursor, GitHub Copilot, Claude Code, …).
> `CLAUDE.md` and `GEMINI.md` only point here. Keep agent rules in this file only.

## Project

Individual university project (ESI, module TDW, 2CS-SIL, 2026/2027): **national platform for tracking and decision support
on university research & international cooperation projects** (Algeria). Demo + delivery on **17/01/2027** as a GitHub repo.

Read before any work:
1. [docs/requirements.md](docs/requirements.md) — volets, course objectives, grading, hard constraints, gotchas (source of truth)
2. [docs/architecture.md](docs/architecture.md) — stack, approved libraries, home page structure, MVC conventions, roles, lifecycle
3. [docs/data-model.md](docs/data-model.md) — validated conceptual entities
4. [docs/roadmap.md](docs/roadmap.md) — current phase & tasks
5. [docs/decisions.md](docs/decisions.md) and [docs/questions-prof.md](docs/questions-prof.md) — settled vs open points

## Non-negotiable constraints

- **Stack & approved libraries ONLY**:
  - Core: HTML5, CSS3, PHP 8.x (OOP), JavaScript, **jQuery**, **Ajax**, MySQL on **WampServer**. **No PHP framework, no Composer, no npm build, no CDN.**
  - Professor-approved external libraries/datasets (must be stored locally in `assets/vendor/` and `assets/data/`):
    **jQuery**, **Leaflet** (+ OpenStreetMap tiles), **Chart.js**, **Natural Earth 1:110m countries GeoJSON**, **Bootstrap**, **Tailwind**.
  - **Any other external library is forbidden** unless added to `docs/decisions.md` after professor approval.
  - Even when using Bootstrap/Tailwind utilities, keep clean modular CSS in `assets/css/` that explicitly demonstrates the course CSS objectives (sticky top nav with CSS `:hover` level-2 submenus, CSS `@keyframes` 4-image diaporama with 5% margins / 2% black gap / pause on hover, dotted borders + light-grey first row & column + alternating table rows, `@media` queries).
- **MVC with OOP classes for Models, Views AND Controllers** (Course 6, Objectif 9). Database connection must be in a separate PDO class. Follow layer rules in `docs/architecture.md`.
- **No `.htaccess`.** Single entry point `index.php`; every other PHP file begins with a direct-access guard.
- **Database**: name `TDW`, user `root`, empty password `''`, collation **`utf8mb4_bin`** on the database **and every table**.
  Local WampServer (`C:\wamp64`) runs Apache on port `80` and MySQL on **`127.0.0.1:3308`**: host/port/db/user/password come from a single config file (`app/config/`), never hard-coded elsewhere.
- **Accounts**:
  - `admin/admin` and `user/user` (lowercase) must always work out of the box (seeded confirmed & approved).
  - Seed at least **3 valid establishment gestionnaire accounts** (**ESI**, **ESTIN**, **USTHB**) + a **Ministère** account. Admin creates establishment accounts.
  - Researcher registration blocks ordinary public domains (Gmail, Yahoo, Outlook, Hotmail…) AND checks the admin-configurable list of accepted institutional domains; enforces 24 h email confirmation (unconfirmed accounts > 24 h are deleted via lazy purge — the **only** sanctioned `DELETE`) + establishment gestionnaire approval.
- **Classification & business rules**:
  - Two admin-managed tables: `portee_projet` and `nature_projet`. **A project has ONE portée and ONE nature.**
  - **Confidential projects**: a porteur can declare an idea as confidential (entering essentially only title + portée + nature) until officially assigned to him, then fill in the details.
  - **Lifecycle is declared by the porteur** (`intention → brouillon → préparation → soumis → external feedback`), plus direct declaration of a project or past submission; the gestionnaire only takes over feedback/refusal motif **after the deadline**.
  - **Never delete** business rows (`archived_at`). **Only the porteur can archive and restore his own non-submitted items.** Projects are editable **only before** status `soumis` (unless unlocked by `revision_demandee`).
- **Dynamic content & Seed data**:
  - **100% of public pages, menus, slideshow images, videos, and texts must be dynamic** (from DB + `uploads/`). The public home page must follow the structure of Course Objectifs 1–9 (see `docs/architecture.md`).
  - ≥ 3 meaningful, realistic Algerian rows per table. Demo media referenced by seed data go in `uploads/demo/` (committed).

## Coding conventions

- PHP 8.x; consistent 4-space indent; one class per file; file name = class name.
- Naming: French domain nouns + English role suffix: `ProjetController`, `ProjetModel`, `ProjetView`; DB tables `snake_case` singular French.
- DB access only through the dedicated PDO class with **prepared statements** (`PDO::ATTR_EMULATE_PREPARES => false`), and **server-side validation** of every input (Course 5). No SQL in controllers or views.
- Escape **every** output in views (`htmlspecialchars`); CSRF token on every state-changing form/Ajax call; `password_hash`/`password_verify`; role check in every controller action; validate uploads (extension + MIME + size, random stored name).
- Search & deduplication on `utf8mb4_bin` columns are case-sensitive → normalise case (`LOWER(...)` / `nom_normalise`) in search queries and partner deduplication.
- Reuse before writing: generic `TableView` component (supporting merged cells & jQuery sort/search), layouts, helpers library, modular CSS.
- jQuery Ajax (`$.ajax` / `$.getJSON`) → controller action returning JSON `{ success, data, message }`.
- UI text in **French**. Code comments in French or English, short, explaining *why*.

## How agents must work here (CRITICAL — Course 1, p. 53 AI Policy)

**Unexplained AI-generated code is penalised with 0/20.** A feature is only graded if the student can explain every line without ambiguity.
- Write **simple, clear, atomic methods** idiomatic to Dr. Dellys's course slides — never over-abstracted "magic" metaprogramming.
- Work in **small increments** scoped to one roadmap task; do not scaffold unrequested features.
- After implementing each increment, give the student a **concise defense study note** (request flow, classes/methods touched, key SQL/PDO/jQuery lines, and why they were written that way).
- Record any new architectural choices in `docs/decisions.md` and update `docs/roadmap.md` checkboxes.
- Commits: small, frequent, Conventional Commits (`feat(projets): …`, `fix(auth): …`, `docs: …`).
- Never commit junk (see `.gitignore`), IDE files, or the professor's PDFs.

## Running locally (WampServer)

1. WampServer (`C:\wamp64`) is configured with Apache on port `80` (alias `/Projet_vf` pointing to this workspace) and MySQL on `127.0.0.1:3308`.
2. Check DB host/port in `app/config/` (`3308` locally, `3306` on default WampServer).
3. Import `database/TDW.sql` (or `schema.sql` + `seed.sql`) via phpMyAdmin or MySQL CLI.
4. Open `http://localhost/Projet_vf/index.php`.
