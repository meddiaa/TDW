# Roadmap

Deadline: **demo + final deliverable on 17/01/2027**. Progress is evaluated at every session → small, frequent commits.
Agents: update checkboxes when a task is done and reference the commit.

## Phase 0 — Scaffold & analysis (25–27 Dec)
- [x] Read subject, write [requirements.md](requirements.md)
- [x] Project structure, git repo, `.gitignore`, agent instructions
- [ ] Send [questions-prof.md](questions-prof.md) to the professor
- [ ] Validate data model (MCD/MLD) in [data-model.md](data-model.md)
- [ ] Ask approval for libraries (Leaflet, charts, GeoJSON)

## Phase 1 — Foundations (27–30 Dec) · T1, T2, T5
- [ ] `database/schema.sql` (TDW, utf8mb4_bin everywhere)
- [ ] MVC core classes (router, PDO, base controller/model/view, session, auth, CSRF, validator, upload)
- [ ] Layouts + reusable components (header, footer, menu, generic table, flash messages)
- [ ] Login / logout / role-based access, `admin/admin` & `user/user`
- [ ] First seed data (reference tables)

## Phase 2 — Volets 1 & 2 (30 Dec–3 Jan) · 6 pts
- [ ] Project CRUD without delete (create, edit-until-submitted, archive), classification, documents, budget, dates
- [ ] Lifecycle transitions + history log, submission & decision declaration
- [ ] Abandon / non-submission / refusal causes, evaluator comments & recommendations
- [ ] "My history" for porteurs, project progress timeline

## Phase 3 — Volets 6 & 3 (3–6 Jan) · 5 pts
- [ ] Partners: create-if-not-exists (normalised dedup), link to projects, filters
- [ ] National table: search, combinable filters (Ajax), open calls first / closed calls on demand, project detail

## Phase 4 — Volets 4 & 5 (6–10 Jan) · 5 pts
- [ ] Stats model (counts, rates, breakdowns) + JSON endpoints
- [ ] Dashboard: cards, bar, pie, evolution curve, pipeline
- [ ] Failure analysis & support needs: rankings, comparisons, evaluator comments, charts + summary tables

## Phase 5 — Volet 7 (10–13 Jan) · 3 pts
- [ ] Leaflet map, countries with partners, counts, continent → country navigation, popups → partner/project pages

## Phase 6 — Public & admin polish (13–15 Jan) · T3, T4, ★
- [ ] Public interface (slideshow, open calls, programmes, news) — fully dynamic
- [ ] Admin: reference data, users, content & images
- [ ] Innovation feature(s)

## Phase 7 — Hardening & delivery (15–17 Jan)
- [ ] Rich, meaningful seed data across years / statuses / causes / continents
- [ ] Security pass (XSS, CSRF, SQLi, uploads, access control) + responsive check
- [ ] Run [submission-checklist.md](submission-checklist.md)
- [ ] Export `database/TDW.sql` from phpMyAdmin, final README, push to GitHub
- [ ] Defense prep: re-read every file, be able to explain every function

## Innovation ideas (1 pt)
- QR code on each project sheet linking to its public/detail page (QR codes are cited in the subject's skills).
- CSV / printable PDF export of the filtered national table and dashboard.
- Early-warning panel: drafts close to a call deadline, intentions idle for N days.
- Partner suggestions for a project (partners active in the same programme/country).
- Answer-the-ministry page: one card per question of the subject, each linking to the right filtered view.
- Dark mode / accessibility options.
