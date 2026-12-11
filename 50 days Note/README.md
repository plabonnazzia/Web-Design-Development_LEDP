# 50 days of web design, then seven WordPress projects

Course material: fifty numbered folders of exercises, then seven client-shaped
projects built as a WordPress theme + plugin pair each. Everything here was
written, run and tested in one sitting per day — including the parts that went
wrong, which are written down rather than tidied away.

This is not a tutorial you read. Every day folder is a thing you can open, and
every project is something you can install, break and fix.

## Provenance

Author: see GitHub profile

Capstone rebuilt from my notes of the Digital Bangladesh Web Design Course (2020).

## 1. What this is

* **Days 01–50** — small, self-contained exercises: an HTML page, a CSS layout, a
  jQuery widget, a PHP form, a WordPress theme skeleton. Days 27–28 and 38–50 are
  mostly worksheets and code rather than pages, and say so.
* **Seven projects** — each a complete theme + plugin pair for a fictional
  Chittagong business, each with demo content, tests and a README that is honest
  about its gaps.
* **The tooling** — `scripts/verify.sh`, a coding standard, CI workflows,
  Playground blueprints, and the `.pot` generator.

| # | Project (theme + plugin) | The idea that makes it different | Harness | Demo content |
| --- | --- | --- | --- | --- |
| 01 | **Shikkha** — coaching centre · [`projects/01-coaching-center`](./projects/01-coaching-center/) | A plugin-owned **custom table** for admissions with a reference number the applicant can look up | `matrix1.py` **36** | 15 items, 2 terms |
| 02 | **Swad** — restaurant · [`projects/02-restaurant`](./projects/02-restaurant/) | Menu as CPT with price/spice/availability meta; reservations in a table with a **capacity rule** on the server | `matrix2.py` **41** | 17 items, 12 terms |
| 03 | **Folio** — freelancer portfolio · [`projects/03-freelancer-portfolio`](./projects/03-freelancer-portfolio/) | Filterable work grid plus an **enquiry inbox** in its own table, not an email | `matrix3.py` **38** | 11 items, 11 terms |
| 04 | **Sheba** — clinic appointments · [`projects/04-clinic-appointment`](./projects/04-clinic-appointment/) | A slot table with a **UNIQUE index**: the database, not PHP, prevents double booking | `matrix4.py` + `matrix4b.py` **35 + 12** | 13 items, 6 terms |
| 05 | **Basha** — real estate · [`projects/05-real-estate`](./projects/05-real-estate/) | **CPT-only**: viewings are private posts, and prices are parsed from lakh/crore text | `matrix5.py` **51** | 17 items, 10 terms |
| 06 | **Kajkhoj** — job board · [`projects/06-job-board`](./projects/06-job-board/) | Two **anonymous write paths** with rate limiting, a moderation queue and an expiry sweep | `matrix6.py` **111** | 24 items, 14 terms |
| 07 | **Ghuraghuri** — travel packages · [`projects/07-travel-packages`](./projects/07-travel-packages/) | **Derived data computed twice**: line-format calendars parsed on save, a quote engine on two surfaces, a cached REST route | `matrix7.py` **133** | 14 items, 10 terms |

Each project folder holds a theme, a plugin, `demo-content/*.xml` for the real
WordPress importer, `.pot` files for both halves, a `tests/` harness with its own
README, and a case-study README that ends with what was **not** tested.

## 2. Read it in this order

1. [`docs/curriculum-map.md`](./docs/curriculum-map.md) — what each day produces
   and which project it feeds.
2. A project README — start with
   [`projects/07-travel-packages`](./projects/07-travel-packages/README.md) if you
   want to see the most developed one.
3. [`docs/how-to-run.md`](./docs/how-to-run.md) — day pages, Docker, an existing
   WordPress, or Playground in the browser.
4. [`docs/soft-skills.md`](./docs/soft-skills.md) — the quoting, scope and
   handover habits the projects keep bumping into.

## 3. The fifty days


