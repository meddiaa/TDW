# Architecture

## Stack (imposed)

- **Server**: **WampServer** (Apache + PHP 8.x + MySQL + phpMyAdmin). No CLI-only PHP/MySQL setup.
  On the dev machine MySQL listens on **`127.0.0.1:3308`** → host, port, db name, user, password live in **one config file**
  (`app/config/`) and the PDO DSN is built from it, so the port can be changed for the delivery.
- **Back-end**: plain PHP, object-oriented, **MVC with classes for models, views and controllers**. No framework, no Composer.
- **Front-end**: HTML5, CSS3 (modular files, animations), JavaScript, **jQuery**, **Ajax** (JSON endpoints).
- **Map**: Leaflet + OpenStreetMap (suggested by the professor).
- **DB**: MySQL database `TDW`, `root` / empty password, collation `utf8mb4_bin` on DB **and** every table.
- **No `.htaccess`** → routing through query parameters on a single front controller.
- **DB access**: PDO + prepared statements + server-side validation, following **course 5**.
- **E-mails**: confirmation e-mails via PHP `mail()` if allowed/configured, otherwise a demo outbox (pending Q21).

## Request flow

```mermaid
flowchart LR
    B["Browser (HTML / jQuery Ajax)"] --> FC["index.php (front controller)"]
    FC --> R["Router"]
    R --> C["Controller (role check, input validation)"]
    C --> M["Model (PDO, business rules)"]
    M --> DB[("MySQL TDW")]
    C --> V["View class (layout + components)"]
    V --> B
    C -- "JSON for Ajax" --> B
```

- URLs look like `index.php?c=projet&a=show&id=12` (exact parameter names to be fixed when the core is written).
- Ajax calls hit the same front controller and receive JSON.

## Folder structure

```
Projet_vf/
├── index.php                 # Single entry point (front controller) — to be written
├── app/
│   ├── config/               # App + DB configuration (TDW, root, '' — committed on purpose)
│   ├── core/                 # Framework base classes: Router, Database (PDO singleton), Controller,
│   │                         #   Model, View, Session, Auth, Csrf, Validator, Upload…
│   ├── helpers/              # Reusable utility library (formatting, escaping, dates, pagination…)
│   ├── controllers/          # One controller class per resource (ProjetController, PartenaireController…)
│   ├── models/               # One model class per entity / aggregate (ProjetModel, StatistiqueModel…)
│   └── views/                # View classes (views are classes too)
│       ├── layouts/          #   Page skeletons per interface (public, back-office)
│       ├── components/       #   Reusable UI pieces: header, footer, menu, generic table, filters, charts, cards
│       ├── public/           #   Visitor pages (home, calls, programmes, news, login)
│       ├── porteur/          #   Project holder space (my projects, history, forms)
│       ├── gestionnaire/     #   Establishment manager space (lifecycle, decisions, reasons)
│       ├── ministere/        #   National table, dashboard, failure analysis, partners, world map
│       └── admin/            #   Users, reference data, public content & images
├── assets/
│   ├── css/
│   │   ├── base/             # reset, variables, typography
│   │   ├── components/       # buttons, forms, tables, cards, modals…
│   │   └── pages/            # page-specific styles
│   ├── js/
│   │   └── modules/          # one JS module per feature (filters, dashboard, map, forms…)
│   ├── img/                  # static UI images only (icons, placeholders) — content images are dynamic
│   ├── data/                 # static datasets (e.g. world countries GeoJSON — pending approval)
│   └── vendor/               # local copies of approved libraries (jQuery, Leaflet, …) — no CDN dependency
├── uploads/
│   ├── documents/            # runtime uploads (git-ignored)
│   ├── images/               # runtime uploads (git-ignored)
│   └── demo/                 # images/documents referenced by seed data (COMMITTED)
├── database/                 # schema + seed SQL, final phpMyAdmin export (TDW.sql)
└── docs/                     # requirements, architecture, data model, roadmap, decisions, questions
```

## MVC conventions

