# Questions for the professor

> "Les spécifications ne sont pas liées à votre interprétation mais à celle du client." Ask these **early**.
> Record each answer (date + answer) and update [requirements.md](requirements.md) / [decisions.md](decisions.md).

| # | Question | Our working assumption | Answer (date) |
|---|---|---|---|
| Q1 | Which roles/accounts are expected? Is `user/user` a **porteur**? Is there a separate **ministry** account, a **gestionnaire** per establishment, an **évaluateur** role? | Roles: admin, ministère, gestionnaire, porteur. `user` = porteur. Evaluator comments entered by gestionnaire. | |
| Q2 | Project "type": is *national/international* one dimension and *recherche/coopération/mobilité/formation* another, or one single list? Can a project have several types? | Two dimensions: **portée** (national/international) + **nature** (recherche, coopération, mobilité, formation). | |
| Q3 | "Région": Algerian **wilaya**, or larger regions (Centre, Est, Ouest, Sud…)? | Regions group wilayas; establishment → wilaya → region. | |
| Q4 | Partner "établissement associé": the partner's own institution, or the Algerian establishment it works with? | Partner = foreign institution; Algerian establishments come through the projects. | |
| Q5 | Partner uniqueness: what identifies a duplicate (name only, name + country, name + city)? | Normalised name + country. | |
| Q6 | Who declares the effective submission and enters the final decision: porteur, gestionnaire, or both? | Porteur prepares & requests submission; gestionnaire declares submission and decision. | |
| Q7 | Libraries: jQuery is taught; Leaflet is suggested. Are **Chart.js** (charts) and a **world-countries GeoJSON** (Natural Earth, public domain) allowed? Icon font? | Ask before using. Fallback: hand-made charts with Canvas/SVG. | |
| Q8 | "Appels en cours": is it a call whose deadline isn't passed? Should we model **calls for proposals** (appels) per programme/year? | Yes: `appel` entity with opening/closing dates. | |
| Q9 | After submission, which data can still change (documents? partners?) — only lifecycle/evaluation data? | Core data frozen after "soumis"; only status, evaluation, comments, decision added. | |
| Q10 | Content of the **public interface**: what must a visitor see (open calls, programmes, news, public stats, success stories)? | Home (slideshow), open calls, programmes, news, login. | |
| Q11 | Budget: single amount, or requested vs granted, or detailed lines? | Requested + granted amounts (DZD). | |
| Q12 | Support needs ("besoins d'accompagnement"): predefined categories or free text? | Predefined categories + optional free text. | |
| Q13 | "Dates importantes": which ones are expected? | Intention, call deadline, submission, decision, start, end. | |
| Q14 | Windows MySQL stores `TDW` as `tdw` — acceptable? | Keep `TDW` in all scripts; note in README. | |