### Days 01–05 — HTML: the document, text, links, media, forms
- **01** [`day-01-intro-html`](./day-01-intro-html/) — Setup, the Internet/WWW, editors, and your first HTML5 document- **02** [`day-02-text-links-images`](./day-02-text-links-images/) — Headings, paragraphs, links, images, lists, attributes- **03** [`day-03-tables-forms`](./day-03-tables-forms/) — Tables and forms- **04** [`day-04-media-embeds`](./day-04-media-embeds/) — iframe, meta, entities, audio, video, YouTube embed- **05** [`day-05-resume-page`](./day-05-resume-page/) — Mini project: resume page
### Days 06–12 — CSS: text, box model, layout, flex/grid, responsive
- **06** [`day-06-css-basics`](./day-06-css-basics/) — CSS syntax, ids, classes, div/span- **07** [`day-07-text-styling`](./day-07-text-styling/) — Text, fonts, backgrounds, links, lists, tables styling- **08** [`day-08-box-model`](./day-08-box-model/) — The box model: border, margin, padding- **09** [`day-09-layout-display`](./day-09-layout-display/) — Display, positioning, float, width/height, opacity- **10** [`day-10-flexbox-grid`](./day-10-flexbox-grid/) — Flexbox and CSS Grid- **11** [`day-11-responsive`](./day-11-responsive/) — Pseudo-classes, pseudo-elements, media queries, responsive design- **12** [`day-12-landing-page`](./day-12-landing-page/) — Mini project: responsive landing page
### Days 13–17 — Bootstrap 5: grid, components, navbar, the extras, a portfolio page
- **13** [`day-13-bootstrap-grid`](./day-13-bootstrap-grid/) — Bootstrap 5: grid, typography, utilities- **14** [`day-14-bootstrap-components`](./day-14-bootstrap-components/) — Bootstrap 5: tables, forms, buttons, images- **15** [`day-15-bootstrap-navbar`](./day-15-bootstrap-navbar/) — Bootstrap 5: navbar, dropdown, modal- **16** [`day-16-bootstrap-extras`](./day-16-bootstrap-extras/) — Bootstrap 5: carousel, tabs, accordion, pagination, alerts, progress, list group, breadcrumbs- **17** [`day-17-bootstrap-portfolio`](./day-17-bootstrap-portfolio/) — Project: portfolio page (Bootstrap 5)
### Days 18–25 — JavaScript and jQuery: the language, the DOM, events, plugins, two small apps
- **18** [`day-18-js-basics`](./day-18-js-basics/) — JavaScript: syntax, variables, data types- **19** [`day-19-js-arrays`](./day-19-js-arrays/) — JavaScript: arrays, array methods, operators- **20** [`day-20-js-conditions-loops`](./day-20-js-conditions-loops/) — JavaScript: conditions and loops- **21** [`day-21-js-functions`](./day-21-js-functions/) — JavaScript: functions, objects, dates, callbacks, popups- **22** [`day-22-js-dom-events`](./day-22-js-dom-events/) — JavaScript: DOM and events- **23** [`day-23-jquery-basics`](./day-23-jquery-basics/) — jQuery: syntax, selectors, effects- **24** [`day-24-jquery-plugins`](./day-24-jquery-plugins/) — jQuery plugins: Owl Carousel, Isotope, counters, popup- **25** [`day-25-js-projects`](./day-25-js-projects/) — Projects: todo app (localStorage) + small quiz
### Days 26–31 — Design and slicing: a spec, a plan, an asset list, the template that becomes project 01
- **26** [`day-26-design-basics`](./day-26-design-basics/) — Design basics + design-spec.md (coaching-center site)- **27** [`day-27-slicing-header-hero`](./day-27-slicing-header-hero/) — Slicing plan: header and hero- **28** [`day-28-slicing-body-footer`](./day-28-slicing-body-footer/) — Slicing plan: body and footer + asset export list- **29** [`day-29-build-header-nav`](./day-29-build-header-nav/) — Build: header and navigation (Bootstrap)- **30** [`day-30-build-body-sidebar-footer`](./day-30-build-body-sidebar-footer/) — Build: body, sidebar, footer- **31** [`day-31-responsive-template`](./day-31-responsive-template/) — Project: complete responsive HTML template (base of project 01)
### Days 32–37 — PHP and MySQL: syntax, forms, sessions, PDO, CRUD, a contact form with an admin panel
- **32** [`day-32-php-basics`](./day-32-php-basics/) — PHP basics: local server, syntax, echo, strings, variables- **33** [`day-33-php-arrays-loops`](./day-33-php-arrays-loops/) — PHP: arrays, conditions, loops, functions, date/time- **34** [`day-34-php-forms-sessions`](./day-34-php-forms-sessions/) — PHP: form handling, validation, sessions- **35** [`day-35-mysql-pdo`](./day-35-mysql-pdo/) — MySQL: schema design, PDO connection, prepared statements- **36** [`day-36-crud`](./day-36-crud/) — CRUD: create, read, update, delete with prepared statements- **37** [`day-37-contact-admin`](./day-37-contact-admin/) — Module project: contact form + admin panel
### Days 38–50 — WordPress: install, content, shortcodes, hierarchy, themes, CPTs, plugins, QA, release
- **38** [`day-38-install-wordpress`](./day-38-install-wordpress/) — Installing WordPress: Docker, dashboard tour, file &amp; database structure- **39** [`day-39-content-structure`](./day-39-content-structure/) — Posts, pages, media, menus, widgets- **40** [`day-40-settings-permalinks`](./day-40-settings-permalinks/) — Themes, plugins, settings, permalinks- **41** [`day-41-shortcodes-cpt`](./day-41-shortcodes-cpt/) — Shortcodes + your first custom post type- **42** [`day-42-template-hierarchy`](./day-42-template-hierarchy/) — Template hierarchy + child themes- **43** [`day-43-theme-skeleton`](./day-43-theme-skeleton/) — Theme skeleton: `style.css`, `functions.php`, enqueueing- **44** [`day-44-header-footer-loop`](./day-44-header-footer-loop/) — `header.php`, `footer.php` and the loop- **45** [`day-45-theme-templates`](./day-45-theme-templates/) — `front-page`, `single`, `page`, `archive`, `search`, `404`- **46** [`day-46-menus-widgets-customizer`](./day-46-menus-widgets-customizer/) — Menus, widgets and the Customizer- **47** [`day-47-cpt-taxonomies-meta`](./day-47-cpt-taxonomies-meta/) — Custom post types, taxonomies and meta boxes- **48** [`day-48-plugin-development`](./day-48-plugin-development/) — Plugin development: hooks, Settings API, shortcode, form handler- **49** [`day-49-qa-polish`](./day-49-qa-polish/) — Polish: accessibility, responsive QA, security, performance- **50** [`day-50-release`](./day-50-release/) — Release: final README, packaging, tagging v1.0.0