| Layer | Responsibility | Must NOT |
|---|---|---|
| Model | SQL via PDO prepared statements, business rules (status transitions, edit lock, archive-not-delete, partner dedup), aggregates for stats | echo HTML, read `$_GET/$_POST` directly |
| View (class) | Build HTML from data it receives; escape every output; compose layouts + components | run SQL, contain business rules |
| Controller | Read & validate input, check auth/role/CSRF, call models, pick view or return JSON | contain SQL or large HTML |

- Every PHP file except `index.php` starts with a guard that exits if accessed directly (replacement for `.htaccess` protection).
- Generic components are preferred over copy-paste (the subject explicitly grades reuse: generic table, templates, utility library).

## Three spaces & roles

Porteur space · Management & administration interface · Ministry consultation & analysis space (+ public pages).

| Area | Visitor | Porteur | Gestionnaire | Ministère | Admin |
|---|:-:|:-:|:-:|:-:|:-:|
| Public pages, registration (institutional e-mail) | ✔ | ✔ | ✔ | ✔ | ✔ |
| Own intentions/projects: create, move intention→brouillon→préparation, submit, enter feedback, history | | ✔ | | | |
| Directly declare a project / an already-made submission | | ✔ | | | |
| Approve researchers joining the establishment | | | ✔ | | (✔) |
| Enter feedback / refusal reason **after the porteur's deadline** | | | ✔ | | (✔) |
| Confidential entry on behalf of a porteur (Q4) | | | ✔ | | |
| Establishment projects follow-up | | | ✔ (own est.) | | ✔ |
| National table, dashboard, failure analysis, partners, map | | | (own est.?) | ✔ | ✔ |
| Establishment accounts, institutional domains, reference data, deadlines, content/images | | | | (transmits accounts) | ✔ |

## Account flows

```mermaid
sequenceDiagram
    participant R as Researcher
    participant P as Platform
    participant G as Gestionnaire (establishment)
    R->>P: Register with institutional e-mail
    P->>P: Reject public domains (gmail, outlook, yahoo...), match domain to establishment
    P-->>R: Confirmation e-mail (token valid 24 h)
    alt confirmed within 24 h
        R->>P: Click confirmation link
        P->>G: Membership request pending
        G->>P: Approve or reject
        P-->>R: Access to porteur space if approved
    else not confirmed within 24 h
        P->>P: Account deleted (lazy purge, no cron)
    end
```

- Establishment (gestionnaire) accounts: created per university, transmitted by the ministry (exact flow → Q15).
- `user/user` and `admin/admin` are seeded already confirmed / approved.

## Project lifecycle (state machine)

```mermaid
stateDiagram-v2
    [*] --> Intention : porteur declares idea (+ support need)
    [*] --> Brouillon : direct declaration
    [*] --> Soumis : already-made submission declared
    Intention --> Brouillon : porteur
    Brouillon --> Preparation : porteur
    Preparation --> Soumis : porteur
    Soumis --> Evaluation
    Evaluation --> Accepte : feedback entered
    Evaluation --> Revision : revision requested
    Evaluation --> Refuse : feedback + external reason
    Revision --> Preparation : Q22
    Intention --> Abandonne : reason required
    Brouillon --> Abandonne : reason required
    Preparation --> Abandonne : reason required
    Refuse --> [*]
    Accepte --> [*]
    Abandonne --> [*]
```

- The **porteur** declares every transition himself; project details are entered from **Brouillon**.
- Each transition is logged (who, when, from, to, comment) → progress history (volet 2).
- **Feedback deadline**: after submission the porteur must enter the external feedback (accepted / revision / refused + reason)
  before a deadline; once it has passed with no entry, the **gestionnaire** can enter it (start point & duration → Q16, Q17).
  "Overdue" is computed from dates in queries (no cron).
- Editing core project data allowed only before `Soumis`. Archiving (never deleting) by authorised roles (Q18).
- Refusal / abandon / non-submission require a categorised cause (éligibilité, partenaires, délais, budget, qualité scientifique,
  critères d'évaluation, autre); a refusal stores the reason **given by the external body** (e.g. Conseil européen).
