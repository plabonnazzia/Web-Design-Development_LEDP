# Project 06 test harness

`matrix6.py` produced the results table in `../README.md`: **111 assertions** in
eight sections — board and filters (A), front-end submission (B), applications
(C), moderation (D), expiry (E), structured data (F), theme and fallbacks (G),
source checks (H). Every assertion is an HTTP request plus a string or JSON
check. No browser is involved, so nothing here proves how the site looks.

```bash
WP_USER=admin WP_PASS='your-local-password' python3 matrix6.py
```

`WP_PASS` is required — without it the script exits before running anything, so
an admin section can never be silently skipped. The URL is hard-coded to
`http://127.0.0.1:8899`; change `BASE` at the top to point somewhere else.

## What the run needs

* WordPress with the **Kajkhoj** plugin active and **Kajkhoj Starter** active.
* The demo content imported from `../demo-content/kajkhoj-demo.xml` — the
  assertions count specific jobs (13 open, 6 in `it`, 2 remote, 1 internship…).
* The helper endpoints below, copied into the WordPress root. They are
  scaffolding, they read the database directly, and they must not exist on a
  real site.

| Helper | Used for |
| --- | --- |
| `_purge6.php` | between runs: deletes front-end-submitted jobs and `@test.example` applications, clears the rate-limit transients, restores the two jobs the expiry tests disturb, and puts the pending job back |
| `_check6.php` | reads one job by title or one application by email, as JSON (status, salary, reference, source) |
| `_expire6.php` | moves a job's closing date into the past and runs `kajkhoj_expire_jobs()` |

The rest are one-off scaffolding used to *build* the demo data and are kept so
the numbers in the README can be reproduced from nothing: `_wipe6.php` (delete
all content), `_seed6.php` (14 jobs + 3 applications + 2 notes), `_setup6.php`
(activate, menus, front page, widget), `_setup6b.php` (the same after an import),
`_wxr6.php` (writes the WXR), `_count6.php` (counts by status and taxonomy).

## The run is repeatable

The script purges, then asserts, then leaves the site in a state the next run
purges again. It was run twice in a row from the same database state at
111/111 both times, and once more after wiping all content and re-importing
`kajkhoj-demo.xml` through the real WordPress importer — also 111/111.

## What it deliberately does not test

* Anything visual: layout, responsive breakpoints, the mobile menu opening, the
  focus ring. There is no browser in this environment, so these are unverified.
* Real cron. The expiry sweep is called directly through `_expire6.php`; WP-Cron
  itself is never allowed to fire.
* Real email (nothing in this project sends any), file uploads (there are none),
  `uninstall.php` execution, MySQL, or more than a couple of concurrent requests.
