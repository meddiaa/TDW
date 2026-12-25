# AGENTS.md — instructions for any AI coding agent

> Canonical instruction file for **all** agents (Antigravity, Gemini CLI, Codex, Cursor, GitHub Copilot, Claude Code, …).
> `CLAUDE.md` and `GEMINI.md` only point here. Keep agent rules in this file only.

## Project

Individual university project (ESI, module TDW, 2CS-SIL, 2026/2027): **national platform for tracking and decision support
on university research & international cooperation projects** (Algeria). Demo + delivery on **17/01/2027** as a GitHub repo.

Read before any work:
1. [docs/requirements.md](docs/requirements.md) — volets, grading, hard constraints, gotchas (source of truth)
2. [docs/architecture.md](docs/architecture.md) — stack, folder structure, MVC conventions, roles, lifecycle
3. [docs/data-model.md](docs/data-model.md) — entities
4. [docs/roadmap.md](docs/roadmap.md) — current phase & tasks
5. [docs/decisions.md](docs/decisions.md) and [docs/questions-prof.md](docs/questions-prof.md) — settled vs open points

## Non-negotiable constraints

- **Stack only**: HTML5, CSS3, PHP (OOP), JavaScript, jQuery, Ajax, MySQL on **WampServer**. **No framework, no Composer, no npm build, no CDN.**
- **New external library = forbidden** unless listed as approved in `docs/decisions.md`. If you think one is needed, add a question to `docs/questions-prof.md` and stop.
- **MVC with classes for models, views AND controllers.** Follow the layer rules in `docs/architecture.md`.
- **No `.htaccess`.** Single entry point `index.php`; every other PHP file begins with a direct-access guard.
- **Database**: name `TDW`, user `root`, empty password, collation `utf8mb4_bin` on the database **and every table**.
  MySQL runs on **`127.0.0.1:3308`** on the dev machine: host/port/db/user/password come from the single config file, never hard-coded elsewhere.
- **Accounts** `admin/admin` and `user/user` must always exist in the seed data (passwords hashed).
- **Never delete** business rows: archive (`archived_at`). Projects are editable **only before** status "soumis".
  Only sanctioned exception: accounts whose e-mail is not confirmed within 24 h are deleted (lazy purge, no cron).
- **Lifecycle is declared by the porteur** (intention → brouillon → préparation → soumis → feedback); the gestionnaire
  only takes over feedback/refusal reason **after the deadline**. Registration: institutional e-mail domains only.
- **Seed data**: ≥ 3 meaningful, realistic rows per table (Algerian context). No lorem ipsum / "test".
- **All content & images dynamic** (DB + `uploads/`). Demo files referenced by seed data go in `uploads/demo/`.

## Coding conventions

- PHP 8.x, `declare(strict_types=1)` not required; consistent 4-space indent; one class per file; file name = class name.
- Naming: French domain nouns + English role suffix: `ProjetController`, `ProjetModel`, `ProjetView`; DB tables `snake_case` singular French.
- DB access only through the shared PDO class with **prepared statements**, and **server-side validation** of every input, as in **course 5**. No SQL in controllers or views.
- Escape **every** output in views; CSRF token on every state-changing form/Ajax call; `password_hash`/`password_verify`;
  role check in every controller action; validate uploads (extension + MIME + size, random stored name).
- Search on `utf8mb4_bin` columns is case-sensitive → normalise case in search queries and in partner dedup.
- Reuse before writing: generic table component, layouts, components, helpers library, modular CSS. No copy-paste blocks.
- jQuery Ajax → controller action returning JSON `{ success, data, message }`.
- UI text in **French**. Code comments in French or English, short, explaining *why*.

## How agents must work here (important — individual graded project)

The student must be able to **explain every line** at the defense; abusive AI use without understanding is penalised.
- Keep code **simple, readable and idiomatic to the course** over clever. Small functions, explicit names.
- Work in **small increments** scoped to one roadmap task; do not scaffold features nobody asked for.
- After implementing a feature, give the student a short explanation (flow, key functions, why) they can study.
- Do not invent requirements: when the subject is ambiguous, use the working assumption in `docs/questions-prof.md`
  and say so; record new decisions in `docs/decisions.md`.
- Update `docs/roadmap.md` checkboxes when a task is done.
- Commits: small, frequent, Conventional Commits (`feat(projets): …`, `fix(auth): …`, `docs: …`). Progress is graded every session.
- Never commit junk (see `.gitignore`), secrets, IDE files, or the professor's subject PDF.

## Running locally

1. Clone into WampServer `www/`.
2. Check the MySQL port in `app/config/` (3308 on the dev machine, 3306 by default).
3. phpMyAdmin → import `database/TDW.sql` (or `schema.sql` then `seed.sql`).
4. Open `http://localhost/<folder>/index.php`.
There is no automated test suite; verify manually in the browser for each role (visitor, user, gestionnaire, ministère, admin).
