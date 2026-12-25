# Architecture

## Stack & Approved Libraries

- **Server**: **WampServer** (`C:\wamp64` on dev machine: Apache 2.4.71 on port `80`, PHP 8.x, MySQL 9.7.4 on `127.0.0.1:3308`, phpMyAdmin).
  All DB connection settings (`host`, `port`, `dbname = TDW`, `user = root`, `password = ''`) live in **one config file** (`app/config/`), making the port configurable in one line for grading.
- **Back-end**: plain PHP 8.x, OOP, **MVC with classes for Models, Views AND Controllers** (Course 6, Objectif 9).
  Database access strictly in a dedicated PDO connection/base-model class (`PDO::ATTR_EMULATE_PREPARES => false`, prepared statements, server-side validation — Course 5).
- **Front-end**: HTML5, CSS3 (modular custom CSS showcasing course features + professor-approved **Bootstrap** / **Tailwind**), JavaScript, **jQuery**, **Ajax** (`$.ajax` / `$.getJSON`).
- **Visualisations & Map (professor-approved, vendored locally in `assets/vendor/` & `assets/data/`)**:
  - **Chart.js** — histograms, pie/doughnut charts, evolution curves, failure rankings.
  - **Leaflet** + **OpenStreetMap** tiles + **Natural Earth 1:110m countries GeoJSON** — interactive world map with continent → country navigation.
- **Database**: MySQL `TDW`, `root` / `''`, collation **`utf8mb4_bin`** on DB and every table.
- **No `.htaccess`** → single entry point `index.php` with query-string routing (`index.php?c=...&a=...`).

## Request Flow

```mermaid
flowchart LR
    B["Browser (HTML / jQuery Ajax)"] --> FC["index.php (front controller)"]
    FC --> R["Router"]
    R --> C["Controller class (auth/role/CSRF, validation)"]
    C --> M["Model class (PDO prepared statements)"]
    M --> DB[("MySQL TDW (utf8mb4_bin)")]
    C --> V["View class (layout + reusable components)"]
    V --> B
    C -- "JSON {success, data, message}" --> B
```

## Public Home Page Structure (from Course Objectifs 1–9)

Every block below is rendered by OOP View classes from dynamic database tables (manageable by the admin — zero hard-coded content or images):

```mermaid
flowchart TD
    NAV["1. Sticky Top Horizontal Navbar (level-1 items + hover-only level-2 dropdowns + Login/Register)"]
    HERO["2. Dynamic Site Title (stylized display font) + 4-Image CSS Diaporama (5% side margins, 2% black gap, slow L→R infinite loop, pause on hover)"]
    DESC["3. Dynamic Platform Description & Key Figures"]
    CALLS["4. Active Calls & Programmes / News Cards (open calls first)"]
    TBL["5. Dynamic Table Showcase / Public Projects & Team Structure (merged common cells rowspan/colspan, dotted borders, light-grey 1st row & 1st col, alternating rows, jQuery sort & column search)"]
    FORM["6. Project Intention / Proposal Section (form displayed ONLY to authenticated porteurs; CTA to login/register for visitors)"]
    VID["7. Dynamic Embedded HTML5 Video"]
    FOOT["8. Footer (dynamic links, institutional partners, mailto: contact link)"]
    NAV --> HERO --> DESC --> CALLS --> TBL --> FORM --> VID --> FOOT
```

## Folder Structure

```
Projet_vf/
├── index.php                 # Single entry point (front controller)
├── app/
│   ├── config/               # DB & app configuration (TDW, 127.0.0.1, port 3308, root, '')
│   ├── core/                 # Database (separate PDO class), Model, View, Controller, Router,
│   │                         #   Session, Auth, Csrf, Validator, Upload
│   ├── helpers/              # Reusable utility functions (escaping, dates, formatting, slugs)
│   ├── controllers/          # AccueilController, AuthController, ProjetController, PartenaireController,
│   │                         #   ConsultationController, TableauBordController, CarteController, AdminController…
│   ├── models/               # UtilisateurModel, ProjetModel, PartenaireModel, StatistiqueModel, ContenuModel…
│   └── views/                # OOP View classes (every view is a PHP class, per Course 6 Objectif 9)
│       ├── layouts/          #   PublicLayoutView, EspaceLayoutView (porteur / gestionnaire / ministère / admin)
│       ├── components/       #   NavbarView, DiaporamaView, TableView (generic reusable table), FooterView, AlertView
│       ├── public/           #   AccueilView, AppelPublicView, AuthView…
│       ├── porteur/          #   PorteurProjetView, PorteurHistoriqueView…
│       ├── gestionnaire/     #   GestionnaireProjetView, GestionnaireAdhesionView…
│       ├── ministere/        #   ConsultationNationaleView, TableauBordView, AnalyseEchecView, CarteMondeView…
│       └── admin/            #   AdminUtilisateurView, AdminReferentielView, AdminContenuView…
├── assets/
│   ├── css/
│   │   ├── base/             # variables, typography (@font-face), responsive media queries
│   │   ├── components/       # sticky hover menu, CSS diaporama (@keyframes), course-styled tables, forms, cards
│   │   └── pages/            # dashboard, pipeline, map, back-office
│   ├── js/
│   │   └── modules/          # table-sort-search.js (jQuery), ajax-filters.js, dashboard-charts.js, world-map.js…
│   ├── img/                  # static UI icons/placeholders only
│   ├── data/                 # ne_110m_admin_0_countries.geojson (Natural Earth 1:110m)
│   └── vendor/               # local copies of jQuery, Bootstrap/Tailwind, Chart.js, Leaflet
├── uploads/
│   ├── documents/            # runtime project attachments (git-ignored)
│   ├── images/               # runtime uploaded images (git-ignored)
│   └── demo/                 # seeded slideshow images, logos, demo video, sample PDFs (COMMITTED)
├── database/                 # schema.sql, seed.sql, and final phpMyAdmin export TDW.sql
└── docs/                     # project documentation
```

