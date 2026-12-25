# Architecture

## Stack (imposed)

- **Server**: WAMP or XAMPP (Apache + PHP 8.x + MySQL/MariaDB + phpMyAdmin). No CLI-only PHP/MySQL setup.
- **Back-end**: plain PHP, object-oriented, **MVC with classes for models, views and controllers**. No framework, no Composer.
- **Front-end**: HTML5, CSS3 (modular files, animations), JavaScript, **jQuery**, **Ajax** (JSON endpoints).
- **Map**: Leaflet + OpenStreetMap (suggested by the professor).
- **DB**: MySQL database `TDW`, `root` / empty password, collation `utf8mb4_bin` on DB **and** every table.
- **No `.htaccess`** → routing through query parameters on a single front controller.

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

## Roles & access (working assumption — see Q1)

| Area | Visitor | Porteur | Gestionnaire | Ministère | Admin |
|---|:-:|:-:|:-:|:-:|:-:|
| Public pages | ✔ | ✔ | ✔ | ✔ | ✔ |
| Own projects (create/edit until submitted, history) | | ✔ | | | ✔ |
| Establishment projects: lifecycle, decision, reasons, evaluator comments | | | ✔ | | ✔ |
| National table, dashboard, failure analysis, partners, map | | | (own est.) | ✔ | ✔ |
| Users, reference data, public content/images | | | | | ✔ |

## Project lifecycle (state machine)

```mermaid
stateDiagram-v2
    [*] --> Intention
    Intention --> Draft
    Draft --> Preparation
    Preparation --> Soumis
    Soumis --> Evaluation
    Evaluation --> Accepte
    Evaluation --> Refuse
    Intention --> Abandonne : reason required
    Draft --> Abandonne : reason required
    Preparation --> Abandonne : reason required
    Refuse --> [*]
    Accepte --> [*]
    Abandonne --> [*]
```

- Each transition is logged (who, when, from, to, comment) → progress history (volet 2).
- Editing core project data allowed only before `Soumis`. Archiving (never deleting) allowed at any time by authorised roles.
- Refusal / abandon require at least one categorised cause (éligibilité, partenaires, délais, budget, qualité scientifique, critères d'évaluation, autre).
