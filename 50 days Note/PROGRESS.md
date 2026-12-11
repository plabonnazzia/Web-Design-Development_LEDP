# PROGRESS.md — resume checklist

Course: Digital Bangladesh Web Design Course (2020).
Repo: `Web-design-Course` (github.com/plabonnazzia)

**How to resume a new session:** read this file, find the first unchecked
`[ ]` item, and continue from there. Check items off only after the phase's
checks pass and the work is committed.

Status legend: `[x]` done and committed · `[~]` written but not verified · `[ ]` not started

---

## Phase 1 — Days 01–12 (HTML + CSS)  ✅ DONE (committed)

- [x] day-01 intro to HTML5 — setup, internet/WWW, editors, first document
- [x] day-02 text, links, images, lists, attributes
- [x] day-03 tables and forms
- [x] day-04 iframe, meta, entities, audio, video, YouTube embed
- [x] day-05 mini project: resume page
- [x] day-06 CSS syntax, ids, classes, div/span
- [x] day-07 text, fonts, backgrounds, links, lists, tables styling
- [x] day-08 box model: border, margin, padding
- [x] day-09 display, positioning, float, width/height, opacity
- [x] day-10 flexbox and grid
- [x] day-11 pseudo-classes/elements, media queries, responsive design
- [x] day-12 mini project: landing page
- [x] Phase 1 checks run + summary reported

## Phase 2 — Days 13–25 (Bootstrap 5, JS, jQuery)  ✅ DONE (committed)

- [x] day-13 Bootstrap grid, typography, utilities
- [x] day-14 Bootstrap tables, forms, buttons, images
- [x] day-15 navbar, dropdown, modal
- [x] day-16 carousel, tabs, accordion, pagination, alerts, progress, list group, breadcrumbs
- [x] day-17 project: portfolio page
- [x] day-18 JS syntax, variables, data types
- [x] day-19 arrays, array methods, operators
- [x] day-20 conditions and loops
- [x] day-21 functions, objects, dates, callbacks, popups
- [x] day-22 DOM and events
- [x] day-23 jQuery syntax, selectors, effects
- [x] day-24 jQuery plugins (Owl Carousel, Isotope, counters, popup)
- [x] day-25 project: todo app (localStorage) + small quiz
- [x] Phase 2 checks run + summary reported

## Phase 3 — Days 26–37 (PSD→HTML, PHP/MySQL)  ✅ DONE (committed)

- [x] day-26 design basics + design-spec.md (coaching-center site)
- [x] day-27 slicing plan: header and hero
- [x] day-28 slicing plan: body and footer + asset export list
- [x] day-29 build header and navigation (Bootstrap)
- [x] day-30 build body, sidebar, footer
- [x] day-31 complete responsive HTML template (base of projects/01)
- [x] day-32 PHP basics: server, syntax, echo, strings, variables
- [x] day-33 arrays, conditions, loops, functions, date/time
- [x] day-34 form handling, validation, sessions
- [x] day-35 MySQL basics, PDO connection, create DB and tables
- [x] day-36 CRUD app (prepared statements, htmlspecialchars)
- [x] day-37 contact form saving to DB + admin list page
- [x] Phase 3 checks run + summary reported

## Phase 4 — Days 38–50 + Project 01  ✅ DONE (committed)

- [x] day-38 install WP via Docker, dashboard tour, file/db structure
- [x] day-39 posts, pages, media, menus, widgets
- [x] day-40 themes, plugins, settings, permalinks
- [x] day-41 shortcodes + first custom post type
- [x] day-42 template hierarchy + child theme
- [x] day-43 theme skeleton: style.css, functions.php, enqueue
- [x] day-44 header.php, footer.php, index.php loop
- [x] day-45 front-page, single, page, archive, 404 templates
- [x] day-46 menus, sidebars/widgets, Customizer
- [x] day-47 custom post types, taxonomies, meta boxes
- [x] day-48 plugin: hooks, Settings API, shortcode, form handler
- [x] day-49 polish: a11y, responsive QA, security, performance checklist
- [x] day-50 release: final README, packaging, tag v1.0.0 instructions
- [x] projects/01-coaching-center (theme `shikkha` + plugin `shikkha-core`)
- [x] Phase 4 checks run + summary reported

