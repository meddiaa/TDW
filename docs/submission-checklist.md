# Submission checklist (run before every demo and before 17/01/2027)

## Penalty items (−1 each)
- [ ] Database name is `TDW`; app connects with `root` / empty password
- [ ] DB collation **and every table** = `utf8mb4_bin`
- [ ] Login `admin` / `admin` works (admin role)
- [ ] Login `user` / `user` works
- [ ] Every table has ≥ 3 meaningful rows (no "test1", "aaa", lorem ipsum)

## Compliance
- [ ] MVC with classes everywhere (models, views, controllers)
- [ ] Only HTML5, CSS3, PHP, JS, jQuery, Ajax + libraries approved by the professor (list them in README)
- [ ] No `.htaccess`
- [ ] No delete action anywhere — archive only; submitted projects not editable
- [ ] All content & images dynamic (DB / uploads), demo images present in `uploads/demo/`

## Deliverable
- [ ] Fresh clone into WAMP/XAMPP `www`/`htdocs` + import `database/TDW.sql` in phpMyAdmin → app runs with no extra step
- [ ] README: setup steps, accounts, approved libraries, feature list per volet
- [ ] No junk in the repo (`git status` clean, check `git ls-files`)
- [ ] I can explain every file and every function (individual project, AI-assisted code must be fully understood)
