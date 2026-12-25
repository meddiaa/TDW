# Decision log

Short entries, newest last. Format: `D-NNN — date — decision — why — status (accepted / proposed / superseded)`.

- **D-001 — 2026-12-25 — Plain PHP OOP MVC, no PHP framework, no Composer.** Imposed by the subject; external tools need approval. *accepted*
- **D-002 — 2026-12-25 — Single front controller `index.php` with query-string routing, no `.htaccess`.** Subject advises against `.htaccess`. *accepted*
- **D-003 — 2026-12-25 — French domain names (`projet`, `partenaire`, `etablissement`) + English MVC suffixes (`ProjetController`, `ProjetModel`, `ProjetView`).** Matches subject vocabulary while keeping OOP MVC roles explicit. *accepted*
- **D-004 — 2026-12-25 — Approved third-party libraries & datasets vendored locally in `assets/vendor/` and `assets/data/`.** Avoids npm/build steps and keeps the demo working offline (except OSM map tiles). *accepted*
- **D-005 — 2026-12-25 — DB config (`TDW`, `root`, empty password, configurable host/port) is committed in `app/config/`.** Required for the professor to run the project out of the box. *accepted*
- **D-006 — 2026-12-25 — Never delete business rows (`archived_at`); ONLY the porteur can archive and restore his own non-submitted items.** Subject Volet 1 + clarification #5. *accepted*
- **D-007 — 2026-12-25 — `AGENTS.md` is the canonical agent instruction file; `CLAUDE.md` / `GEMINI.md` only point to it.** Multi-agent compatibility (Antigravity, Gemini CLI, Codex, Cursor, Copilot, Claude Code). *accepted*
- **D-008 — 2026-12-25 — Two admin-managed classification tables: `portee_projet` and `nature_projet`, with ONE portée and ONE nature per project (1–N FKs).** Clarification #2 (single nature, admin-defined, seeded with subject values). *accepted*
- **D-009 — 2026-12-25 — Budget stored as an optional estimate (`budget_estime` nullable); required only when `budget_requis = 1`.** Optional for mobilité / ECM; final amounts negotiated off-platform. *accepted*
- **D-010 — 2026-12-25 — Porteur declares transitions (`intention → brouillon → préparation → soumis`) and can directly declare a project or past submission; confidential intention stores only title + type until official assignment.** Clarifications #2–3. *accepted*
- **D-011 — 2026-12-25 — External feedback deadline computed from dates in SQL; gestionnaire takes over after expiry (`saisi_par_relais_gestionnaire = 1`).** Clarification on feedback & refusal motifs; no cron on WampServer. *accepted*
- **D-012 — 2026-12-25 — Registration blocks public email providers (Gmail, Yahoo, Outlook…) and checks admin-managed accepted institutional domains; 24 h email confirmation (lazy purge deletes unconfirmed accounts) + establishment gestionnaire approval; `admin/admin` and `user/user` always valid.** Clarification #6. *accepted*
- **D-013 — 2026-12-25 — WampServer (`C:\wamp64`) with MySQL 9.7.4 on `127.0.0.1:3308` and collation `utf8mb4_bin` everywhere.** Professor confirmed `utfmb4_bin` was a typo (`utf8mb4_bin` is authoritative). *accepted*
- **D-014 — 2026-12-25 — Professor-approved libraries: jQuery, Leaflet + OpenStreetMap, Chart.js, Natural Earth 1:110m countries GeoJSON, Bootstrap, and Tailwind.** Clarification #7. Custom modular CSS will still explicitly showcase Course 3/6 grading objectives (CSS `@keyframes` 4-image diaporama, sticky hover dropdowns, dotted/striped tables). *accepted*
- **D-015 — 2026-12-25 — Admin creates establishment gestionnaire accounts; seed data includes ESI, ESTIN, and USTHB.** Clarification #4. *accepted*
- **D-016 — 2026-12-25 — Public home page is 100% dynamic from DB and implements the structure of Course Objectifs 1–9.** Sticky top horizontal menu with hover level-2 submenus, 4-image CSS diaporama (5% margin, 2% black gap, slow L→R loop, pause on hover), description, calls/programmes, table with merged cells (`rowspan`/`colspan`) + jQuery sort/search, auth-only proposal form, HTML5 `<video>`, and `mailto:` contact footer. *accepted*