## Phase 5 — Projects 02 + 03  ✅ DONE (committed)

- [x] projects/02-restaurant (theme `swad` + plugin `swad-core`)
- [x] projects/03-freelancer-portfolio (theme `folio` + plugin `folio-core`)
- [x] Phase 5 checks run + summary reported

## Phase 6 — Projects 04 + 05  ✅ DONE

_(was CURRENT; both projects built, tested on WP 7.2 + SQLite, committed.)_

- [x] projects/04-clinic-appointment (theme `sheba` + plugin `sheba-core`)
- [x] projects/05-real-estate (theme `basha` + plugin `basha-core`)
- [x] Phase 6 checks run + summary reported

## Phase 7 — Projects 06 + 07  ✅ DONE

- [x] projects/06-job-board (plugin `kajkhoj` + starter theme `kajkhoj-starter`)
- [x] projects/07-travel-packages (theme `ghuraghuri` + plugin `ghuraghuri-core`)
- [x] Phase 7 checks run + summary reported

## Phase 8 — CI, blueprints, docs, root README, verify script

- [x] .github/workflows/ci.yml (php -l, PHPCS, HTML validation)
- [x] .github/workflows/pages.yml (static days → GitHub Pages)
- [x] .github/workflows/release.yml (tag → theme/plugin zips)
- [x] blueprints/<project>.json × 7 + README demo-link notes
- [x] docs/how-to-run.md, curriculum-map.md, soft-skills.md, real-client-case-study.template.md
- [x] scripts/verify.sh (+ .ps1), phpcs.xml.dist, composer.json, docker-compose.yml
- [x] screenshots/README.md (capture list + empty Lighthouse tables)
- [x] Root README.md (10-section order) + day folders all referenced
- [x] Phase 8 checks run + summary reported

## Phase 9 — Packaging

- [x] dist/ installable zips (14: 7 themes + 7 plugins)
- [x] wordpress-web-design-50-days-with-git.zip (from parent dir)
- [x] wordpress-web-design-50-days-clean.zip (from parent dir)
- [x] Final manual checklist printed for the user

---

## Verification notes (updated each phase)

### Phase 9 (done)
- **14 zips built** by `tools/build-dist.py` (sorted entries, fixed timestamps, so
  two builds of one commit are byte-identical): 7 themes + 7 plugins, 18–35 KB
  each, plus `manifest.txt`, `CHECKSUMS.txt` and `FINAL-CHECKLIST.md` in `dist/`.
- **Installed for real, not just zipped:** all 14 went through WordPress's own
  `Theme_Upgrader` / `Plugin_Upgrader` (the code behind "Upload Theme" and
  "Upload Plugin") into a second WordPress copy, were activated one project at a
  time, and then answered **7/7 front pages 200 with exactly one `<h1>`, 9/9 own
  post-type archives 200, 0 fatals, 0 PHP notices.** That is the half a zip can
  prove: valid archive, readable headers, right folder name, plugin activates.
- **Two bugs packaging found that no test had:**
  1. project 07's plugin declared `Text Domain: ghuraghuri` while its folder and
     `.pot` were `ghuraghuri-core` — 207 string calls moved to `ghuraghuri-core`,
     the `.pot` regenerated (185 strings), and `matrix7.py` re-run: **133/133**.
     `tools/check-repo.py` now checks header == folder == `.pot` X-Domain for all
     fourteen packages (44 checks, up from 30), so this class of bug cannot come
     back silently.
  2. the licence was three different things: `LICENSE` said MIT, 12 packages said
     GPL-2.0-or-later, project 01 said MIT. `LICENSE` is now the GPL-2.0 text,
     all 14 headers agree, and the README says which half is GPL and which is MIT.
