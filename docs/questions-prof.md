# Questions for the professor

> "Les spécifications ne sont pas liées à votre interprétation mais à celle du client."
> Record each answer (date + answer) and update [requirements.md](requirements.md) / [decisions.md](decisions.md).
> Status: ✅ answered · 🟡 partially answered · ❓ open. **Priority P1 = blocks the database schema.**

## Open / partially answered

| # | P | Question | Working assumption | Status / answer |
|---|---|---|---|---|
| Q14 | P1 | Collation: confirm spelling **`utf8mb4_bin`** (subject prints "utfmb4_bin"). Windows MySQL stores `TDW` as `tdw`: acceptable? | `utf8mb4_bin`; `TDW` everywhere in scripts. | ❓ |
| Q2 | P1 | Full list of **natures** (recherche, conception, coopération, mobilité, formation, …?) and can a project have **several natures**? Is "mobilité ECM" a nature or a programme? | Natures = admin-managed list; multiple allowed (N–N). Mobilité ECM = nature. | 🟡 two axes confirmed (portée × nature) |
| Q4 | P1 | **Confidential entry by the gestionnaire**: in which circumstances? What data can he collect (identity of porteur? title? summary?)? Who can consult it (gestionnaire only, ministry as anonymous stats)? | Project flagged *confidentiel*, created by the gestionnaire on behalf of the porteur; details visible to porteur + gestionnaire + admin only; counted (anonymously) in national stats. | ❓ |
| Q15 | P1 | **Establishment accounts**: who creates them (admin? ministry? "le gestionnaire"?), is the gestionnaire attached to one establishment, and how does the ministry transmit the account (e-mail, printed, in-app)? | Admin creates one *gestionnaire* account per establishment; ministry sends credentials outside the platform (or via the demo outbox). | 🟡 |
| Q16 | P1 | **Feedback deadline**: starting point (submission date? call closing date? expected decision date?), duration, and from when may the gestionnaire enter it? | Starts at the expected decision date entered by the porteur (fallback: submission date); duration = admin parameter (e.g. 30 days); gestionnaire may enter only after expiry. | ❓ |
| Q17 | P2 | Does the **refusal reason** follow the same deadline as the feedback? | Same deadline. | ❓ |
| Q18 | P2 | **Archiving rights**: who can archive what (porteur his intentions/drafts? gestionnaire? admin only?), and can archived items be restored? | Porteur archives his non-submitted items; gestionnaire/admin any item of their scope; restore by admin. | ❓ |
| Q19 | P1 | **Institutional domains**: which are admissible (e.g. `esi.dz`, `usthb.dz`, `*.edu.dz`, `*.univ-xxx.dz`)? Who configures them (admin? each gestionnaire for his establishment?). Is the domain → establishment mapping automatic? | Admin manages a list domain → establishment; registration picks the establishment from the domain; blacklist of public providers as a second check. | 🟡 |
| Q21 | P1 | **Sending e-mails** from WampServer: is PHP `mail()` + SMTP config acceptable, is PHPMailer allowed, or can e-mails be **simulated** (demo outbox in the app)? | Demo outbox table + page showing the confirmation link; real `mail()` attempted if configured. | ❓ |
| Q22 | P2 | After a **demande de révision**, can the porteur edit the project again and resubmit (back to préparation)? | Yes: révision → préparation (editable) → new submission, all logged. | ❓ |
| Q23 | P2 | Who **approves** a researcher joining the establishment: the gestionnaire account of that establishment? | Yes, the gestionnaire. | 🟡 |
| Q24 | P2 | Is the 24 h purge expected to be **automatic** (no cron on WAMP) or is a lazy purge at each request acceptable? Must the `user/user` account be pre-confirmed/approved in the seed? | Lazy purge; `user` pre-confirmed & approved. | ❓ |
| Q7 | P1 | **Libraries**: approval for Leaflet + OpenStreetMap, a chart library (Chart.js?), a world-countries GeoJSON, an icon font? | Ask; fallback = hand-made Canvas/SVG charts. | 🟡 Leaflet suggested, must be validated |
| Q20 | P2 | **Session deliverables** for the weeks of 2, 9 and 16 January (course 1, p. 51)? | See roadmap milestones. | ❓ |
| Q25 | P2 | **DB port for the delivery**: 3306 (default) or 3308? | Config default = 3308 for dev, single constant to change; README explains it. | ❓ |
| Q3 | P2 | "Région": wilaya, or larger regions (Centre, Est, Ouest, Sud)? | Region groups wilayas. | ❓ |
| Q4b | P3 | Partner "établissement associé": foreign institution itself or Algerian establishment? | Foreign institution; Algerian establishments come through projects. | ❓ |
| Q5 | P2 | Partner uniqueness: name only, name + country, name + city? | Normalised name + country. | ❓ |
| Q8 | P2 | Model **calls for proposals** (appels) with open/close dates per programme/year? | Yes, `appel` entity. | ❓ |
| Q10 | P3 | Content of the public pages for visitors? | Home slideshow, programmes, open calls, news, login/registration. | ❓ |
| Q12 | P3 | Support needs at intention: predefined categories or free text? | Categories + free text. | ❓ |
| Q13 | P3 | Which "important dates"? | Intention, call deadline, submission, expected decision, decision, start, end. | ❓ |

## Answered

| # | Question | Answer (25/12/2026) |
|---|---|---|
| Q1 | Spaces / roles | Three spaces: porteur, management & administration, ministry consultation & analysis. Roles: porteur/chercheur, gestionnaire, ministère, admin. |
| Q6 | Who declares the lifecycle steps and the outcome? | The porteur declares intention → brouillon → préparation, the submission, and the external feedback; the gestionnaire takes over after the deadline. |
| Q9 | Data editable after submission? | Editable only before submission (subject). Revision case → Q22. |
| Q11 | Budget format | **Estimate only**; optional for mobilité ECM; final amounts negotiated outside the platform. |
| Q-int | What is an intention? | An idea declared by a porteur considering an application, possibly needing help; contact & support happen outside the platform. |
| Q-dir | Must every project start as an intention? | No: a project or an already-made submission can be declared directly. |
| Q-mail | Account e-mails | Institutional only (no Gmail/Outlook/Yahoo); confirmation e-mail; unconfirmed after 24 h → account deleted; establishment approval also required. |
| Q-env | Environment | WampServer, MySQL on 127.0.0.1:3308 here, port configurable; PDO prepared statements + server-side validation as in course 5. |