## 4. What has been verified, and how

Everything below was **executed**, on WordPress 7.2 / PHP 8.3 with the SQLite
drop-in, over HTTP, against a site with each project's demo content imported
through the real WordPress importer.

| Check | Result |
| --- | --- |
| `php -l` on every PHP file | **278 files, 0 failures** |
| `phpcs` with WordPress-Extra (`phpcs.xml.dist`) | **0 errors, 0 warnings** (578 fixed by phpcbf + 144 handled by hand, each with a reason) |
| `html-validate` on the day pages | **30 pages, 0 messages** |
| `bash scripts/verify.sh` | **44 structural checks** (structure, WXR, `.pot`, text domains, JSON, YAML) plus the three linters: **6 passed, 0 failed, 0 skipped** |
| Project harnesses | **36 + 41 + 38 + 35 + 12 + 51 + 111 + 133 = 457 assertions**, every one re-run after the repo-wide reformat |
| Demo content | all seven WXR files imported with **0 failures** and the harness re-run green on the imported data |
| The 14 installable zips | installed with `Theme_Upgrader` / `Plugin_Upgrader` — the code behind "Upload Theme" and "Upload Plugin" — into a second WordPress, activated one project at a time: **14/14 installed, 7/7 front pages 200 with exactly one `<h1>`, 9/9 own archives 200, 0 fatals, 0 notices** |

Build the release artefacts:

```bash
python3 tools/build-dist.py --repo-zips
# dist/            14 zips + manifest.txt + CHECKSUMS.txt + FINAL-CHECKLIST.md
# ../*-with-git.zip  4716 files, history and dependencies included
# ../*-clean.zip     525 files, no history, no dependencies
```

Run it yourself:

```bash
bash scripts/verify.sh                  # no WordPress needed
composer install && npm install         # for phpcs and html-validate
bash scripts/verify.sh --require-tools  # fails if a linter is missing
```

## 5. What has *not* been verified — read this before trusting anything

* **Nothing visual.** There is no GUI browser in the environment that built this,
  so layout, breakpoints, focus states, contrast, hover states and the jQuery
  interactions are **unverified**. There are no screenshots in this repository
  and none were invented; [`screenshots/README.md`](./screenshots/README.md) is a
  capture list instead, with empty Lighthouse tables.
* **MySQL.** Everything ran on SQLite. The two places most likely to differ
  (a `LIKE`-on-text month filter and a lexical sort on a text column in project
  07) are named in that README.