- **Two repo archives** in the parent directory: `-with-git.zip` (4716 files,
  includes `.git`, `vendor/`, `node_modules/` so it runs offline) and
  `-clean.zip` (525 files: exactly the tracked tree). `dist/` is excluded from
  both — zipping the build output into the archive is how you get a 100 MB file
  that cannot be rebuilt.
- **Not runtime-tested:** nothing about appearance, still. The zip test proves
  the packages install and render a 200; it does not prove they look right, and
  `docs/final-manual-checklist.md` is the list of what a human still has to look
  at — with the two Docker/Playground items at the end, still unrun.

### Phase 8 (done)
- **The gap Phase 8 was supposed to close:** projects 01, 02 and 03 had no
  shipped harness — their READMEs described hand-run checks nobody could repeat.
  All three now have one, and all three were run twice against a fresh import of
  their own demo content through the real WordPress importer:
  - project 01 — **36/36** (public pages, admission form, lookup, admin queue,
    source). Six of the first failures were my wrong assumptions, not bugs: the
    theme has no `shikkha-course-card` class; the course dropdown's first option
    is `value="0"` "Not sure yet" so option 1 stored an empty title; the plugin
    does **not** dedupe by phone+course; the result lookup is a POST that
    redirects to a GET; a bad nonce gives 403 rather than a silent no-op.
  - project 02 — **41/41**. The capacity rule is real: 12 covers accepted, the
    second 12 on the same slot refused with `capacity`. The harness purges before
    *and* after, because an aborted run left twelve covers in the slot and made
    the next run look broken.
  - project 03 — **38/38**. The reference prefix is `FL-`, not `FOL-`; the
    honeypot field is `folio_website`; the inbox row link carries `view=<id>` and
    the actions (`replied`, `spam`, `delete`) live in the detail view.
- **Repo-wide checks:** `bash scripts/verify.sh` → **6 passed, 0 failed, 0
  skipped**: structure/WXR/.pot/JSON/YAML (30 checks), `php -l` on **278 files**,
  phpcs WordPress-Extra clean, html-validate on **30 day pages**.
  `tools/check-repo.py` replaced the inline heredoc Python in `verify.sh` (those
  heredocs had unindented bodies and produced eleven phantom failures).
  `verify.sh` now honours `PHP_BIN` for phpcs too — before that, a machine with
  php off PATH reported a false phpcs failure.
- **New:** `docker-compose.yml` + `scripts/docker-entrypoint.sh` (WordPress 6.7 +
  MySQL 8, `setup` and `seed NN`), `docs/` ×4, `screenshots/README.md`, root
  `README.md`, six new `.pot` files (one per theme and plugin for 01–03).
- **Not runtime-tested:** Docker, the Playground blueprints, and all three CI
  workflows. There is no Docker, browser or CI runner in this environment. They
  are reviewed, syntax-checked (`yaml.safe_load`, `sh -n`) and labelled.

### Phase 7 (done)
- **Syntax:** `php -l` → **0 failures on 271 PHP files** repo-wide (48 of them
  new: 11 plugin + 17 theme for project 06, 11 plugin + 20 theme for project 07);
  `node --check` on both new theme scripts; every new stylesheet brace-balanced.
