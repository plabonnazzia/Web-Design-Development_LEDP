# Docker

Everything the site needs is in this repository, so the container is one image
and one compose file: PHP 8.3 with Apache, SQLite in a named volume, the code
copied in at build time.

There is **no Docker in the environment where this project was written**. The
compose file, the Dockerfile and the entrypoint were written and reviewed, and
every step the entrypoint performs was executed outside Docker against a copy of
the tree (the results are in `PROGRESS.md`, phase 7). The image build itself has
**not** been run. Treat the first `up` as untested ground, and read the "What was
checked, and what was not" section at the bottom before you trust it.

---

## 1. Run it

```bash
docker compose up -d --build
open http://localhost:8080          # or: curl -I http://localhost:8080/
```

First start, in order:

1. `config.php` is written from `config.example.php` plus the `BHROMON_*`
   variables in `docker-compose.yml`.
2. `database/`, `public/uploads/` and the volume folder for the SQLite file are
   created.
3. The schema is applied and the sample tours are loaded.
4. No administrator is created unless you asked for one (below).
5. Apache starts.

Logs: `docker compose logs -f web`. Stop: `docker compose down`. Stop **and delete
the database and the uploads**: `docker compose down -v`.

## 2. What is where

| Path in the container | What it is | Where it comes from |
| --- | --- | --- |
| `/var/www/html` | the whole repository | the image, built from this folder |
| `/var/www/html/public` | the document root | the image |
| `/var/www/html/config.php` | this machine's settings | generated on first start |
| `/var/lib/bhromon/bhromon.sqlite` | the database | volume `bhromon_db` |
| `/var/www/html/public/uploads` | uploaded tour images | volume `bhromon_uploads` |

The database is deliberately **outside** the checkout. A volume mounted on
`database/` would hide `schema.sql` and `seed.sql`, which are committed files, and
the first start would find an empty folder instead of a schema.

The uploads volume hides `public/uploads/.htaccess`, which stops anything in that
folder from being executed. The image keeps a pristine copy at
`/usr/share/bhromon/uploads-default/` and the entrypoint puts the file back if it
is missing, so the rule survives a volume mount.

## 3. Creating an administrator

Set both variables in `docker-compose.yml` and start the container:

```yaml
      ADMIN_NAME: Admin
      ADMIN_EMAIL: admin@example.com
      ADMIN_PASSWORD: change-me
```

It is created on the next start and **promoted** rather than duplicated on the
starts after that. Then sign in at `/login.php`. Remove `ADMIN_PASSWORD` from the
file once the account exists — nothing needs it again.

The other way, which does not put a password in a file:

```bash
docker compose --profile tools run --rm cli php bin/create-admin.php
```

## 4. Running the tests in the container

```bash
docker compose --profile tools run --rm cli php tests/run.php
docker compose --profile tools run --rm cli sh tests/smoke.sh
docker compose --profile tools run --rm cli php -m | grep -i sqlite
```

`cli` is the same image without Apache, behind the `tools` profile so that a plain
`docker compose up` does not start it. It shares both volumes, so the smoke test
sees the same database the site is using.

## 5. Settings you can change without rebuilding

The entrypoint only writes `config.php` when it is missing, so to change a setting:
edit the environment in `docker-compose.yml`, delete the file, start again.

```bash
docker compose --profile tools run --rm cli rm config.php
docker compose up -d
```

| Variable | Config key | Default in the compose file |
| --- | --- | --- |
| `BHROMON_DB` | `database` | `/var/lib/bhromon/bhromon.sqlite` |
| `BHROMON_BASE_URL` | `base_url` | `""` (served from the root) |
| `BHROMON_APP_NAME` | `app_name` | `Bhromon BD` |
| `BHROMON_DEBUG` | `debug` | `false` |
| `BHROMON_SESSION_SECURE` | `session_secure` | `false` — set to `true` behind HTTPS |

`BHROMON_DEBUG=true` prints errors to the page; it is for your own machine only.
Everything else keeps the value from `config.example.php`. Background images are
not used, so nothing here breaks the CSP.

## 6. Behind HTTPS

The image speaks plain HTTP; put your own reverse proxy in front of it and set
`BHROMON_SESSION_SECURE: "true"`, otherwise the session cookie goes out without
the `Secure` flag. Apache inside the container already sends
`nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy` and `Permissions-Policy` from
`public/.htaccess`, and PHP adds the CSP with its per-request nonce.

## 7. What was checked, and what was not

Checked, with the command recorded in `PROGRESS.md` phase 7:

* `sh -n docker/entrypoint.sh` — the script parses under `/bin/sh`.
* `php -l docker/make-config.php` — no syntax errors.
* `docker-compose.yml` parses as YAML; two services, two volumes, the healthcheck
  and the `tools` profile are where they belong.
* The entrypoint was **executed outside Docker** against a fresh `git archive` of
  the tree, with `BHROMON_DB` pointing at a folder outside the checkout and
  `public/uploads/` emptied to imitate a volume: it wrote `config.php`, recreated
  the two uploads guard files, applied 21 schema statements, loaded 14 seed
  statements, and reported `tours: 11 (11 published, 3 featured) · divisions: 8`.
* The same tree, served the way the image lays it out, answered `/` with 200 and
  19,609 bytes, `/tours.php` 200, `/tour.php?slug=…` 200, `/admin/index.php` 302,
  `/api/search.php?q=` returned `{"ok":true,…}` — and `tests/run.php` and
  `tests/smoke.sh` (`159 passed, 0 failed`) both passed with the database outside
  the tree.
* A second start in the same folder: `seed skipped: this database already has
  data`, and the administrator step reported `Promoted … A new password was set.`
  rather than creating a duplicate.

**Not checked:**

* `docker build` and `docker compose up` were never run — there is no Docker here.
  `.github/workflows/ci.yml` has a `Docker image` job that builds the image, starts
  it, curls the home page and runs both suites inside it, so the first push is what
  tests the build. That job is written, not run.
* Apache's `AllowOverride All` path — the `.htaccess` rewrite (`/tour/<slug>`) and
  the headers were never seen working under Apache, only read.
* The `uploads/.htaccess` "no PHP here" rule was not exercised. Under the built-in
  PHP server that file is served as text (status 200); under Apache the default
  configuration denies `.ht*` files outright, so it does not appear.
* Anything about how the site looks. There is no browser, and no claim is made
  here about layout, contrast or responsiveness.
