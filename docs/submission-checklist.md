# Submission checklist (run before every demo and before 17/01/2027)

## Penalty items (−1 each)
- [ ] Database name is `TDW`; app connects with `root` / empty password; port set correctly in `app/config/` for the evaluator
- [ ] DB collation **and every table** = `utf8mb4_bin` (spelling confirmed with professor)
- [ ] Login `admin` / `admin` works (admin role)
- [ ] Login `user` / `user` works
- [ ] Every table has ≥ 3 meaningful rows (no "test1", "aaa", lorem ipsum)

## Compliance
- [ ] MVC with classes everywhere (models, views, controllers)
- [ ] Only HTML5, CSS3, PHP, JS, jQuery, Ajax + libraries approved by the professor (list them in README)
- [ ] No `.htaccess`
- [ ] No delete action anywhere — archive only (sole exception: unconfirmed accounts > 24 h); submitted projects not editable
- [ ] Registration rejects non-institutional e-mails; confirmation + establishment approval work in the demo
- [ ] All content & images dynamic (DB / uploads), demo images present in `uploads/demo/`

## Deliverable
- [ ] Fresh clone into WampServer `www` + import `database/TDW.sql` in phpMyAdmin → app runs with no extra step (except port if different)
- [ ] README: setup steps, accounts, approved libraries, feature list per volet
- [ ] No junk in the repo (`git status` clean, check `git ls-files`)
- [ ] I can explain every file and every function (individual project, AI-assisted code must be fully understood)