- **Runtime-tested on the same real WordPress 7.2 + SQLite install**, driven over
  HTTP by two harnesses that ship with the projects:
  - project 06 (`kajkhoj`) — **111/111 assertions**: 13 live jobs on the board
    with a past-deadline job excluded *before* the cron runs and a pending job
    invisible, 18 filter/sort combinations, front-end submission (nonce,
    honeypot, 3-per-hour rate limit, min>max swap, 6 refusals), applications
    (5 refusals incl. a `javascript:` CV link and a closed job), the moderation
    queue (approve really publishes, bad nonce changes nothing), the expiry
    sweep (status flips, URL still answers, JSON-LD withdrawn), `JobPosting`
    built only from fields that exist, theme + source checks.
  - project 07 (`ghuraghuri`) — **133/133 assertions**: the price engine checked
    against a second implementation of its own rules (season bands, child fare,
    group discount, extras, deposit rounded up to ৳100), 8 refusals incl. seats
    and min/max group, REST cache miss → hit → invalidated by a save, booking
    with a recomputed total and an HMAC fingerprint of the displayed numbers
    (`stale` on tamper), seats really spent, honeypot, nonce, admin confirm and
    cancel through registered statuses, the line-format parsers normalising and
    reporting, `TouristTrip` JSON-LD, and the theme with the plugin switched off.
- **Both demo-content WXR files imported through the real WordPress Importer
  (0.9.4)** after deleting all site content, and both matrices re-run green on
  the imported data (24 items / 14 terms for 06; 14 items / 10 terms for 07).
  `.pot` files from `tools/make-pot.py` (146 / 40 for 06; 185 / 76 for 07).
- **Honest gaps, stated in both READMEs:** no browser here, so no visual,
  responsive, focus-state or JS-interaction claim is made — project 07's live
  price preview (`fetch` to the REST route) is the one piece of shipped
  behaviour with no test behind it, and its endpoint is tested separately.
  Seat reservation in 07 is not transaction-safe (documented; project 04 is
  where that problem is solved). MySQL, real email, `uninstall.php` execution
  and load were not tested in either project.
- **Bug the process caught in project 06:** an expired job stayed on the board
  because the query had no deadline clause — the fix forced the `pre_get_posts`
  merge to rebuild its relation explicitly. In project 07: the archive's search
  box filtered nothing (the keyword never reached the main query), and confirmed
  bookings vanished from the bookings screen because `confirmed` was not a
  registered post status.

### Phase 6 (done)
- **Syntax:** `php -l` → **0 failures on 196 PHP files** repo-wide (29 of them
  new: 6 plugin + 23 theme for project 04, 7 plugin + 24 theme for project 05);
  `node --check` → 0 on 18 JS files; **33 stylesheets brace-balanced**.
- **Runtime-tested on the same real WordPress 7.2 + SQLite install**, driven over
  HTTP from two `requests` harnesses that ship with the projects
  (`projects/04-clinic-appointment/tests/`, `projects/05-real-estate/tests/`):
  - project 04 — **47/47 assertions** (slot generation, lead time, 45-day window,
    a *two-parallel-POST* double-booking race settled by the UNIQUE index,
    validation, honeypot, forged nonce, reference+phone lookup, admin status
    workflow incl. cancel-frees-the-slot, no_show, delete, filters, 403 on a
    stripped nonce, JSON slot feed, plugin-off degradation).
  - project 05 — **51/51 assertions** (11 filter combinations + sorting +
    pagination, viewing requests valid/invalid/honeypot/forged-nonce, inbox row
    actions + 403, dashboard widget, calculator against an independent EMI
    calculation and its clamping, meta-box sanitiser, price formatting helpers,
    archive/taxonomy/single/404 rendering, plugin-off degradation).
- **Both demo-content WXR files were imported through the real WordPress Importer
  (0.9.4)** and the matrices were then run against the imported content: 8
  doctors with meta for 04, 12 listings with area/type terms for 05, 0 import
  failures. `.pot` files generated by `tools/make-pot.py` (114 / 125 / 116 / 115
  strings).
- **html-validate** on five rendered pages (project 04 home + doctor + bookings,
  project 05 home + filtered archive + single + calculator): the only remaining
  rules are `attr-quotes` and `no-trailing-whitespace` on **WordPress core's own
  markup**. Real defects it caught and we fixed: duplicate `id="book"` (04),
  an empty `<h2>` from an empty shortcode title (04), duplicate
  `id="property-N"` for a listing shown twice (05).
