# Decision log

Short entries, newest last. Format: `D-NNN — date — decision — why — status (proposed / accepted / superseded)`.

- **D-001 — 2026-12-25 — Plain PHP OOP MVC, no framework, no Composer.** Imposed by the subject; external tools need approval. *accepted*
- **D-002 — 2026-12-25 — Single front controller `index.php` with query-string routing, no `.htaccess`.** Subject advises against `.htaccess`. *accepted*
- **D-003 — 2026-12-25 — French domain names (projet, partenaire, etablissement) + English technical suffixes (`ProjetController`, `ProjetModel`, `ProjetView`).** Matches the subject's vocabulary while keeping MVC roles explicit. *proposed*
- **D-004 — 2026-12-25 — Approved third-party libraries are vendored in `assets/vendor/` (no CDN).** Demo must work offline (except map tiles). *proposed*
- **D-005 — 2026-12-25 — DB config (`TDW`, `root`, empty password) is committed.** Required for the professor to run the project; no real secret. *accepted*
- **D-006 — 2026-12-25 — Archive instead of delete (`archived_at`) on all business tables.** Imposed by volet 1. *accepted*
- **D-007 — 2026-12-25 — `AGENTS.md` is the canonical agent instruction file; `CLAUDE.md` / `GEMINI.md` only point to it.** Works with Antigravity, Gemini CLI, Codex, Cursor, Copilot, Claude Code. *accepted*