* **Docker, Playground and the CI workflows.** Written and reviewed, not run —
  there is no Docker, no browser and no CI runner here. `docker-compose.yml`,
  `blueprints/*.json` and `.github/workflows/*` should be treated as the first
  thing to debug, not as proven.
* **No email, no payments, no real gateway.** Project 07's booking is a queue,
  not a checkout, and says so on the form.
* **No concurrency, no load test.** Project 07's seat reservation is explicitly
  not transaction-safe; project 04 is where that problem is actually solved.
* **`uninstall.php` never executed.** Only its guard is checked.
* **Translations.** `.pot` files are generated and one `bn_BD` catalogue exists,
  but no harness switches locale or checks a translated screen.

## 6. Repository layout

```
day-01-…/ … day-50-…/     exercises; each has a README, some have a page
projects/01…07/           theme/ + plugin/ + demo-content/ + tests/ + README
tools/                    make-pot.py, build-pages.py, make-blueprints.py, check-repo.py, build-dist.py
scripts/                  verify.sh (bash + static/runtime), verify.ps1, docker-entrypoint.sh
docs/                     how-to-run, curriculum-map, soft-skills, case-study template
blueprints/               seven WordPress Playground blueprints
screenshots/README.md     the capture list and the reason the folder is empty
dist/                     build output, gitignored: 14 theme/plugin zips + checksums
.github/workflows/        ci.yml, pages.yml, release.yml
phpcs.xml.dist            WordPress-Extra, with each exclusion justified in a comment
```

Conventions worth knowing:

* **Commits** follow `day-NN: …`, `feat(projects/NN): …`,
  `test(projects/NN,MN): …`, `docs: …`, `style(projects): …`, `fix(…): …`.
* **Packaging** is `python3 tools/build-dist.py`: sorted, fixed-timestamp zips, so
  two builds of the same commit are byte-identical and a release can be diffed.
* **`.pot` files** are made with `python3 tools/make-pot.py SRC DOMAIN OUT`
  — no gettext here, so the script reads the `__()` calls directly.
* **Helper PHP files** (`_check7.php`, `_purge2.php`, …) live in each project's
  `tests/helpers/` and read the database directly. They are scaffolding and must
  never be copied into a real site.
* **Nothing is pushed anywhere**, no credentials are committed, and the demo
  phone numbers are `01XXXXXXXXX` on purpose.

## 7. The unglamorous parts

**Accessibility** — every template has one `<h1>`, a skip link before the header,
labelled form fields, `aria-expanded` on the menu toggle, `aria-current` on the
active filter chip, and visible focus styles. That is the floor, not a
Certificate of Conformance; the harnesses check the markup, not the experience.

**Security posture** — output escaped, `$wpdb->prepare()` for every value (table
names come from `$wpdb->prefix`), nonces on every write, capability checks on
every admin action, honeypots on the four public forms, rate limiting on project
06, and no `eval`, no `extract`, no `$_REQUEST`.

**i18n** — every user-facing string goes through the text domain, both halves of
each project ship a `.pot`, and project 01 keeps a `bn_BD` catalogue.

**Progressive enhancement** — the tour price preview, the menu toggle and the
filters all work without JavaScript; the script only makes them nicer. This is
stated because it is tested only at the endpoint level, not in a browser.

## 8. Using this as a learner

Do the day folder, then delete it and do it again in half the time. The projects
are ordered so each one adds exactly one new idea: a custom table, then a
taxonomy, then a database constraint, then private posts, then anonymous writes,
then derived data. Copying a project wholesale teaches the least; breaking one
deliberately (drop the UNIQUE index, remove the nonce, stop escaping) and watching
a test go red teaches the most.

## 9. Using this as a teacher

The `tests/matrix*.py` harnesses are the marking scheme. They run against a real
WordPress, print one line per assertion, and fail loudly. The READMEs list what
each project does **not** verify, so a student cannot claim a visual result from
a green run.

## 10. Licence and credits

GPL-2.0-or-later for the fourteen themes and plugins — the same licence as
WordPress, which is what a theme or plugin needs to be distributable — and the
full licence text is in `LICENSE`. The prose in the day folders and the scripts
in `tools/` are MIT: copy them into your own course without asking. (The headers
disagreed for two of the fourteen packages until the packaging step; all fourteen
now declare the same thing, and `tools/check-repo.py` checks it.)
Every business, price, name and departure date in the demo content is invented;
the phone numbers are placeholders. Built with WordPress 7.2, PHP 8.3,
WordPress-Extra, html-validate and a lot of SQLite.
