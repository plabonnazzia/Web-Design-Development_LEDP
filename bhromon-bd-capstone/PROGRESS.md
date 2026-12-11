# PROGRESS — Bhromon BD capstone

A learning project: a tour-package booking site in plain PHP 8 + SQLite. **No
payments, no email, no real clients, no real bookings.** Every command in this
file was run in this environment; nothing here is a claim about a browser I do
not have.

Resume instruction for a new session:

> Read PROGRESS.md and continue from the next unchecked item.

---

## Phase 0 — environment checks and plan  ✅ (this commit)

### Commands run, and what they printed

**1. PHP version**

```
$ /home/user/.tools/php -v
PHP 8.3.27 (cli) (built: Nov 19 2025 02:58:09) (NTS gcc 14.2.0)
Copyright (c) The PHP Group
Zend Engine v4.3.27, Copyright (c) Zend Technologies
```

`php` is **not on `PATH`** in this sandbox; the binary lives at
`/home/user/.tools/php`. Everything below and in later phases was run with that
absolute path (or `export PATH=/home/user/.tools:$PATH` first). On your own
machine `php` will be on the path and the command in the README is just `php`.

**2. Required extensions**

```
$ /home/user/.tools/php -m | grep -i -E "pdo_sqlite|sqlite3|fileinfo|mbstring"
fileinfo
mbstring
pdo_sqlite
sqlite3
```

All four are present. Everything else the project needs is core or bundled:
`session`, `json`, `pcre`, `hash`, `filter`.

**3. Functional probe** (`/tmp/_probe.php`, thrown away — a module list is not
proof, so each thing was actually used):

```
pdo_sqlite_write_read : ok — Sundarbans 3 days @ 12500 (id 1)
sqlite_version        : 3.45.2
finfo_mime            : image/png        (a 1x1 PNG written to /tmp, detected by content)
mbstring              : 19 chars, substr ok: ঢাকা
password_hash         : ok — verify true (algo bcrypt)
session_start         : ok (save_path /tmp)
upload limits         : upload_max_filesize 2M / post_max_size 8M
```

The 2 MB upload ceiling is noted: the tour-image upload will cap at **1.5 MB**
and say so in the UI, rather than promising 5 MB and failing on this PHP build.

**4. Tooling**

```
git 2.47.3 · curl 8.14.1 · node v20.20.2 (not needed by this project)
git identity: plabonnazzia <plabonnazzia@users.noreply.github.com>  (local to this repo)
free space: 20G
```