- **Bugs fixed this phase, all found by testing:** 04 — completing a visit freed
  its spent slot; a failed lookup said nothing; deactivation left `/doctors/`
  rendering the front page; the placeholder phone produced `tel:01`. 05 — the
  archive ignored the filters entirely (the main query was never filtered); a
  price sort compared rents with sale prices; `absint()` turned a negative price
  positive; `৳28.0 lakh` from a float/int `===`; 9-per-page vs 10-per-page.
- **Still not tested (unchanged, on purpose):** real MySQL, any browser
  rendering, Lighthouse/CWV, email sending, load beyond a couple of requests,
  and `uninstall.php` execution. Every README says so in its own table.

### Phase 5 (done)
- **Syntax:** `php -l` → **0 errors** on **61** PHP files across both new
  projects; `node --check` → 0 errors on 3 JS files; both stylesheets
  brace-balanced (258/258 and 233/233) with a non-ASCII audit.
- **Runtime-tested on the same real WordPress 7.2 + SQLite install** — both
  projects activated, seeded and exercised over HTTP, then the next project
  activated on top (deactivating the previous plugin, which is itself a test
  that the theme degrades without its plugin).
- **Project 02 (swad):** menu archive renders 6 sections / 8 dishes with prices
  and badges; **capacity enforced** — 12 covers into a 20-seat slot succeeded,
  a second party of 12 was refused, 4+4 filled it exactly and the next party of
  1 got `?swad_errors=capacity`; covers-per-slot admin view showed 20 of 20;
  forged nonce, bad fields, past dates, impossible dates (`2026-02-31`),
  +90 days, off-window times and closed days all refused; honeypot wrote
  nothing; open/closed logic verified at 16 timestamps including a window that
  runs past midnight.
- **Project 03 (folio):** 6 projects + 6 skills seeded; `?skill=php` → 3 cards,
  `?skill=css` → 1; enquiry lifecycle (valid → reference, junk email / short
  message / missing name → refused, forged nonce refused, honeypot stored
  nothing, 3 links filed as **spam not dropped**); enquiries switched off in
  Settings → form replaced and POST refused with `folio_errors=closed`;
  `min_length` change respected; **Settings API round trip** through
  `options.php` persisted all six values and the new badge text appeared on the
  front end; invalid email kept the previous address; read-on-open moved
  `new` → `read` and dropped the unread count to 0; inbox actions refused with
  **403** when the nonce was stripped; dashboard widget rendered the count.
- **Six real bugs found by testing and fixed** (four in project 02, two in 03):
  1. `booking_time` was a `TIME` column storing `19:30:00` while the capacity SUM
     compared `'19:30'` — MySQL coerces that, **SQLite does not**, so capacity was
     never counted and the room could be oversold. Now `VARCHAR(5)` + a `1.0.1`
     migration using `SUBSTR()`.
  2. the "capacity vs fields" refusal label was decided by **searching the error
     message for the word "cover"** — replaced with an explicit flag.
  3. a restaurant open until 01:00 reported itself **closed at 19:00**, because
     any window with `close < open` was skipped for the whole current day.
  4. `sanitize_email()` was applied before `is_email()`, so a junk address was
     **silently discarded** instead of rejected.
  5. the admin post-action redirect dropped `post_type` and landed on
     WordPress's "invalid page" screen.
  6. `add_settings_error()` is **admin-only**, so the settings sanitizer fataled
     when called outside wp-admin (WP-CLI, REST, tests).
  Plus one navigation bug: `get_permalink()` inside the grid shortcode returned
  the first post in the loop on an archive, so **every filter chip linked to a
  single project** instead of the filtered grid.
- **NOT tested:** real **MySQL** (everything ran on SQLite — and bug 1 above is
  exactly the class of bug a MySQL-only test would have shipped); **visual
  rendering** — no browser here, so all three designs are code-reviewed, never
  seen; **Lighthouse** — tables left blank on purpose; email delivery.
