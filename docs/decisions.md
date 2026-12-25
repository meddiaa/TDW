# Decision log

Short entries, newest last. Format: `D-NNN — date — decision — why — status (proposed / accepted / superseded)`.

- **D-001 — 2026-12-25 — Plain PHP OOP MVC, no framework, no Composer.** Imposed by the subject; external tools need approval. *accepted*
- **D-002 — 2026-12-25 — Single front controller `index.php` with query-string routing, no `.htaccess`.** Subject advises against `.htaccess`. *accepted*
- **D-003 — 2026-12-25 — French domain names (projet, partenaire, etablissement) + English technical suffixes (`ProjetController`, `ProjetModel`, `ProjetView`).** Matches the subject's vocabulary while keeping MVC roles explicit. *proposed*
- **D-004 — 2026-12-25 — Approved third-party libraries are vendored in `assets/vendor/` (no CDN).** Demo must work offline (except map tiles). *proposed*
- **D-005 — 2026-12-25 — DB config (`TDW`, `root`, empty password) is committed.** Required for the professor to run the project; no real secret. *accepted*
- **D-006 — 2026-12-25 — Archive instead of delete (`archived_at`) on all business tables.** Imposed by volet 1. *accepted*
- **D-007 — 2026-12-25 — `AGENTS.md` is the canonical agent instruction file; `CLAUDE.md` / `GEMINI.md` only point to it.** Works with Antigravity, Gemini CLI, Codex, Cursor, Copilot, Claude Code. *accepted*
- **D-008 — 2026-12-25 — Two classification axes: `portée` (nationale/internationale) and `nature` (admin-managed list).** Professor's clarification; multi-nature pending Q2. *accepted*
- **D-009 — 2026-12-25 — Budget stored as an optional estimate (`budget_estime` nullable); required only for natures flagged `budget_requis`.** Professor: optional for mobilité ECM, final amounts off-platform. *accepted*
- **D-010 — 2026-12-25 — The porteur declares every lifecycle transition; direct declaration of a project or past submission allowed; new status `revision`.** Professor's clarification. *accepted*
- **D-011 — 2026-12-25 — External feedback deadline; "overdue" computed from dates in SQL; gestionnaire entry allowed only once overdue and flagged `saisi_apres_delai`.** Professor's clarification; no cron on WAMP. Start/duration pending Q16. *proposed*
- **D-012 — 2026-12-25 — Registration limited to institutional domains (whitelist domain → establishment + blacklist of public providers); e-mail confirmation within 24 h else account deleted (lazy purge); establishment approval by its gestionnaire.** Professor's clarification; deletion of unconfirmed accounts is the only exception to D-006. *proposed*
- **D-013 — 2026-12-25 — Target WampServer; DB host/port/name/user/password in one config file (dev port 3308).** Professor's clarification. *accepted*
