# Bhromon BD — a tour booking capstone in plain PHP

A small, complete tour-booking site for the eight divisions of Bangladesh, written
as a capstone project: PHP 8 on the server, SQLite for data, Bootstrap and jQuery
in the browser, no framework, no build step, no Composer, no CDN.

**Every tour, price, image and story in this project is sample data invented for
the exercise.** There is no real operator behind it, no customer, no review and no
payment. The interface says so on every card and every detail page, and the seed
data carries an `is_sample` flag that the admin panel refuses to hide by default.

## Provenance

Author: see GitHub profile

Capstone rebuilt from my notes of the Digital Bangladesh Web Design Course (2020).

---

## What it does

**Visitors**

| Page | What it does |
| --- | --- |
| `/` | Home page: featured tours, the eight divisions, how it works |
| `/tours.php` | Tour list with keyword search, division, price and duration filters, five sorts, pagination — all of it also over AJAX |
| `/tour.php?slug=…` | Gallery, itinerary accordion, highlights, a live price quote, and a booking form that is validated on the server |
| `/about.php`, `/contact.php` | What the project is; a contact form that stores a message |
| `/register.php`, `/login.php`, `/logout.php` | Accounts, with rate limiting and CSRF protection |
| `/account.php` | Profile and password |
| `/my-bookings.php` | Your requests, their status, and cancelling a pending one |
| `/wishlist.php` | Tours you saved with the heart button (AJAX, no reload) |

**Administrators** (`/admin/`, role-gated on every route)

Dashboard counts · tours list with publish/unpublish/delete · a tour editor with
validated image upload and a gallery · booking requests with confirm/cancel ·
contact messages with read/unread/archive.

A booking is created as `pending` and nothing else can be reached from the public
site: this project takes no payment, so there is no `paid` state to reach.

---

## What it is not

This is the honest part of the README, and it is here on purpose.

* **Not a product.** No real tours, no real prices, no real bookings, no payment
  provider, no email delivery. Nothing is sent anywhere: the contact form and the
  booking form write to the database, and that is the end of it.
* **Not visually verified.** The project was written in an environment with no
  browser. The CSS and JavaScript are lint-checked and exercised over HTTP, and
  the markup has a structural accessibility checker, but nobody has looked at the
  pages. There are no screenshots, no Lighthouse scores and no Core Web Vitals
  numbers in this repository, because inventing them would be a lie. See
  [`screenshots/README.md`](screenshots/README.md).
* **Not production-hardened.** It is a teaching project: SQLite rather than
  MySQL/PostgreSQL, `php -S` in development, no queue, no mailer, no backups, no
  deployment automation. `docs/security.md` lists what *is* covered and what a real
  deployment would still need.
* **Not deployed.** There is no live URL. `docs/installation.md` explains how to
  run it locally, and the repository ships a CI workflow that runs the same checks
  the author runs.

---

## Requirements

* **PHP 8.2 or newer** with `pdo_sqlite`, `fileinfo`, `mbstring` and `json`
  (developed and tested on PHP 8.3.27)
* A web server that can run PHP — Apache with `mod_rewrite` (an `.htaccess` is
  included) or Nginx, or PHP's built-in server for local work