- Test-harness false alarms worth recording so they are not re-investigated:
  `grep -o` on a shared prefix made 6 settings fields look like 1; an unencoded
  `&` in a curl `-d` value made the settings redirect look like it dropped
  `page`; both re-tested and correct.

### Phase 4 (done)
- **Syntax:** `php -l` → **0 errors** on all **58** PHP files in phase 4 +
  `projects/01` (days 38–50 + theme + plugin). `node --check` → **0 errors** on
  the 2 JS files (`day-44/…/theme.js`, `theme/shikkha/assets/js/theme.js`).
  `demo-content.xml` parses as well-formed XML. No HTML files in this phase
  (theme templates are PHP), so html-validate had nothing new to check.
- **Runtime-tested for real** — a genuine **WordPress 7.2** install (PHP 8.3.27
  built-in server + official *SQLite Database Integration* drop-in, because this
  sandbox has no MySQL server), theme `shikkha` + plugin `shikkha-core` symlinked
  in and activated, demo content seeded through `wp_insert_post()`:
  - plugin activates cleanly; `wp_shikkha_admissions` created by `dbDelta`;
    all 3 CPTs + both taxonomies register; all 4 shortcodes registered.
  - `shikkha_core_insert_admission()` → real row + reference `SHK-ENYWA6`;
    lookup finds it; a bogus reference returns **null**.
  - 7-day NEW rule: true for today, **false at −30 days** (verified on the front
    page: 2 of 4 seeded notices carried a NEW badge, the 2 older ones did not).
  - HTTP: front page 200, course archive 200 (3 cards, fee meta), notice archive
    200, single notice 200 (pinned marker has an accessible name), single course
    200 (CTA + facts line), teacher archive 200, search 200, **404 → real 404
    status + helpful template** (no redirect to home).
  - Public form, logged out: valid POST → **302 with `shikkha_status=sent` and a
    `SHK-…` reference**, success message + reference rendered; result lookup
    shows the applicant and `Pending`; **forged nonce rejected**; bad fields →
    `shikkha_errors=fields`; **no row written** on either failure path.
  - Admin screen `?page=shikkha-admissions` while logged out → 302 to login.
  - CSS/JS assets served 200 (14 KB / 2.6 KB); 3 block patterns, 9-colour editor
    palette, 3 menus and 4 widget areas all registered.
  - Bengali `.mo` loads: `Notice board` → **নোটিশ বোর্ড**.
  - **0 PHP warnings/notices/deprecations** in `debug.log` with `WP_DEBUG` on.
- **Two real bugs found by that testing and fixed:**
  1. the SRI filters were anchored on `<script src='`, but WP 7.2 emits
     `<script id="…" src="…">` — the Bootstrap **JS** tag silently shipped with
     no `integrity`. All three copies (theme, day-43, day-44) now insert the
     attribute after `<script `/`<link `; the tag now carries `integrity` +
     `crossorigin` (verified in the served HTML).
  2. `hero_text` fell back to the empty tagline, printing an empty `<p class="lead">`
     on a fresh install — now falls back to a translated sentence.
