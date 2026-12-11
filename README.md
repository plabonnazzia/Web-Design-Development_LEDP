# Two capstone projects

One repository, two self-contained projects. They share nothing: different stacks,
different folders, each with its own README, licence, tests and setup steps. Both
run with Docker if you would rather not install anything, and both run without it.

| Folder | What it is | Stack |
| --- | --- | --- |
| [`bhromon-bd-capstone/`](bhromon-bd-capstone/README.md) | A tour-booking site for the eight divisions of Bangladesh: public pages with AJAX search and a live price quote, accounts with bookings and a wishlist, and an admin panel with validated image upload | PHP 8.2+, SQLite, Bootstrap 5.3.3 + jQuery 3.7.1 (vendored), no framework, no build step |
| [`wordpress-web-design-50-days/`](wordpress-web-design-50-days/README.md) | A 50-day web-design course built day by day: HTML, CSS, Bootstrap, JavaScript, jQuery, PHP, MySQL, then a WordPress theme and plugin | HTML/CSS/JS/PHP, Bootstrap, WordPress, MySQL; composer and npm only for its own tooling |

Both were written as learning projects. **All data in both is sample data:** the
tours, prices, customers and bookings in the first are invented, and the second is a
course rather than a site for a client. No payment is taken anywhere, no email is
sent anywhere, and neither project claims a customer, a review or a certificate.

## Provenance

Author: see GitHub profile

Capstone rebuilt from my notes of the Digital Bangladesh Web Design Course (2020).

---

## Docker — both projects, one command

```bash
docker compose up -d --build
open http://localhost:8080          # Bhromon BD
open http://localhost:8081          # WordPress for the course

docker compose --profile tools run --rm wp-cli setup   # once, to install WordPress
```

Each project also has its own compose file and runs on its own. Ports, volumes,
commands and the honest status of every Docker file are in
[`DOCKER.md`](DOCKER.md).

**The images have never been built here** — there is no Docker in the environment
where this archive was written. The compose files and the entrypoint were written,
reviewed and syntax-checked, and the Bhromon first-start bootstrap was executed and
tested outside Docker; the build itself is untested until you run it.

---

## Quick start — project 1 (Bhromon BD), no Docker

```bash
cd bhromon-bd-capstone
cp config.example.php config.php
php bin/init-db.php                # schema + 11 sample tours
php bin/create-admin.php           # the first administrator (CLI only)
php -S localhost:8000 -t public
```

Full instructions, including Apache and Nginx: `bhromon-bd-capstone/docs/installation.md`.

## Quick start — project 2 (50 days), no Docker

```bash
cd wordpress-web-design-50-days
cat README.md                      # the day-by-day index and how each day runs
```

Its own README explains the folder layout, the WordPress theme/plugin zips in
`dist/` (not committed, built with `tools/`) and the scripts.

---

## What is in this repository, and what is not

Committed: source, documentation, tests, sample data, vendored browser libraries,
and the Docker files.

Not committed, on purpose — every one of these is generated or machine-specific:

* `config.php` (Bhromon's local configuration) and `database/*.sqlite` (its database)
* `public/uploads/*` (images uploaded through the admin panel)
* `node_modules/`, `vendor/`, `dist/` (the 50-day project's dependencies and builds)
* any `.env` file, log, cache or editor folder

The top-level `.gitignore` covers both projects' shared junk; each folder keeps its
own `.gitignore` for anything specific to it. Inside the containers the database and
the uploads live in named volumes, which are not files in this repository either.

## Tests

Only the first project ships tests, and they run with no setup:

```bash
cd bhromon-bd-capstone
php tests/run.php                              # 30 groups, 415 assertions
PHP_BIN=$(command -v php) bash tests/smoke.sh  # 159 checks over real HTTP
```

## Licence

MIT for both projects — see each folder's `LICENSE`.