`php -v` exit 0. Nothing was missing, so the phase-0 stop condition ("if PHP or
pdo_sqlite is missing, stop") did not trigger.

### Decision recorded now, so later phases cannot drift

* **SQLite via PDO** for storage, one file at `database/bhromon.sqlite`
  (git-ignored). `database/schema.sql` and `database/seed.sql` are committed and
  are the only source of truth for structure and sample data.
* **Sample data is labelled as sample data**, in the seed file, in the UI
  (`SAMPLE DATA` badge on seeded tours), and in the README. There are no reviews,
  no testimonials, no ratings, no customer counts and no "trusted by".
* **Images**: self-made CSS gradients and inline SVG only, committed. No
  third-party photographs, no hotlinking. `docs/decisions.md` will list exactly
  which images you must add yourself and under what licence.
* **Payments are not implemented.** A booking is created with status `pending`
  and can be cancelled by its owner or confirmed/cancelled by an admin. No card
  form, no gateway, no fake success screen.

### The ten-line plan (phases 1–6, in order)

1. Scaffolding: `public/`, `src/`, `bin/`, `database/`, layout partials, `helpers.php`, `Database.php`, schema + seed, vendored Bootstrap/jQuery/Icons with licences, `tests/run.php` harness.
2. Public pages: home, tours list with jQuery AJAX search/filter/sort/pagination, tour detail with gallery, itinerary accordion and live price quote, about, contact, custom 404.
3. Auth and user features: register, login, logout, profile, CSRF everywhere, AJAX wishlist toggle, create booking, my-bookings, cancel pending.
4. Admin panel: dashboard counts, tours CRUD with validated image upload, bookings confirm/cancel, contact messages — every route behind a role check.
5. Polish: dark mode, scroll reveal, SEO meta/OG, accessibility pass, a full re-read against the section-4 security list, and more tests.
6. Docs and release: README, `docs/*`, `screenshots/README.md`, CI workflow, final checks, tag `v1.0.0` locally, `../bhromon-bd-capstone-clean.zip`, and the exact push commands for you to run.

---

## Phase 1 — scaffolding, schema/seed, vendored libraries, partials, helpers, test harness  ✅

### What exists now

```
config.example.php        committed; config.php is git-ignored
src/bootstrap.php         config, clock, error policy, autoload-by-require, session
src/Database.php          one PDO connection, splitStatements(), runSqlFile()
src/Pricing.php           the price arithmetic — the server's number, not the browser's
src/Validator.php         rule-based server-side validation (required|min|max|email|…)
src/Csrf.php              per-session token, POST field or X-CSRF-Token header
src/Auth.php              attempt/start/logout, requireLogin, requireAdmin, register
src/UserRepository.php    users + login_attempts (rate limiting)
src/TourRepository.php    search() with filters/sort/paging, featured, related, divisions
src/BookingRepository.php bookings, references, status transitions
src/WishlistRepository.php, src/ContactRepository.php
src/partials/{header,nav,footer,tour-card}.php, src/partials/pages/{home,404,403}.php
database/schema.sql       8 tables, 12 indexes, CHECK constraints, foreign keys
database/seed.sql         11 SAMPLE tours in 8 divisions, 22 gallery rows, 0 users, 0 bookings
bin/init-db.php           --fresh / --no-seed, idempotent
public/index.php          home page (phase 1 version: hero, featured, division tiles)
public/404.php            real 404, custom copy
public/assets/vendor/     Bootstrap 5.3.3, jQuery 3.7.1, Bootstrap Icons 1.11.3 (+ licences)
public/assets/img/        19 self-made SVG placeholders (11 tours, 8 divisions)
public/assets/css/app.css tokens, dark mode, cards, focus rings, reduced motion, print
public/assets/js/app.js   dark-mode toggle, scroll reveal, shared helpers
tests/run.php             18 groups, 232 assertions, in-memory SQLite
```

### Commands run, and what they printed

**1. Vendored libraries** (network was available; nothing is hotlinked)

```
$ npm install bootstrap@5.3.3 jquery@3.7.1 bootstrap-icons@1.11.3
bootstrap.min.css            232,803 bytes
bootstrap.bundle.min.js       80,721 bytes
jquery.min.js                 87,533 bytes
bootstrap-icons.woff2         (font build)
LICENSE files copied: bootstrap/LICENSE, jquery/LICENSE.txt, bootstrap-icons/LICENSE
```

**2. Schema, loaded into an in-memory database**

```
$ php -r '… Database::runSqlFile("database/schema.sql") …'
executed 21 statements; tables: bookings, contact_messages, divisions,
  login_attempts, sqlite_sequence, tour_images, tours, users, wishlist
indexes (12): bookings_reference_unique, bookings_status, bookings_user,
  contact_status, divisions_slug_unique, login_attempts_lookup, tour_images_tour,
  tours_division, tours_featured, tours_slug_unique, tours_status_price, users_email_unique
```

**3. Seed, loaded and inspected**

```
$ php bin/init-db.php --fresh
database: /…/database/bhromon.sqlite
  deleted the old file (--fresh)
  schema: 21 statements
  seed: 14 statements (SAMPLE DATA — see database/seed.sql)
  tables: bookings, contact_messages, divisions, login_attempts, tour_images, tours, users, wishlist
  tours: 11 (11 published, 3 featured) · divisions: 8 · users: 0
No administrator yet. Create one with:
  php bin/create-admin.php
```

Re-run without `--fresh` → `seed skipped: the file already existed`, so the script
is safe to run twice.

**4. Lint** — `php -l` on every PHP file in the repository (25 files, excluding the
vendored library):

```
lint: all 25 PHP files clean
```

**5. Tests** — `php tests/run.php`

```
18 groups · 232 assertions · 232 passed · 0 failed
```

The 18 groups: escaping · helpers · pricing · validator (presence/length) ·
validator (formats and rules) · validator (collected output) · csrf · sql splitter ·
schema · seed data · tour search filters · tour search sort and paging · tour lookup ·
users and rate limiting · auth flow · bookings · wishlist · contact messages.
They run against `sqlite::memory:` built from the committed schema and seed, so
they never touch `database/bhromon.sqlite`.

**6. Smoke test** — the built-in server, real HTTP, real session cookie:

```
$ php -S 127.0.0.1:8125 -t public
  /                              -> 200
  /index.php                     -> 200
  /nonexistent-page              -> 404
  /wp-admin/                     -> 404
  /tour/whatever                 -> 404
  /assets/css/app.css            -> 200   (text/css; charset=UTF-8)
  /assets/img/tours/firni.svg    -> 404   (no such image — expected)
  csrf meta tag present: 1
  Set-Cookie: bhromon_session=…; path=/; HttpOnly; SameSite=Lax
```

I have **no browser** here, so this proves status codes, headers and that the HTML
parses well enough to contain the expected tags. It does not prove the page looks
right, and nothing in this file claims otherwise.

### Three bugs this phase hit, and what they were

1. **`--fresh` deleted the file its own connection was still holding** → the first
   write failed with `SQLSTATE[HY000]: disk I/O error`. bootstrap connects before
   `bin/init-db.php` runs, so the script now re-opens a handle on the new file
   (`Database::usePdo( Database::make( … ) )`).
2. **Splitting SQL on `;` truncated the seed.** One itinerary line reads "A slow
   day south of town; sunset from the hill", and `explode(';')` cut the file in the
   middle of a sentence. `Database::splitStatements()` now tokenises quoted strings
   (including `''`) and skips `--` comments; four assertions in the "sql splitter"
   group cover it.
3. **`php -S` answered unknown paths with 200**, because a missing file falls through
   to `index.php`. `public/index.php` now compares the request path and renders the
   404 page with a real 404 status for anything that is not `/`.

### Deliberately not done in this phase

No auth pages, no tours list, no AJAX, no admin — those are phases 2–4. The home
page here is the scaffolding version; phase 2 replaces it with the carousel and
"how it works" sections. `bin/create-admin.php` exists in the plan for phase 4, so
right now the database has **no administrator** and `init-db.php` says so.

---

## Phase 2 — public pages, AJAX search and filters, tour detail, live price quote  ✅

### What was added

```
public/tours.php              the list: server-rendered first paint + a real GET form
public/tour.php               detail page; unknown slug → real 404
public/api/search.php         JSON: { ok, html, count, total, page, pages, active, empty }
public/api/booking-quote.php  POST: the server's total for tour × guests (CSRF required)
public/about.php, public/contact.php   about page; contact form stored in the database
public/booking.php            the POST target: validates, then requires an account
src/partials/filters.php      the filter form (works with JavaScript off)
src/partials/tour-grid.php    cards + empty state + pagination, shared by the page and the API
src/partials/pages/{tours,tour,about,contact}.php
src/partials/pages/home.php   hero carousel, featured, how it works, divisions, CTA
helpers: filters_from_request(), page_url(), slugify_or_empty()
assets/css/app.css            hero, tiles, filters, gallery, booking card, empty state
assets/js/app.js              AJAX search, live quote, gallery modal, theme, reveal
tests/smoke.sh                bash + curl smoke test against php -S
```

### Commands run, and what they printed

**1. `php -l` on every PHP file** — 38 files, all clean.

**2. `php tests/run.php`** — the suite grew by one group (request filters), because
the tours page and its AJAX endpoint now share `filters_from_request()` and a bug
there would be invisible in the browser:

```
19 groups · 253 assertions · 253 passed · 0 failed
```

**3. `bash tests/smoke.sh`** — real HTTP against `php -S 127.0.0.1:8137 -t public`:

```
public pages
  PASS  GET /                                           (200)
  PASS  GET /tours.php                                  (200)
  PASS  GET /about.php                                  (200)
  PASS  GET /contact.php                                (200)
  PASS  GET /404.php                                    (404)
  PASS  GET /no-such-page                               (404)
  PASS  GET /tour.php with no slug                       (404)
  PASS  GET /tour.php?slug=sundarbans-mangrove-cruise    (200)
  PASS  GET /tour.php?slug=invented                      (404)
  PASS  CSS is served                                    (200)
  PASS  vendored jQuery is served                        (200)
tours page
  PASS  six cards on the first page                      (6)
  PASS  pagination is rendered                           (1)
  PASS  division=sylhet keeps two tours                  (2)
  PASS  an invented division is not fatal                (200)
api/search.php
  PASS  JSON ok flag                                     (true)
  PASS  three tours under 6000                           (3)
  PASS  the fragment contains cards                      (1)
  PASS  an unmatched search reports empty                (true)
  PASS  the empty state is in the fragment               (1)
  PASS  POST to a read-only endpoint is refused          (405)
api/booking-quote.php
  PASS  a CSRF token is on the page                      (64)
  PASS  a quote comes back ok                            (true)
  PASS  no CSRF token means 419                          (419)
  PASS  thirteen guests is refused                       (422)
  PASS  an unknown tour is refused                       (404)
contact form
  PASS  the contact form carries a CSRF field            (64)
  PASS  an invalid message redirects back                (302)
  PASS  a POST without a CSRF token redirects            (302)
booking.php guard
  PASS  GET booking.php redirects                        (302)
  PASS  a valid booking POST asks the visitor to sign in  (302)
  PASS  ...redirecting to the login page                 (1)
  PASS  ...and a stale token is refused, not honoured    (1)
server log: no fatals, no uncaught exceptions, no deprecations, no warnings
== 35 passed, 0 failed ==
```

That is 35 real HTTP assertions, including the two endpoints' JSON, the CSRF
refusals and the 404s. **It is not a visual check.** The markup could be ugly and
every one of these would still pass; nothing here claims otherwise.

### Two things the smoke test caught

1. **A stale CSRF token was being mistaken for a login redirect.** My first smoke
   script wrote a fresh session into the cookie jar before the booking POST, so the
   token no longer matched. The app was right (it refused the write and redirected),
   the *test* was wrong. There is now an explicit check that a stale token is
   refused — a green suite that hides a CSRF refusal would be worse than no suite.
2. **`grep | head` inside `if` always succeeds**, so the "server log" check reported
   a problem it had not found. It now captures the output first and fails only on
   real matches.

### Design notes for this phase

* **One template, two delivery routes.** `src/partials/tour-grid.php` renders the
  grid for `tours.php` and for `api/search.php`, so the AJAX result and the
  no-JavaScript result cannot drift apart. With JavaScript off, the filter form is a
  plain GET form and the pagination is real links.
* **The URL follows the filters.** `history.replaceState` keeps `?q=…&division=…` in
  the address bar, so a filtered list can be bookmarked or sent to somebody.
* **The price on the page is not the price.** `api/booking-quote.php` looks the tour
  up and multiplies *its own* `price` column; editing the form in devtools changes
  what you see, never what is stored. The client-side arithmetic is instant feedback
  only, and the summary says which of the two you are looking at.
* **`booking.php` stops at the login wall.** The whole form is validated on the
  server, then the visitor is asked to sign in; the validated payload is kept in the
  session so phase 3 can finish it after login instead of making them retype it.
  Until phase 3 there is no `my-bookings.php`, and `login.php` does not exist yet —
  the phase-3 commit closes that loop. Recorded here so nobody thinks it is finished.

### Still not done

No authentication pages, no wishlist toggle wiring (the button is rendered but the
endpoint lands in phase 3), no admin panel, no `bin/create-admin.php`. The tours
page and the detail page are complete for this phase.

---

## Phase 3 — accounts, signing in, the wishlist, booking requests  ✅

### What was added

* **`src/BookingFlow.php`** — the only place a booking is written. It re-reads the
  tour from the database, re-runs `Pricing::quote`, validates the customer fields
  and stores `pending`. A posted `price` or `total_price` is never read; the tour's
  own row decides. `stash()` / `stashed()` / `clear()` / `resumeAfterAuth()` finish
  a request that was started before signing in, so nobody retypes a form.
* **`public/register.php`, `public/login.php`, `public/logout.php`** — registration
  forces the role to `user` (no request field can set it) and signs the new account
  in straight away; login uses `Auth::attempt()` (rate limit, `password_verify`,
  `session_regenerate_id`, CSRF rotation) and returns the visitor to a *safe*
  `$_SESSION['intended']` — only a path that starts with `/` and not `//`. Signing
  out needs a CSRF token even though it is a GET.
* **`public/account.php`** — profile and password, two separate POST actions with
  two separate CSRF checks. The email address is read-only by design (changing it
  would need verification mail, which this project deliberately does not send).
  Changing the password verifies the current one, then regenerates the session and
  rotates the CSRF token.
* **`public/my-bookings.php`** — the list, status badges, and cancelling a pending
  request. The UPDATE carries `user_id` *and* `status = 'pending'` in its WHERE
  clause, so a double click, a stale tab or somebody else's id cannot cancel
  anything else.
* **`public/wishlist.php`** and **`public/api/wishlist.php`** — the page, and the
  JSON endpoint behind the heart (401 signed out, 419 stale token, 422 bad tour,
  405 not a POST; otherwise `{ok,in_wishlist,count,label}`).
* **`public/booking.php`** rewritten end to end: CSRF, tour lookup, `Validator`,
  guest bounds, then either a redirect to the login page (with the payload stashed)
  or a stored request and a redirect to `/my-bookings.php?new=<ref>`.
* **`public/assets/js/app.js`** — `initWishlist()`: one delegated click handler,
  `X-CSRF-Token` from the meta tag, button disabled while the request is in flight,
  icon/`aria-pressed`/count updated from the response, a 401 sending the visitor to
  the sign-in page.
* **Partials** for login, register, account, my bookings, wishlist; a wishlist link
  with a live count badge in `nav.php`; a save button on the tour detail page (a
  sign-in *link* when signed out, because the endpoint would answer 401 anyway);
  `.bookings-table` CSS that turns the table into labelled blocks under 768 px.
* **`tests/cleanup-smoke.php`** — the smoke test now signs up real accounts, so it
  cleans up after itself: only rows whose email ends `@test.example` are deleted.

### Commands run, and what they printed

```
$ /home/user/.tools/php tests/run.php
24 groups · 316 assertions · 316 passed · 0 failed
All good.

$ PHP_BIN=/home/user/.tools/php bash tests/smoke.sh
  ...
server log (errors only)
  no fatals, no uncaught exceptions, no deprecations, no warnings

== 82 passed, 0 failed ==
  cleaned up: 1 account(s), 1 booking row(s), and their rate-limit entries
  users now: 0 · bookings now: 0

$ for f in $(git ls-files '*.php') ...; do php -l "$f"; done
linted 51 files, 0 errors

$ node -e "new Function(fs.readFileSync('public/assets/js/app.js','utf8'))"
app.js parses
```

Five test groups are new: `booking flow — the price comes from the database`,
`bookings — who may cancel what`, `wishlist repository`, `account — profile and
password` and `rate limiting` (24 groups in total now, up from 19). The smoke test grew from
35 to 82 checks; the new ones walk a whole session over real HTTP: register →
account page → save a tour → see it on the wishlist page with the nav badge → book
→ see the reference, the total and a Pending badge → cancel → see Cancelled →
cancel again (no-op) → wrong password → five failures → lock-out message → sign
out → every private page closed again.

### What the tests caught

* **The tour detail page had no save button.** `pages/tour.php` computed
  `$inWishlist` and never used it; the smoke check "the card carries a wishlist
  button" failed first time and the page was fixed rather than the test.
* **Every other failure was in the smoke script, not in the application.** Each
  one taught something worth writing down, because each would have hidden a real
  bug next time:
  * `grep -c` counts *lines*, so "the account page knows who I am" failed with
    `expected 1, got 4` — the name legitimately appears four times. `present()`
    now answers yes/no and never counts.
  * Status badges put their text on the line *after* the `<span>`, so a single
    regex cannot see `class="badge">Pending` at all. Those pages are flattened to
    one line with `tr '\n' ' '` before matching.
  * An *empty* pattern matches every line, which made one check pass for the wrong
    reason (a failed quote request produced an empty string). `present()` treats an
    empty pattern as "not found".
  * A signed-in cookie jar is bounced from `login.php` to `account.php` before the
    password is ever checked, so the wrong-password and rate-limit checks needed
    their own signed-out jar. The app was right; the test was lying.

### Design notes for this phase

* **A booking is always `pending`.** There is no payment step anywhere in the
  project, so no public request can reach `confirmed`. An owner may cancel a
  pending request; `cancelled` is terminal, and `setStatus()` refuses to move a
  cancelled row anywhere.
* **The price the browser shows is not the price that is stored.** The booking POST
  does not contain a price at all — `BookingFlow::create()` reads `tours.price` and
  multiplies it. `tests/run.php` posts a payload full of lies (`unit_price = 1`,
  `total_price = 2`) and asserts the stored total is still the real one.
* **Sign-in finishes what sign-in interrupted.** The stashed payload is consumed
  and cleared, so a refresh cannot create a second booking.
* **Ownership is checked with the row, not the session alone.** Every booking query
  carries `user_id = :user_id`; `findForUser()` returning null produces "That
  booking is not one of yours", not a 500.
* **No claim about appearance.** There is no browser in this environment. The CSS
  and the JS are lint/parse-checked and exercised over HTTP; nothing here says how
  they look.

### Still not done in this phase

No admin panel, no `bin/create-admin.php`, no image upload. `DATABASE.md` and the
rest of `docs/` are still pending. The wishlist page has no "add to a booking" flow,
by design: that is not in the plan.

---

## Phase 4 — the admin panel, image upload, and the first administrator  ✅

### What was added

* **`bin/create-admin.php`** — CLI only (it 404s under a web server). Options
  `--name`, `--email`, `--password`, `--promote`; prompts when a value is missing,
  hides the password with `stty` where it can. `--promote` turns an existing account
  into an administrator without touching its password. There is deliberately no
  web route that creates an administrator: `register.php` always makes a plain
  user, so the first admin has to come from a shell on the server.
* **`src/Upload.php`** — the only code in the project that reads an uploaded file.
  `store()` insists on a real upload (`is_uploaded_file`), then hands the file to
  `inspect()`, which applies every content rule: non-empty, under `max_upload`,
  MIME read with finfo (never the browser's filename or the extension),
  `getimagesize()` must find real dimensions, and the extension written to disk
  comes from the whitelist in `config.php`. The stored name is 20 hex characters,
  so the original name cannot influence anything. `remove()` refuses any path that
  does not resolve inside `uploads/`.
* **`src/TourRepository.php`** — `allForAdmin()`, `uniqueSlug()`, `slugExists()`,
  `create()`, `update()`, `setStatus()`, `delete()`, `addGalleryImage()`,
  `removeGalleryImage()`. `delete()` refuses a tour that has booking requests
  (the RESTRICT foreign key agrees) and removes the uploaded main and gallery
  files after the rows are gone.
* **Five admin screens**, each behind `Auth::requireAdmin()`:
  `public/admin/index.php` (dashboard), `tours.php` (list, publish/unpublish,
  delete), `tour-edit.php` (create and edit, image, gallery), `bookings.php`
  (confirm/cancel), `messages.php` (read/unread/archive). Partials live in
  `src/partials/admin/`, the layout comes from `render_admin_page()`, and every
  admin page carries `<meta name="robots" content="noindex, nofollow">`.
* **`image_url()`** — seeded images live under `assets/img`, uploaded ones under
  `uploads/`, and templates no longer have to know which is which.
* **Text ↔ JSON helpers** — `highlights_to_json()`, `itinerary_to_json()` and the
  two functions that go back, so the admin form edits plain text while the
  database keeps the same JSON the public pages already read.
* **`tests/fixtures/sample.png` and `sample.jpg`** (97 B and 693 B, generated with
  GD) — real images for the tests, so no assertion depends on a file being created
  at test time.

### Commands run, and what they printed

```
$ /home/user/.tools/php tests/run.php
28 groups · 380 assertions · 380 passed · 0 failed
All good.

$ PHP_BIN=/home/user/.tools/php bash tests/smoke.sh
  ...
server log (errors only)
  no fatals, no uncaught exceptions, no deprecations, no warnings

== 130 passed, 0 failed ==
  cleaned up: 2 account(s), 2 booking row(s), 1 smoke tour(s), 2 image file(s)
  users now: 0 · tours now: 11 · bookings now: 0

$ for f in $(git ls-files '*.php') ...; do php -l "$f"; done
linted 64 files, 0 errors
```

The smoke test now signs in as a real administrator created by
`bin/create-admin.php`, creates a tour with a real PNG through the multipart form,
checks the file is served as `image/png` under a random name, uploads a gallery
image, unpublishes and republishes the tour, has a second customer book it,
confirms the request from the admin list, screenshots the badge on both sides,
cancels it, tries to cancel it again, tries to delete a tour that has requests,
sends a contact message and marks it read as an admin, and checks that a plain
signed-in user gets 403 on all four admin screens. Then it cleans up after itself.

### What went wrong, and what it changed

* **The upload rules could not be tested.** `store()` uses `is_uploaded_file()`,
  which is never true under PHP CLI, so the interesting rules were unreachable from
  `tests/run.php`. The fix was not a test-only bypass (that would be a hole in
  production code): the rules moved into `inspect()`, which takes a path, and
  `store()` now calls it. `run.php` tests `inspect()` against real PNG/JPEG files,
  PHP code named `.png`, a text file, an empty file and an oversized file; the
  acceptance path is proven over HTTP in `smoke.sh`.
* **`--promote` asked questions it did not need.** Promoting an existing account
  still prompted for a name and then failed validation with "Name is required".
  The script now looks the email up first: an existing account needs only the flag.
* **The itinerary parser lost a body.** `Day 1 | Sail | Board at dawn` was read as
  title "Day 1", body "Sail". Both `1 | …` and `Day 1 | …` are accepted now, and
  `run.php` pins the round trip.
* **Deleting a tour left its image behind.** `delete()` removed gallery files but
  not `tours.image`. Caught while writing the delete test; the row and both kinds
  of file are removed now.
* **The admin CSS used variables that do not exist** (`--bb-accent`, `--bb-text`;
  the design tokens are `--bb-brand-strong` and `--bb-ink`). Nothing would have
  thrown — the sidebar would just have looked wrong — so it is recorded here
  because a lint cannot catch it and there is no browser in this environment.
* **The smoke test pinned the seed count.** "three tours under 6000" is now
  compared with `SELECT COUNT(*) … WHERE price <= 6000` instead of a remembered
  3, so the check still means something the day the seed grows. Three more smoke
  bugs of my own were fixed: a regex that spanned a line break, a "cancel twice"
  check that never sent the second POST, and an expectation of 403 where 200 is
  the correct answer (a refused delete leaves the published tour alone).

### Design notes for this phase

* **The admin panel does not invent a second set of rules.** The tour form uses the
  same `Validator`, the same `Csrf`, and the same repositories as the public site;
  publishing and deleting are POSTs because a link can be triggered by an `<img>`.
* **Deleting a tour is not a way to erase a customer.** A tour with booking
  requests cannot be deleted, and the message says to unpublish it instead.
* **Sample data is a checkbox, not a footnote.** New tours default to
  `is_sample = 1`, and the public card and detail page show the badge whenever it
  is set, so a tour typed into the admin panel still announces itself as invented.
* **Uploads are files on disk, never rows in the database.** The row holds a
  relative path; `image_url()` decides which root serves it; `.htaccess` in
  `public/uploads` refuses to execute anything even if a check is ever wrong.

### Still not done in this phase

No admin user management (accounts are made by `bin/create-admin.php` and by
`register.php` only), no tour duplication, no image cropping or resizing, no
exports. `README.md`, `docs/*` and `DATABASE.md` are still phase 6.

---

## Phase 5 — headers, accessibility, SEO, more tests, and a security re-read  ✅

### What was added

* **`src/Security.php`** — the response headers, sent from `bootstrap.php` before
  any page can output: `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`,
  `Referrer-Policy`, `Permissions-Policy`, `Cross-Origin-Opener-Policy`, and a
  Content-Security-Policy that is strict enough to be worth having:
  `script-src 'self' 'nonce-…'` with **no** `'unsafe-inline'`. The one inline
  script on every page (the theme snippet that runs before first paint) carries a
  per-request nonce; `X-Powered-By` is removed; HSTS is sent only over HTTPS,
  because sending it over plain HTTP would brick the development server.
* **No inline event handlers anywhere.** The three `onsubmit="return confirm(…)"`
  attributes became `data-confirm="…"`, handled by one delegated listener in
  `app.js`. Without JavaScript the forms still submit — they just do not ask first.
* **`src/Seo.php` + `public/robots.txt` + `bin/build-sitemap.php`** — robots rules
  in one place (the file and `Seo::robots()` are compared by a test, so they cannot
  drift), and a sitemap builder that takes the domain as an argument instead of
  guessing one. `public/sitemap.xml` is generated and git-ignored.
* **`tests/a11y-check.php`** — structural checks on rendered HTML: `html[lang]`,
  exactly one `h1`, a skip link and `<main id="main">`, an `alt` on every image, a
  label (or `aria-label`, or a wrapping label) on every visible form control, a
  name on every link, a `type` on every button, no duplicate ids, no inline
  handlers, a caption on every table.
* **Polish:** a favicon (SVG, so there is no `.ico` to invent), `color-scheme:
  light`/`dark` so date pickers and scrollbars follow the theme, `aria-live` on the
  wishlist count, and `prefers-reduced-motion` already covered from phase 2.
* **More tests:** `tests/run.php` grew to **30 groups / 415 assertions** and
  `tests/smoke.sh` to **159 checks**, which now also fetch 17 rendered pages and
  run the accessibility checker over them.

### Commands run, and what they printed

```
$ /home/user/.tools/php tests/run.php
30 groups · 415 assertions · 415 passed · 0 failed
All good.

$ PHP_BIN=/home/user/.tools/php bash tests/smoke.sh
  ...
security headers and machine-readable files
markup (structure, labels, alt text — not appearance)
== 159 passed, 0 failed ==
  cleaned up: 2 account(s), 2 booking row(s), 1 smoke tour(s), 2 image file(s)

$ /home/user/.tools/php tests/a11y-check.php /tmp/pages/*.html
== 187 passed, 0 failed ==       (16 pages: public, signed-in, and admin)

$ curl -sD - -o /dev/null http://127.0.0.1:8137/
X-Content-Type-Options: nosniff
X-Frame-Options: DENY
Referrer-Policy: strict-origin-when-cross-origin
Permissions-Policy: geolocation=(), microphone=(), camera=(), payment=()
Cross-Origin-Opener-Policy: same-origin
Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-…';
  style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self';
  connect-src 'self'; form-action 'self'; frame-ancestors 'none';
  base-uri 'self'; object-src 'none'
```

### The accessibility pass found three real things

1. **The about page had a table with no caption.** Fixed.
2. **The checker was wrong about card image links.** A link that is
   `aria-hidden="true" tabindex="-1"` is a second way to reach a page that the
   accessibility tree already announces once; it does not need a name. The checker
   now skips it rather than the markup being changed to satisfy a bad rule.
3. **`php -S` does not run `index.php` for a missing `*.php` file**, so my first
   "404 page" capture was PHP's own error page — three a11y failures that were
   really one wrong URL. The suite now fetches `/no-such-page` (no extension).
   Phase 1 recorded the same surprise from the other direction.

### The security re-read, against the section-4 list

| Rule | Where it is enforced, and what was checked |
| --- | --- |
| Output escaping | `e()` on every echo of data; a grep for `echo $var` not wrapped in `e()`/`url()`/`money()`/`nice_date()`/`plural()` returns only ternaries that emit fixed class strings |
| CSRF on every write | all 13 files that read `$_POST` reference `Csrf::`; the smoke test also proves a token-less admin POST changes nothing |
| SQL injection | no query is built by concatenating a variable; every value is a bound parameter (grep, plus the repositories) |
| Session fixation | `session_regenerate_id(true)` on sign-in and on password change, with a fresh CSRF token |
| Passwords | `password_hash`/`password_verify` only, rehashed on login when PHP's cost changes |
| Uploads | one entry point (`Upload`), finfo MIME, size cap, random names, execution denied by `public/uploads/.htaccess` (checked by a test) |
| Open redirect | `$_SESSION['intended']` is used only if it starts with `/` and not `//` |
| Direct object references | every booking and wishlist query carries the owner's id; a stranger's booking id returns "not one of yours" |
| Errors | `display_errors` off unless `config['debug']`; no stack trace reaches a visitor |
| Secrets | `config.php` is ignored; `config.example.php` holds no secrets; no credentials in any committed file |
| Dangerous functions | `shell_exec` appears twice, both in `bin/create-admin.php`, both hard-coded `stty` calls to hide a password prompt |
| Headers / framing / sniffing | `src/Security.php`, verified over HTTP by the smoke test |

### Still not done in this phase

No screenshots (there is no browser in this environment, and inventing them is not
an option), no lighthouse or Core Web Vitals numbers, no automated colour-contrast
measurement. `README.md`, `docs/*`, `DATABASE.md`, the CI workflow and the clean
zip are phase 6.

---

## Phase 6 — documentation, CI, a clean copy, and the tag  ✅

### What was added

* **`README.md`** — what the project is, what it does, what it is not (no payment,
  no email, no browser verification, no deployment), requirements, a five-command
  quick start, the layout, the test commands and the documentation index.
* **`docs/`** — `installation.md` (requirements, config keys, Apache and Nginx,
  permissions, troubleshooting), `architecture.md` (request lifecycle, the layers
  and what each may do, the class list), `features.md` (every route, plus a
  "deliberately absent" section), `file-structure.md` (the annotated tree),
  `testing.md` (what each suite covers **and what none of them proves**),
  `security.md` (the checklist mapped to the code, plus ten known gaps),
  `decisions.md` (fourteen decisions with the rejected alternative and the cost).
* **`DATABASE.md`** — the schema table by table, the relationships, the two JSON
  columns and their text formats, the three queries worth knowing, and how to back
  up or reset.
* **`screenshots/README.md`** — why there are no screenshots, what *is* verified
  about the front end, and an eight-shot list for anyone who wants to take them.
* **`.github/workflows/ci.yml`** — PHP 8.2 and 8.3, lint of every file, a check that
  `app.js` parses, `tests/run.php`, then the documented setup (`cp config…`,
  `bin/init-db.php`) and `tests/smoke.sh`, and finally a step that fails if the
  working tree is dirty afterwards.
* **`v1.0.0`** tagged locally, and `../bhromon-bd-capstone-clean.zip` built from the
  tracked files only.

### Commands run, and what they printed

```
$ for f in $(git ls-files '*.php'); do php -l "$f"; done
linted 68 files, 0 errors

$ php tests/run.php
30 groups · 415 assertions · 415 passed · 0 failed

$ PHP_BIN=/home/user/.tools/php bash tests/smoke.sh
== 159 passed, 0 failed ==
  cleaned up: 2 account(s), 2 booking row(s), 1 smoke tour(s), 2 image file(s)
  users now: 0 · tours now: 11 · bookings now: 0

$ git tag -l
v1.0.0

$ git ls-files | wc -l
127
```

### The fresh-clone test found a real bug

The documentation says "clone, copy the config, run `php bin/init-db.php`, and you
have eleven sample tours". So I tested exactly that: copied the tracked files to
`/tmp/fresh`, ran the four documented commands, and ran both suites.

```
$ php bin/init-db.php
database: /tmp/fresh/database/bhromon.sqlite
  schema: 21 statements
  seed skipped: the file already existed. Use --fresh to rebuild it.
  tours: 0 (0 published, 0 featured) · divisions: 0 · users: 0
```

**Zero tours.** `bootstrap.php` opens the SQLite connection before `init-db.php` gets
to ask whether the file existed — and opening a SQLite path *creates* the file — so
`is_file()` always said yes and the seed was always skipped. Every previous run of
this script had been against a database that already had data, which is why the bug
survived six phases.

The fix: decide "is this a new database?" from the data, not the file. Divisions are
never deleted by the application, so an empty `divisions` table means "nothing here
yet". `--fresh` still rebuilds unconditionally. Re-running the same fresh copy:

```
$ php bin/init-db.php
  schema: 21 statements
  seed: 14 statements (SAMPLE DATA — see database/seed.sql)
  tours: 11 (11 published, 3 featured) · divisions: 8 · users: 0

$ php bin/create-admin.php --name="Fresh Admin" --email="fresh@example.com" --password="freshpass1"
Created administrator Fresh Admin <fresh@example.com> (id 1).

$ php tests/run.php
30 groups · 415 assertions · 415 passed · 0 failed

$ PHP_BIN=… PORT=8232 bash tests/smoke.sh
== 159 passed, 0 failed ==
  cleaned up: 2 account(s), 2 booking row(s), 1 smoke tour(s), 2 image file(s)
  users now: 1 · tours now: 11 · bookings now: 0
```

The quoted `init-db.php` output in `docs/installation.md` was also wrong until this
test: it showed output the script has never printed. It now shows the real one.

Two smaller things came out of writing the docs, both fixed: the repository-root
`.htaccess` had a rewrite condition using `$1` before any rule had captured anything
(it could never match), and `public/.htaccess` sent `X-Frame-Options: SAMEORIGIN`
while `Security.php` sends `DENY`. The Apache file now mirrors the PHP headers and
no longer pretends to send a CSP, because a static copy would overwrite the nonce.

### The clean copy

Built from the tag with `git archive`, not `cp -r`, so it contains exactly the 127
tracked files (including the two that keep `public/uploads/` in git) and nothing
git ignores:

```
$ git archive --format=zip --prefix=bhromon-bd-capstone/ -o ../bhromon-bd-capstone-clean.zip v1.0.0
$ unzip -Z1 ../bhromon-bd-capstone-clean.zip | grep -v '/$' | wc -l
127
$ ls -lh ../bhromon-bd-capstone-clean.zip
-rw-r--r-- 1 user user 795K … bhromon-bd-capstone-clean.zip

absent by design: .git/, config.php, database/bhromon.sqlite,
                  public/uploads/tours/*, public/sitemap.xml
```

And the archive was then treated as a stranger would: unpacked into an empty
directory and installed by following `docs/installation.md` word for word.

```
$ cd /tmp/zipcheck/bhromon-bd-capstone
$ cp config.example.php config.php
$ php bin/init-db.php
  schema: 21 statements
  seed: 14 statements (SAMPLE DATA — see database/seed.sql)
  tours: 11 (11 published, 3 featured) · divisions: 8 · users: 0
$ php bin/create-admin.php --name="Zip Admin" --email="zip@example.com" --password="zippass12"
Created administrator Zip Admin <zip@example.com> (id 1).
$ php tests/run.php
30 groups · 415 assertions · 415 passed · 0 failed
$ PHP_BIN=… PORT=8233 bash tests/smoke.sh
== 159 passed, 0 failed ==
  cleaned up: 2 account(s), 2 booking row(s), 1 smoke tour(s), 2 image file(s)
```

No password, no key and no database file is in the archive: the only matches for
"password_hash" are the schema column and the documentation that describes it.

### Pushing

Nothing in this project was pushed anywhere. There is no remote, no account and no
credential in the repository, and adding one was not part of the task. The exact
commands for the person who owns the repository:

```bash
cd bhromon-bd-capstone
git remote add origin "$REPO_URL"   # paste the SSH URL GitHub shows for the new repository
git branch -M main
git push -u origin main
git push origin v1.0.0
```

Before pushing, decide about `PROGRESS.md`: it is the honest build log and is worth
keeping, but it mentions the development machine's paths.

### Still not done

Screenshots (no browser — see `screenshots/README.md`), any visual or performance
measurement, real email, and a password reset. All four are recorded as gaps in
`docs/features.md` and `docs/security.md` rather than quietly left out.

---

## Phase 7 — a container for the whole thing  ✅ (this commit)

Asked for: "Docker diye shob kisu" — a Dockerfile and a compose file, so the site
runs without installing PHP, and a new archive with both projects in it.

### What was added

| File | What it does |
| --- | --- |
| `Dockerfile` | `php:8.3-apache`, `mod_rewrite`/`headers`/`expires`, document root moved to `public/`, `AllowOverride All`, in the image: `expose_php=Off`, `upload_max_filesize=2M` |
| `docker-compose.yml` | `web` (port 8080, healthcheck) and `cli` (same image, no Apache, behind the `tools` profile); two named volumes |
| `docker/entrypoint.sh` | writes `config.php`, creates folders, restores `public/uploads/.htaccess` that a volume hides, seeds, optional administrator, then `exec "$@"` |
| `docker/make-config.php` | `config.example.php` + `BHROMON_*` environment → `config.php` |
| `.dockerignore` | keeps `.git`, `config.php`, the SQLite file, uploads and `sitemap.xml` out of the image |
| `docs/docker.md` | how to run it, the volumes, the variables, and what was and was not checked |

Two design points worth recording, because both were wrong on the first attempt in
my head and are the kind of thing that bites on the first `up`:

1. **The database is not mounted over `database/`.** A named volume there would hide
   the committed `schema.sql` and `seed.sql`, and the first start would find an
   empty folder. Instead `BHROMON_DB=/var/lib/bhromon/bhromon.sqlite` puts the file
   on its own volume. `bhromon_absolute()` in `src/bootstrap.php` returns absolute
   paths unchanged, so nothing else had to change.
2. **The uploads volume hides `public/uploads/.htaccess`**, which is the rule that
   stops anything in that folder from being executed. The Dockerfile keeps a copy
   at `/usr/share/bhromon/uploads-default/` and the entrypoint writes both guard
   files back when they are missing.

### Commands run, and what they printed

**1. Syntax of the new files**

```
$ sh -n docker/entrypoint.sh && echo "  ok"
  ok
$ /home/user/.tools/php -l docker/make-config.php
No syntax errors detected in docker/make-config.php
$ python3 -c "import yaml;yaml.safe_load(open('docker-compose.yml'));print('  ok')"
  ok
```

The parsed compose file: services `['web', 'cli']`, volumes
`['bhromon_db', 'bhromon_uploads']`, `web` publishes `['8080:80']`, four-element
healthcheck, `cli` profiles `['tools']`.

**2. The entrypoint, executed outside Docker against a fresh `git archive`**

Docker is not installed in this sandbox (`command -v docker` → nothing), so the
image was never built. What could be run was run: a clean export of the tree, the
database pointed outside it, and `public/uploads/` emptied to imitate a volume.

```
$ APP_DIR=/tmp/dk/app PHP_BIN=/home/user/.tools/php RUN_USER=user \
  UPLOADS_DEFAULTS=/tmp/dk/updefaults BHROMON_DB=/tmp/dk/var/bhromon.sqlite \
  sh docker/entrypoint.sh echo handed-over
[bhromon] first start: writing config.php from config.example.php
wrote config.php
  BHROMON_DB → /tmp/dk/var/bhromon.sqlite
[bhromon] database file will be /tmp/dk/var/bhromon.sqlite
[bhromon] restored public/uploads/.htaccess from the image
[bhromon] restored public/uploads/.gitkeep from the image
database: /tmp/dk/var/bhromon.sqlite
  schema: 21 statements
  seed: 14 statements (SAMPLE DATA — see database/seed.sql)
  tables: bookings, contact_messages, divisions, login_attempts, tour_images, tours, users, wishlist
  tours: 11 (11 published, 3 featured) · divisions: 8 · users: 0
[bhromon] ADMIN_EMAIL/ADMIN_PASSWORD not set: no administrator, and the admin area stays closed
[bhromon] starting: echo handed-over
handed-over
```

**3. That tree served the way the image lays it out** (`php -S` on `public/`, the
database still outside the tree):

```
  /                                             200   19609 bytes
  /tours.php                                    200   18837 bytes
  /tour.php?slug=sundarbans-mangrove-cruise     200   18338 bytes
  /admin/index.php                              302       0 bytes
  /robots.txt                                   200     490 bytes
  /api/search.php?q=                            {"ok":true,"html":"<p class=\"text-secondary …
```

No warning, notice or fatal in the server log.

**4. The suites, in that layout**

```
$ /home/user/.tools/php tests/run.php
30 groups · 415 assertions · 415 passed · 0 failed
$ PHP_BIN=/home/user/.tools/php PORT=8096 bash tests/smoke.sh
== 159 passed, 0 failed ==
  cleaned up: 2 account(s), 2 booking row(s), 1 smoke tour(s), 2 image file(s)
```

**5. A second start, and the administrator step**

```
database: /tmp/dk/var/bhromon.sqlite
  schema: 21 statements
  seed skipped: this database already has data. Use --fresh to rebuild it from scratch.
  tours: 11 (11 published, 3 featured) · divisions: 8 · users: 0
[bhromon] creating administrator admin@example.com
Created administrator Docker Admin <admin@example.com> (id 1).
```

…and a third start with the same variables:

```
Promoted admin@example.com (id 1) to administrator. A new password was set.
```

So a restart does not duplicate the account and does not re-seed the database.

**6. The phase gate, at the commit**

```
$ php -l → 69 files, 0 errors
$ node --check public/assets/js/app.js → ok
30 groups · 415 assertions · 415 passed · 0 failed
== 159 passed, 0 failed ==
  cleaned up: 2 account(s), 2 booking row(s), 1 smoke tour(s), 2 image file(s)
```

69 rather than 68 because `docker/make-config.php` is new.

### What is still not true

* `docker build` and `docker compose up` were **never run**. There is no Docker
  here. The image is written, reviewed and syntax-checked, not built.
* Apache was never started, so `AllowOverride All`, the `/tour/<slug>` rewrite and
  the header rules were never seen working — only read.
* Under `php -S`, `public/uploads/.htaccess` is served as text (200). Under Apache
  the default configuration refuses `.ht*` files, so it is not reachable there; this
  was reasoned from the Apache default, not observed.
* Nothing about appearance. Still no browser.

---

## Phase 8 — values pass: provenance, no placeholders, MySQL written down  ✅ (this commit)

Asked for, as a list of house rules:

1. no placeholders;
2. `Author: see GitHub profile` in the README;
3. the line *"Capstone rebuilt from my notes of the Digital Bangladesh Web Design
   Course (2020)."*;
4. never claim clients, customers, certificates, employers, traffic, ratings or real
   bookings;
5. a `docs/mysql-migration.md` that says how `schema.sql` runs on MySQL, keeping the
   code PDO-only;
6. login rate limiting in a `login_attempts` **table**, not in the session.

### 1. Provenance lines

Added to this README under `## Provenance`, exactly as given:

```
Author: see GitHub profile

Capstone rebuilt from my notes of the Digital Bangladesh Web Design Course (2020).
```

The same two lines are in the sibling course repository's `README.md` and in the
archive's top-level `README.md`, so the provenance travels with the code either way
it is read.

### 2. The claims rule

Nothing in this phase adds a claim. The rule was already the standing one and is
restated in §4 below with the grep that backs it: no clients, no customers, no
certificates, no employers, no traffic, no ratings, no real bookings — and the tour
data still carries `is_sample = 1`.

### 3. Placeholder audit

```
$ git ls-files '*.md' | xargs grep -nE "<[a-zA-Z][a-zA-Z0-9 _-]*(user|repo|account|url|src|domain|out|your|name)>"
bhromon-bd-capstone/PROGRESS.md:833:git remote add origin git@github.com:<your-account>/bhromon-bd-capstone.git
bhromon-bd-capstone/docs/security.md:30:* … so an `<img src>` cannot sign …
bhromon-bd-capstone/DATABASE.md:220:ORDER BY <one of five fixed orderings>
```

Changed:

| Where | Was | Now |
| --- | --- | --- |
| `README.md`, `docs/installation.md` | `git clone <this-repository> bhromon-bd-capstone` | "clone this repository, or download the zip and unpack it, then: `cd bhromon-bd-capstone`" |
| `PROGRESS.md` (phase 6 push block) | `git@github.com:<your-account>/…` | `git remote add origin "$REPO_URL"` with a comment saying where the URL comes from |
| `DATABASE.md` | `ORDER BY <one of five fixed orderings>` | `ORDER BY ...` with a trailing comment |
| course `README.md` | `make-pot.py <src> <domain> <out>` | `make-pot.py SRC DOMAIN OUT` |
| course `docs/how-to-run.md` | `--owner <your-github-user> --repo <repo>`, `?blueprint-url=<raw url>` | a concrete example, and the URL described in words |

Left alone, on purpose, and the reason:

* `<slug>`, `<hash>` and `<ref>` describe **shapes of URLs** (`/tour/<slug>`), not
  fields a reader must fill in. Rewriting them would make the docs say less.
* `<img src>` in `docs/security.md` is HTML, not a placeholder.
* `01XXXXXXXXX`, `hello@example.com` and the demo admin password in the **sample
  data** are labelled placeholders *in the interface itself* — the contact page has a
  block headed "Placeholders you must replace", the footer is headed "Placeholders",
  and the README's first paragraph says every value is invented. Replacing them with
  a plausible-looking phone number would be worse: it would read as a real one. The
  standing rule is that invented data stays flagged, not that it disappears.

Final state of the audit: no instruction-shaped placeholders left. `git clone` no
longer appears anywhere in the tracked markdown.

```
$ grep -rn "git clone" <every tracked .md>
(no output)
```

### 4. Rate limiting is in a table — checked by running it

`src/UserRepository.php` has written to `login_attempts` since phase 3, and
`src/Auth.php` asks it before it checks any password. That the state is in the
database and not in the session is not something to assert from reading the code, so
it was measured: five wrong passwords, **split across two separate `php -S`
processes**, then the *correct* password.

```
=== server process A: wrong password ×3 ===
  attempt 1: HTTP 302
  attempt 2: HTTP 302
  attempt 3: HTTP 302
=== new process B: wrong password ×2, then the correct one ===
  attempt 4: HTTP 302
  attempt 5: HTTP 302
  attempt 6 (CORRECT password): HTTP 302
  attempt 7 (CORRECT password): HTTP 302
=== rows in the table: sessions were two separate server processes ===
  probe@test.example: 5 row(s)
```

Following the redirect on attempt 6 shows what the visitor sees:

```
Too many failed attempts. Try again in 15 minutes.
```

```
=== am I signed in? (/account.php) ===
  /account.php → 302 http://127.0.0.1:8091/login.php
=== now clear the failures the way a passing login would, and try again ===
  deleted:  row(s)
  correct password after clearing → 200
  /account.php → 200
  greeting on the page: Rate Probe
```

The rows were written by process A, read by process B, and the sixth attempt was
refused **without** adding a sixth row — the count sat at 5 both times. A session
counter would have reset with each new process and each new cookie jar; this did not.
Nothing about attempts is stored in `$_SESSION`: the only keys `src/Auth.php` writes
are `user` and `intended`.

### 5. `docs/mysql-migration.md`

New page, 300-odd lines: the eight tables translated to InnoDB/utf8mb4 DDL with the
column lengths the validators already enforce, `AUTOINCREMENT` → `AUTO_INCREMENT`,
`TEXT` + unique index → `VARCHAR(190)`, `is_*` → `TINYINT(1)`, JSON-in-`TEXT` kept as
`TEXT` (and why), `CHECK` constraints named and kept (8.0.16+ enforces them), dates
`DATE`, timestamps `DATETIME`.

The honest part is §3: the code is PDO-only, but it is not driver-free. Five strings
in three files know about SQLite, and the page names each one —

* `src/Database.php`: the DSN, and the two `PRAGMA` calls that throw on MySQL;
* `src/Database.php`: `sqlite_master` in `tableExists()` and `tables()` →
  `information_schema`;
* `src/WishlistRepository.php`: `INSERT OR IGNORE` → `ON DUPLICATE KEY UPDATE`
  (not `INSERT IGNORE`, which would also swallow a foreign-key error);
* `bin/init-db.php`: `--fresh` is a file delete;
* `tests/run.php`: the suite runs on `sqlite::memory:`, which MySQL does not have.

It also records the one behaviour difference that is not a type rename — `LIKE` is
accent-insensitive under `utf8mb4_unicode_ci` — and states plainly that **no MySQL
server has ever run any of it**, because there is none in this environment.

### 6. Gate at this commit

```
php -l: 69 files, 0 errors
app.js parses
30 groups · 415 assertions · 415 passed · 0 failed
== 159 passed, 0 failed ==
  cleaned up: 2 account(s), 2 booking row(s), 1 smoke tour(s), 2 image file(s)
  links checked: 22, missing: 0        (every relative link in the tracked markdown)
```

### What this phase did not do

* No claim about clients, customers, employers, traffic, ratings, certificates or real
  bookings was added anywhere — and none existed to remove.
* No MySQL was installed, run or measured. The migration page is a written plan with
  its own "not executed" table at the bottom.
* Nothing visual. Still no browser.

---

## Phase checklist

- [x] Phase 0 — environment checks, probe, plan
- [x] Phase 1 — scaffolding, schema/seed, vendor libs, partials, helpers, test harness (232 assertions)
- [x] Phase 2 — public pages, AJAX search/filter, tour detail, live quote (253 assertions + 35 smoke checks)
- [x] Phase 3 — auth, CSRF, wishlist, bookings, my bookings (316 assertions + 82 smoke checks)
- [x] Phase 4 — admin panel, image upload, `bin/create-admin.php` (380 assertions + 130 smoke checks)
- [x] Phase 5 — headers/CSP, a11y checker, robots+sitemap, security re-read (415 assertions + 159 smoke checks)
- [x] Phase 6 — README, docs/*, DATABASE.md, CI, tag v1.0.0, clean zip, push instructions
- [x] Phase 7 — Dockerfile, docker-compose.yml, entrypoint, docs/docker.md (written, image not built)
- [x] Phase 8 — provenance lines, placeholder audit, docs/mysql-migration.md, rate limiting proven to be table-backed

## Standing rules for every phase

* After each phase: `php -l` on every PHP file, `php tests/run.php`, fix what
  fails, record the exact commands and their output here, commit locally.
* Never write "tested", "verified", "works", or any score, unless the command
  that proves it is in this file.
* Never push. Never invent a commit date. Never claim a client, a customer, a
  booking, a review or a certificate.
* If a phase's context runs out, this file is the resume point.