- **NOT tested, stated plainly in the READMEs:** real **MySQL** (schema and all
  queries ran through SQLite — `dbDelta`/`$wpdb->prepare()` details are
  MySQL-specific; import `db.php`'s schema on a MySQL host before trusting it);
  **visual rendering** — no browser here, so layout, dark-mode colours and hover
  states are code-reviewed only; **Lighthouse** — tables left empty on purpose;
  email sending (nothing is emailed by design).

### Phase 3 (done)
- **HTML/JS:** html-validate 10.17.1 → **0 errors** on all 30 HTML files in the
  repo (exit 0, including the 3 new template pages of days 29–31);
  `node --check` → **0 errors** on the new `script.js` files (days 30, 31).
  Local keyword/href/src/url()/`require __DIR__` reference check: **ALL OK**.
- **PHP syntax:** `php -l` → **0 errors** on all 13 PHP files
  (day 32 ×1, day 33 ×1, day 34 ×1, day 35 ×2, day 36 ×4, day 37 ×4).
- **Runtime-tested for real** with `php -S` + `curl` (static PHP 8.3.27):
  - day 32: page renders, constants/strings/UTF-8 Bangla output correct,
    **0 raw `<?php`** occurrences in the served HTML (no source leak).
  - day 33: arrays/conditions/loops/functions/date tables render; `is_within_7_days()`
    returns true for −2 days, false for −30 days.
  - day 34: full round trip — validation errors (name/email/phone/message,
    `aria-invalid`), **bad CSRF rejected**, valid POST → **302 to ?sent=1**,
    flash message shown once, row stored in session, visit counter increments,
    `?reset=1` clears the session. **No PHP warnings/notices/deprecations logged.**
  - days 35–37: the "database unreachable" paths (the honest sandbox state):
    friendly setup panel, **no driver error or credentials leaked to the page**,
    error written to the PHP error log instead; day-36 `GET delete.php` →
    **405 Method Not Allowed**; DELETE with bad CSRF → 302 and no action;
    day-37 login with a wrong password → vague "wrong username or password"
    (no account enumeration), dashboard **not** reachable while logged out,
    logout → 302, contact-form validation works. **0 PHP warnings logged.**
- **NOT runtime-tested (stated plainly in each README):** every SQL statement in
  days 35–37. There is no MySQL server binary in this sandbox
  (`which mysqld mariadbd mysql` → empty) and no root to install one, so the
  queries were syntax-checked by `php -l`, exercised only on their failure
  paths, and reviewed by hand. Import `database.sql` via Docker/XAMPP to verify.
- No browser here: the CSS layout/responsive behaviour of days 26–31 and the
  sticky header/scroll-spy JS were **code-reviewed, not visually verified**.

### Phase 2 (done)
- `node --check` on all 9 JS files (days 18–25): **0 syntax errors**.
- html-validate (recommended + `.htmlvalidate.json`): **0 errors** on all
  25 HTML files so far. Fixed for real: `label[for]` pointing at progressbar
  divs (→ spans), dropdown `role="button"` anchor (→ real `<button>`).
  Config disables 5 rules with documented reasons (inline style teaching,
  Bootstrap progress/modal patterns, etc.).
- Every CDN asset's `integrity` hash was **computed by downloading the file**
  (Bootstrap 5.3.3, jQuery 3.7.1, Owl 2.3.4, Isotope 3.0.6, Waypoints 4.0.1,
  Counter-Up 1.0.0, Magnific 1.2.0) — no guessed hashes.
- Local href/src/url() reference check: **OK**.
- Plugin licenses noted honestly in day-24 README (MIT/GPL; linked, not vendored).
- Not run: actual browser rendering of carousels/filters/counters (no GUI) —
  plugin behaviour is "code-reviewed, not runtime-tested" here.


### Phase 1 (done)
- html-validate 10.17.1 (recommended rules + repo `.htmlvalidate.json`): **0 errors** on all 13 HTML files.
- Python reference checker: every local `href`/`src`/`url()` resolves to a real file: **OK**.
- Manual review: each README has Topic / Course unit / What I built / Key concepts / Files / How to run / Practice ideas.
- Not run: browser rendering (no GUI here) — pages are plain static HTML/CSS and must be eyeballed by you.


- **Phase 1 environment:** Node v20.20.2, Python 3.13, static PHP 8.3.27 (cli),
  zip. No Docker, no Composer, no MySQL server, no gettext (`msgfmt`) locally.
  PHP will be lint-checked with `php -l`; WordPress runtime testing will be
  attempted with PHP built-in server + SQLite drop-in in later phases, and
  anything not actually executed will be labelled "not runtime-tested".
