# Testing

Three suites, and one thing none of them can do. Every number below is a real
output of the commands shown, run in this repository.

```bash
php tests/run.php                                # 30 groups · 415 assertions
PHP_BIN=$(command -v php) bash tests/smoke.sh    # 159 checks over real HTTP
php tests/a11y-check.php page.html …             # structural checks per page
```

---

## 1. `tests/run.php` — behaviour, no web server

```
$ php tests/run.php
database: in-memory SQLite 3.45.2
schema + seed: 8 tables
escaping ··························
helpers ···························
…
==============================================================
30 groups · 415 assertions · 415 passed · 0 failed
==============================================================

All good.
```

It boots `src/bootstrap.php` with `BHROMON_TESTING` defined, which switches the
database to `sqlite::memory:` — so it runs on a fresh clone with no `config.php`, no
database file and no setup, and it cannot damage anything.

**What the 30 groups cover**

| Area | Examples of what is asserted |
| --- | --- |
| `escaping`, `helpers` | `e()` escapes quotes and angle brackets; `url()`/`asset()`/`image_url()`; `flush`/`take` of flash messages; `money()` and `nice_date()` formatting |
| `pricing` | price × guests, the 1–12 bounds, the five sorts, `parseGuests()` refusing `"3x"`, `-1` and `999` |
| `validator` | presence, length, email, phone, date rules, `gte`/`lte`, `in`, `slug`, `password`, `no_html`, and that every error is collected rather than the first one |
| `csrf` | a token is 64 hex characters, a second token in the same session is stable, `rotate()` changes it, a missing token fails the check |
| `sql splitter`, `schema`, `seed data` | `schema.sql` produces 8 tables and 12 indexes; the seed produces 11 published tours, 8 divisions, 22 gallery rows, 0 users, 0 bookings; every price is inside the range |
| `tour search` | each filter alone and together, the five sorts, pagination bounds, that a draft never appears |
| `tour lookup`, `request filters` | unknown slug → `null`; `filters_from_request()` drops an invented division and an invented sort |
| `users and rate limiting`, `auth flow`, `rate limiting` | register, wrong password, 5 failures → lock-out message, correct password afterwards, role is always `user` |
| `bookings`, `booking flow` | **a posted price is ignored** (`unit_price=1, total_price=2` still stores the real total), guests 13 refused, a past date refused, today refused, draft tour refused, stash → resume creates exactly one booking |
| `bookings — who may cancel what` | a stranger cannot cancel; the owner can; a second cancel returns `false`; a cancelled row cannot be confirmed; a confirmed row cannot be cancelled by its owner |
| `wishlist repository` | toggle on, count, ids, toggle off, per-user isolation |
| `account — profile and password` | the hash verifies, a new phone is stored, the new password verifies and the old one does not |
| `image upload` | real PNG/JPEG accepted with the right extension; PHP code named `.png` refused with `text/x-php`; a text file refused; an empty file refused; over the size limit refused with the limit named; `remove()` refuses paths outside `uploads/` |
| `admin — creating, editing and deleting a tour` | unique slugs get `-2`; duplicate slug refused by the repository; publish/unpublish; an invented status refused; a tour with bookings cannot be deleted; deleting twice returns `false` |
| `admin — highlights and itinerary` | both text formats round-trip; `Day 1 \| Title \| Body` and `1 \| …` both parse; blank lines dropped |
| `security headers` | every header present; `script-src` has a nonce and **no** `'unsafe-inline'`; HSTS absent over plain HTTP; the nonce is stable within a request |
| `robots.txt and the sitemap` | the file and `Seo::robots()` are the same text; the sitemap parses as XML, has 4 + published tours, excludes drafts and the admin panel, escapes `&`; `uploads/.htaccess` denies execution |

## 2. `tests/smoke.sh` — real HTTP, real files

```
$ PHP_BIN=$(command -v php) bash tests/smoke.sh
  PASS  the home page is 200 (200)
  …
server log (errors only)
  no fatals, no uncaught exceptions, no deprecations, no warnings

== 159 passed, 0 failed ==
  cleaned up: 2 account(s), 2 booking row(s), 1 smoke tour(s), 2 image file(s)
  users now: 0 · tours now: 11 · bookings now: 0
```

It starts `php -S` on port 8137 (override with `PORT=`), waits for it, drives curl
against it, then stops the server and deletes exactly what it created. It covers
four journeys:

1. **Public pages** — status codes, the 404 page with a real 404, the AJAX search
   contract, filters, pagination, the quote endpoint including its 419/422/404
   errors, 405 on a GET to a POST endpoint, and the contact form.
2. **A signed-in journey** — register → account page → save a tour by AJAX → see it
   on the wishlist page with the nav badge → book → see the reference, the total and
   a Pending badge → cancel → see Cancelled → cancel again (no-op) → wrong password
   → five failures → lock-out → sign out → every private page closed again.
3. **An admin journey** — sign in as an administrator made by
   `bin/create-admin.php`; create a tour with a real PNG through the multipart
   form; check the file is served as `image/png` under a random name; add a gallery
   image; unpublish and republish; a second customer books it; confirm the request
   from the admin list and see the badge on both sides; cancel it; try to cancel
   again; try to delete a tour that has requests and read the refusal; send a
   contact message and mark it read; get 403 on every admin screen as a plain user.
4. **Headers and markup** — the security headers and the CSP nonce matching the
   inline script; `robots.txt`; building and fetching the sitemap (including that a
   draft tour is not in it); the favicon; then **17 rendered pages are fetched and
   linted by `tests/a11y-check.php`**.

The script is bash + curl only, so it runs anywhere the two exist. It refuses to
pass as long as the server log contains a fatal, an uncaught exception or a
deprecation, which has caught real mistakes.

## 3. `tests/a11y-check.php` — the markup, not the look

```
$ php tests/a11y-check.php /tmp/pages/*.html
== 187 passed, 0 failed ==
```

For every file it checks: `html[lang]`, exactly one `h1`, a `<main id="main">`, a
skip link to it, an `alt` attribute on every image, a label (or `aria-label`, or a
wrapping `<label>`) on every visible control, a name on every link that is not
`aria-hidden`, a `type` on every `<button>`, no duplicate `id`, no inline event
handler, and a caption on every table.

## What none of this proves

Said plainly, because a testing document that only lists successes is not useful:

* **Nothing here looks at a page.** No browser exists in the environment this was
  built in. Layout, spacing, colour contrast, focus rings, the dark theme, hover
  states and responsive behaviour at any width are **unverified**. The HTML and CSS
  are parse- and structure-checked; that is all.
* **No Lighthouse, no Core Web Vitals, no performance numbers.** None were measured.
* **No screen reader was used.** The structural checks are a proxy, not an audit.
* **No real email, no payment provider, no PDF, no export** — the features do not
  exist, so there is nothing to test (`docs/features.md` lists them as deliberately
  absent).
* **The Apache rules are not exercised.** `.htaccess` files are ignored by `php -S`,
  so the rewrite and header rules in them are untested here; `docs/installation.md`
  explains what they do.
* **Cross-browser behaviour is unknown.** The JavaScript uses jQuery and standard
  APIs, checked for syntax only.