* SQLite 3 (bundled with PHP's `pdo_sqlite`)
* Nothing else: Bootstrap, Bootstrap Icons and jQuery are vendored in
  `public/assets/vendor/` with their licences, and there is no package manager step
* Optional: **Docker** (with Compose v2) if you would rather not install PHP at
  all — see [`docs/docker.md`](docs/docker.md)

## Quick start

```bash
# clone this repository, or download the zip and unpack it, then:
cd bhromon-bd-capstone

cp config.example.php config.php     # edit paths if you need to
php bin/init-db.php                  # creates database/bhromon.sqlite and seeds it
php bin/create-admin.php             # creates the first administrator (CLI only)
php -S localhost:8000 -t public      # or point Apache/Nginx at public/
```

Then open <http://localhost:8000>. The administrator you just created signs in at
`/login.php` and finds the panel at `/admin/index.php`.

The full walk-through, including Apache and Nginx configuration, file permissions
and the things that usually go wrong, is in
[`docs/installation.md`](docs/installation.md).

### Or with Docker

Nothing to install except Docker itself:

```bash
docker compose up -d --build          # PHP 8.3 + Apache, SQLite in a volume
open http://localhost:8080
```

The database and the uploads live in named volumes, so rebuilding the image keeps
your data; `docker compose down -v` deletes both. The tests run in the same image:
`docker compose --profile tools run --rm cli php tests/run.php`.

**Written, not run.** There is no Docker in the environment where this project was
built, so the image was never built here. Every step the entrypoint performs was
executed outside Docker against a copy of the tree, and those results are recorded
in `PROGRESS.md` (phase 7); the image build itself is untested.
[`docs/docker.md`](docs/docker.md) has the details, including what was checked.

---

## How it is built

```
public/            the document root — one file per route, nothing else is web-reachable
  index.php  tours.php  tour.php  about.php  contact.php  booking.php
  login.php  register.php  logout.php  account.php  my-bookings.php  wishlist.php
  api/             JSON endpoints: search, booking-quote, wishlist
  admin/           dashboard, tours, tour-edit, bookings, messages
  assets/          css, js, images, vendored libraries
src/               the application: classes, helpers, partials (never web-reachable)
  Database  Validator  Csrf  Auth  Security  Upload  Seo  Pricing
  TourRepository  BookingRepository  BookingFlow  WishlistRepository
  UserRepository  ContactRepository  helpers.php  bootstrap.php
  partials/        header, nav, footer, cards, and pages/* views
bin/               init-db.php  create-admin.php  build-sitemap.php
database/          schema.sql  seed.sql  (bhromon.sqlite is generated, ignored)
tests/             run.php  smoke.sh  a11y-check.php  cleanup-smoke.php  fixtures/
docs/              installation, architecture, features, file structure, testing,
                   security, decisions
```

* ~5,400 lines of PHP in `src/`, ~1,400 lines of page controllers in `public/`,
  548 lines of CSS and 518 lines of JavaScript.
* One entry point per route, and every route starts with `src/bootstrap.php`.
* Views are plain PHP partials with no template language; every value is escaped
  with `e()` on the way out.
* Data access is `PDO` with bound parameters. No ORM, no query builder, no string
  concatenation of SQL.

More detail: [`docs/architecture.md`](docs/architecture.md) and
[`docs/file-structure.md`](docs/file-structure.md).

---

## Testing

```bash
php tests/run.php                              # 30 groups, 415 assertions
PHP_BIN=$(command -v php) bash tests/smoke.sh  # 159 checks over real HTTP
php tests/a11y-check.php page.html …           # structural checks on rendered HTML
```

`run.php` works on a fresh clone with no setup: it boots the app against an
in-memory SQLite database, applies `schema.sql` and `seed.sql`, and asserts
validation, pricing, authentication, booking rules, upload rules and header policy.

`smoke.sh` starts `php -S`, drives real curl requests at it — including a full
signed-in journey and an admin journey — checks the server log for fatals and
warnings, and then deletes exactly the rows and files it created.

What each suite covers, and what none of them can cover, is in
[`docs/testing.md`](docs/testing.md).

---

## Security

CSRF tokens on every write, `password_hash`/`password_verify`, session
regeneration, login rate limiting, bound SQL parameters, escaped output, server-side
validation, validated image uploads (finfo, not the filename), and a
Content-Security-Policy with a per-request nonce and no `'unsafe-inline'` for
scripts. The full list, mapped to the code that enforces it, is in
[`docs/security.md`](docs/security.md).

## Documentation

| File | What is in it |
| --- | --- |
| [`docs/installation.md`](docs/installation.md) | Requirements, setup, Apache/Nginx, permissions, troubleshooting |
| [`docs/docker.md`](docs/docker.md) | The container: compose file, volumes, what was checked and what was not |
| [`docs/mysql-migration.md`](docs/mysql-migration.md) | Running the same schema and code on MySQL: the DDL, the five code changes, what is untested |
| [`docs/architecture.md`](docs/architecture.md) | Request lifecycle, layers, the main classes |
| [`docs/features.md`](docs/features.md) | Every feature and route, including what is deliberately absent |
| [`docs/file-structure.md`](docs/file-structure.md) | The annotated tree |
| [`docs/testing.md`](docs/testing.md) | The suites, the numbers, and the gaps |
| [`docs/security.md`](docs/security.md) | The security list, rule by rule |
| [`docs/decisions.md`](docs/decisions.md) | Why plain PHP, SQLite, JSON columns, no payment, and so on |
| [`DATABASE.md`](DATABASE.md) | The schema, table by table, plus the seed data |
| [`PROGRESS.md`](PROGRESS.md) | The build log: every phase, every command, every bug |

## Licence

MIT — see [`LICENSE`](LICENSE). The vendored libraries keep their own MIT licences
in `public/assets/vendor/*/`.
