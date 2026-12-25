# Roadmap

Deadline: **demo + final deliverable on 17/01/2027**. Progress is evaluated at every session; course 1 calendar (p. 51)
lists the weeks of **2, 9 and 16 January** → session deliverables to confirm (Q20). Small, frequent commits.
Agents: update checkboxes when a task is done.

## Phase 0 — Scaffold & analysis (25–27 Dec)
- [x] Read subject, write [requirements.md](requirements.md)
- [x] Project structure, git repo, `.gitignore`, agent instructions
- [x] Integrate professor's clarifications (25/12)
- [ ] Send P1 questions of [questions-prof.md](questions-prof.md) (collation, natures, confidential entry, accounts, deadlines, domains, e-mail, libraries)
- [ ] Validate data model in [data-model.md](data-model.md)

## Phase 1 — Foundations (27–31 Dec) · T1, T2, T5
- [ ] `database/schema.sql` (TDW, utf8mb4_bin everywhere) — after Q14
- [ ] Config file (host, **port 3308**, db, user, password) + PDO class (course 5)
- [ ] MVC core classes (router, base controller/model/view, session, auth, CSRF, validator, upload)
- [ ] Layouts + reusable components (header, footer, menu, generic table, flash messages)
- [ ] Login / logout / roles, `admin/admin` & `user/user`
- [ ] Registration: institutional domain check, confirmation e-mail (or outbox), 24 h lazy purge, establishment approval
- [ ] First seed data (reference tables)

## Milestone — week of 2 Jan: foundations + accounts working

## Phase 2 — Volets 1 & 2 (1–6 Jan) · 6 pts
- [ ] Intentions (+ support needs), porteur transitions intention → brouillon → préparation → soumis
- [ ] Direct declaration of a project / past submission
- [ ] Project form: portée, nature(s), establishment, programme/call, dates, partners, documents, budget estimate (optional for mobilité ECM)
- [ ] Edit-until-submitted, archive (no delete), status history timeline
- [ ] External feedback (accepted / revision / refused + external reason), deadline, gestionnaire takeover
- [ ] Abandon / non-submission causes; confidential entry by gestionnaire (after Q4)

## Phase 3 — Volets 6 & 3 (6–9 Jan) · 5 pts
- [ ] Partners: create-if-not-exists (normalised dedup), link to projects, filters
- [ ] National table: search, combinable Ajax filters, open calls first / closed on demand, project detail

## Milestone — week of 9 Jan: volets 1, 2, 3, 6 demonstrable

## Phase 4 — Volets 4 & 5 (9–12 Jan) · 5 pts
- [ ] Stats model + JSON endpoints; dashboard (cards, bars, pie, evolution, pipeline)
- [ ] Failure causes & support needs analysis, evaluator comments, charts + summary tables

## Phase 5 — Volet 7 (12–14 Jan) · 3 pts
- [ ] Leaflet map (after approval): countries, counts, continent → country, popups → partner/project pages

## Phase 6 — Public & admin polish (13–15 Jan) · T3, T4, ★
- [ ] Public pages (slideshow, programmes, open calls, news) — fully dynamic
- [ ] Admin: reference data, establishment accounts, domains, deadlines, content & images
- [ ] Innovation feature(s)

## Milestone — week of 16 Jan / 17 Jan: final demo
- [ ] Rich seed data covering every status, cause, year, continent, overdue/confidential/direct cases
- [ ] Security pass + responsive check; run [submission-checklist.md](submission-checklist.md)
- [ ] Export `database/TDW.sql`, final README, push to GitHub; defense prep

## Innovation ideas (1 pt)
- QR code on each project sheet linking to its detail page.
- CSV / printable export of the filtered national table and dashboard.
- Early-warning panel: drafts near a call deadline, idle intentions, feedback deadlines about to expire.
- Partner suggestions for a project (partners active in the same programme/country).
- "Ministry questions" page: one card per question of the subject linking to the right filtered view.
- Dark mode / accessibility options.
