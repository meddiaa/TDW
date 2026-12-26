# Questions for the professor

> Answered questions are locked into [requirements.md](requirements.md) and [decisions.md](decisions.md).
> Remaining open questions do **not** block Phase 1 (schema & MVC foundations); we use clean, configurable defaults and refine them as answers arrive.

## Remaining open points (non-blocking — left for later)

| # | Topic | Working assumption until answered |
|---|---|---|
| Q-ALERTE | Combien de jours avant la fin du délai faut-il prévenir le porteur ? | Affichage dès sept jours avant l’échéance. La date limite reste comprise dans le délai. |
| Q-RÔLES | Une conversion directe entre un profil chercheur et un compte institutionnel est-elle prévue ? | Les comptes institutionnels peuvent changer de rôle entre eux. Les chercheurs gardent leur rattachement et leur validation. |
| Q-BILAN | Le bilan annuel doit-il suivre les dossiers déclarés cette année ou les événements de l’année (dépôts, décisions) ? | Année de la date initiale du dossier, identique pour tous les indicateurs du bilan. |
| Q-TAUX | Faut-il inclure les dépôts en attente dans le taux d’acceptation et les déclarations directes dans la transformation ? | Acceptés sur décisions définitives. Intentions déposées sur intentions initiales, hors déclarations directes. |
| Q-PÉRIODE | La consultation doit-elle accepter un intervalle de dates libre en plus de l’année ? | Le filtre actuel porte sur l’année de soumission ou, à défaut, d’intention. |
| Q-ACTIF | Un partenaire actif doit-il avoir au moins un projet en cours ? | Le compteur actuel recense les partenaires non archivés. |
| Q-HIST | Pour une soumission passée sans date d’intention connue, faut-il distinguer les deux dates ? | Le formulaire reprend la date de soumission comme date initiale du dossier. |
| Q-ECM | Exact meaning of **mobilité ECM** (Erasmus+ ICM / International Credit Mobility?): is it a `nature` row with `budget_requis = 0` or a specific `programme_financement`? | Both `nature` and `programme_financement` carry a `budget_requis` boolean (default `1`, set to `0` for Mobilité / ECM) so budget becomes optional automatically. |
| Q16 / Q17 | **Feedback & refusal-reason deadline**: exact starting point (submission date vs expected decision date), duration in days, and whether refusal reason shares the same deadline. | Admin-configurable parameter `delai_retour_jours` (default `30` days after `date_decision_attendue`, falling back to `date_soumission`); same deadline for feedback and refusal motif. |
| Q21 | **Confirmation e-mail delivery on WampServer**: PHP `mail()` vs local demo outbox table viewable in the UI for easy testing/demo. | Attempt `mail()` when configured AND always log the message + confirmation link in a `courriel_simulation` table accessible from a local demo outbox banner/page so 24 h confirmation can be demonstrated live without internet/SMTP. |
| Q22 | After a **demande de révision**, does the project unlock so the porteur can edit and re-submit? | Yes: `revision_demandee` allows the porteur to transition back to `preparation` (unlocking edits) and submit a new version, while preserving history. |
| Q20 | Exact **session-by-session deliverables** for the weeks of 2, 9, and 16 January (Course 1, p. 51: *Séance projet*, *Évaluation intermédiaire*, *Évaluation finale — 5 min/étudiant*). | Follow the milestones in [roadmap.md](roadmap.md) so a working vertical slice is ready by 02/01 and almost all volets by 09/01. |
| Q3 | **Région**: macro-regions (Centre, Est, Ouest, Sud) grouping wilayas, or wilayas directly? | `region` table (Centre, Est, Ouest, Sud, Hauts-Plateaux) linked to `wilaya`, and `etablissement` linked to `wilaya` (giving both wilaya and region). |
| Q4b / Q5 | **Partenaire international**: meaning of "établissement associé" (partner's parent institution / Algerian partner via projects) and exact dedup key. | Partner represents the foreign institution (with optional parent/associated institution label) linked to Algerian establishments via `projet_partenaire`; deduplicated on lowercase-normalised `(nom, id_pays)`. |

## Answered & settled (25/12/2026)

| # | Question | Settled answer |
|---|---|---|
| Q14 | Collation spelling (`utfmb4_bin` vs `utf8mb4_bin`) | Professor confirmed `utfmb4_bin` was a typo → use **`utf8mb4_bin`** everywhere. |
| Q2 | Portée & Nature axes, multi-nature? | Both **portée** and **nature** are **defined/managed by the admin** and seeded with the subject's values. **A project has only ONE nature** (single choice, not multiple). |
| Q4 | Confidential project | Declared by a **porteur** who fears his bright idea could be stolen: he enters essentially **only the title and project type (portée + nature)** with no sensitive details until the project is officially assigned to him, then completes it. |
| Q15 | Establishment accounts | **Admin creates them**. Seed data will include at least **3 valid establishment accounts**: **ESI**, **ESTIN**, and **USTHB**. |
| Q18 | Archiving & restoring rights | **Only the porteur** can archive and restore his own items. |
| Q19 | Institutional e-mail domains | Block ordinary public e-mail providers (`gmail.com`, `yahoo.*`, `outlook.*`, `hotmail.*`, …) AND let the **admin configure the list of accepted institutional domains**. Keep `admin/admin` and `user/user` valid. |
| Q7 | External libraries & CSS/JS tools | **Approved by professor**: **jQuery**, **Leaflet + OpenStreetMap**, **Chart.js**, **Natural Earth 1:110m countries GeoJSON**, **Bootstrap**, and **Tailwind**. |
| Q25 | WampServer & MySQL port | Local WampServer (`C:\wamp64`) runs Apache on port `80` and MySQL on `127.0.0.1:3308` (configurable in `app/config/`). |
| Q10 | Public home page structure | 100% dynamic from DB, following the course objectives (Objectifs 1–9 across Courses 1–6): sticky top horizontal nav with hover level-2 submenus, 4-image CSS diaporama (5% margins, 2% black gap, slow left-to-right loop, pause on hover), description, open calls/programmes, members/projects table (merged cells, dotted borders, grey header/first-col, zebra rows, jQuery sort/search), video, `mailto:` footer, auth-only proposal form. |
