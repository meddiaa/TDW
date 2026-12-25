# Submission Checklist (Run Before Every Session & Before 17/01/2027)

## 1. Zero-Penalty Verification (−1 pt each if missed)
- [ ] Database name is **`TDW`**, MySQL user is **`root`** (lowercase), password is **`''` (empty)** (port configurable in `app/config/`; `3308` on dev WampServer, noted in README)
- [ ] Database collation **and every single table** use **`utf8mb4_bin`**
- [ ] Account **`admin` / `admin`** (lowercase) logs in to the Admin interface
- [ ] Account **`user` / `user`** (lowercase) logs in to the Porteur space
- [ ] Every table contains **≥ 3 meaningful rows** (ESI, ESTIN, USTHB, realistic projects, real foreign universities — zero `"test"`, `"aaa"`, or lorem ipsum)

## 2. Architecture, Course Sprints & Functional Rules
- [ ] **MVC with OOP classes for Models, Views, AND Controllers**; database connection isolated in its own PDO class (`PDO::ATTR_EMULATE_PREPARES => false`, prepared statements, `htmlspecialchars`, server-side validation — Courses 5 & 6)
- [ ] **No `.htaccess`** anywhere in the repository
- [ ] Only approved external libraries are used (**jQuery, Leaflet + OpenStreetMap, Chart.js, Natural Earth 1:110m GeoJSON, Bootstrap / Tailwind**), all stored locally in `assets/vendor/` & `assets/data/` and listed in `README.md`
- [ ] **Public Home Page** is 100% dynamic from DB and showcases the course objectives:
  - Sticky top horizontal navbar with hover-only level-2 dropdowns
  - 4-image CSS diaporama (5% side margins, 2% black gap, slow left-to-right loop, pauses on hover)
  - Styled HTML table (merged common cells `rowspan`/`colspan`, dotted borders, light-grey 1st row & 1st col, alternating row colors, jQuery column sort & search)
  - Proposal form hidden from unauthenticated visitors; HTML5 `<video>`; footer `mailto:` link; responsive on mobile
- [ ] **Classification**: 1 `portée` + 1 `nature` per project, both manageable by admin
- [ ] **Confidential projects**: porteur can declare title + type only until officially assigned
- [ ] **No delete** on business data; **only the porteur** can archive and restore his own non-submitted items; submitted projects cannot be edited
- [ ] **Accounts**: registration blocks Gmail/Yahoo/Outlook/etc., checks admin-configured institutional domains, enforces 24 h email confirmation (lazy purge deletes expired unconfirmed accounts) + establishment gestionnaire approval; at least 3 establishment gestionnaire accounts (**ESI, ESTIN, USTHB**) work

## 3. Deliverable & Oral Defense Readiness (CRITICAL — Course 1 p. 53)
- [ ] Fresh copy in WampServer + import `database/TDW.sql` in phpMyAdmin → works immediately
- [ ] `git status` clean; no PDFs, IDE folders, or temporary uploads tracked (`uploads/demo/` IS tracked)
- [ ] **I can explain every file, class, method, SQL query, CSS rule, and jQuery/Ajax call without ambiguity** (unexplained AI code = 0/20)