## Three Spaces & Role Matrix

| Capability | Visitor | Porteur (`user`) | Gestionnaire (ESI, ESTIN, USTHB…) | Ministère | Admin (`admin`) |
|---|:-:|:-:|:-:|:-:|:-:|
| Dynamic public home page, calls, video, contact | ✔ | ✔ | ✔ | ✔ | ✔ |
| Self-register (blocks Gmail/Yahoo… + checks admin domain whitelist) | ✔ | | | | |
| Declare intention (standard or **confidential**: title + type only) | | ✔ | | | |
| Move own project `intention → brouillon → préparation → soumis` & direct declaration | | ✔ | | | |
| **Archive and restore** own non-submitted items | | ✔ | | | |
| Enter external feedback & refusal reason within deadline | | ✔ | | | |
| Approve researcher membership to establishment | | | ✔ (own est.) | | ✔ |
| Officially assign/validate confidential intention to porteur | | | ✔ (own est.) | | ✔ |
| Take over external feedback / refusal reason **after deadline** | | | ✔ (own est.) | | ✔ |
| Follow establishment projects & difficulties | | | ✔ (own est.) | | ✔ |
| National table, combinable filters, dashboard, failure & partner analysis, world map | | | | ✔ | ✔ |
| Create establishment accounts, configure email domains, portées, natures, content & images | | | | | ✔ |

## Account Registration & Login Flow

```mermaid
sequenceDiagram
    participant R as Researcher
    participant P as Platform
    participant G as Establishment Gestionnaire
    R->>P: Register (login, institutional email, establishment, password)
    P->>P: 1. Reject blacklisted public domains (gmail, yahoo, outlook...)
    P->>P: 2. Verify domain is in admin's accepted institutional domains
    P-->>R: Send confirmation link (24 h token; also logged in demo outbox)
    alt Confirmed within 24 h
        R->>P: Confirm email within 24 h
        P->>G: Pending establishment membership approval
        G->>P: Approve researcher
        P-->>R: Full access to Porteur space
    else Unconfirmed > 24 h
        P->>P: Lazy purge deletes unconfirmed account
    end
```

- **Demo accounts**: `admin` / `admin` and `user` / `user` authenticate by `login` (or email) and are seeded as confirmed + approved so the professor can log in immediately.
- **Establishment accounts**: seeded with at least 3 valid gestionnaire accounts (**ESI**, **ESTIN**, **USTHB**), plus at least 1 **Ministère** account.

## Project Lifecycle (State Machine)

```mermaid
stateDiagram-v2
    [*] --> Intention : porteur declares idea (optional: confidentiel = title + type only)
    [*] --> Brouillon : direct project declaration
    [*] --> Soumis : already-made submission declared
    Intention --> Brouillon : porteur (once assigned if confidential; fills details)
    Brouillon --> Preparation : porteur
    Preparation --> Soumis : porteur (locks core project edits)
    Soumis --> Evaluation
    Evaluation --> Accepte : feedback entered
    Evaluation --> Revision : revision requested
    Evaluation --> Refuse : feedback + external body motif
    Revision --> Preparation : unlocks for revision
    Intention --> Abandonne : motif required
    Brouillon --> Abandonne : motif required
    Preparation --> Abandonne : motif required
```

- **Confidential mode**: while `confidentiel = 1` and not yet officially assigned, only `titre`, `id_portee`, `id_nature` (and porteur/establishment link) are stored/required; full fields are completed once assigned.
- **Archiving**: `archived_at` timestamp toggled **only by the porteur** on his own non-submitted items (restore sets `archived_at = NULL`). Never `DELETE` a project row.
