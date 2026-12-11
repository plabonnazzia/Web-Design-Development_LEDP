# DOCKER.md — everything in this archive in containers

Both projects run with Docker. There are three compose files, and you only need
one of them:

| File | Brings up |
| --- | --- |
| `docker-compose.yml` (this folder) | both projects at once: Bhromon on **8080**, WordPress on **8081** |
| `bhromon-bd-capstone/docker-compose.yml` | the booking site alone on **8080** |
| `wordpress-web-design-50-days/docker-compose.yml` | WordPress + MySQL for the course on **8080** |

```bash
docker compose up -d --build            # from this folder

open http://localhost:8080              # Bhromon BD
open http://localhost:8081              # WordPress (run the setup step below first)
```

---

## Read this first

**There is no Docker in the environment where this archive was built.** Every file
here was written, reviewed and syntax-checked; the image was **not** built and the
containers were **not** started. The first `docker compose up` is genuinely
untested.

What *was* run is the part that could be run without a daemon: the Bhromon
entrypoint was executed against a fresh export of the tree with its database
pointed outside the tree and its uploads folder emptied (imitating a volume), and
the site was then served and tested in that layout — `415/415` assertions and
`159/159` smoke checks passed. Those exact outputs are in
`bhromon-bd-capstone/PROGRESS.md`, phase 7.

The first real build is the `Docker image` job in
`bhromon-bd-capstone/.github/workflows/ci.yml`: it builds the image, starts it,
fetches the home page and runs both suites inside it. That job is written, not run.

---

## 1. Both projects

```bash
docker compose up -d --build
docker compose ps
docker compose logs -f bhromon
```

| Service | What | Port | Volume |
| --- | --- | --- | --- |
| `bhromon` | PHP 8.3 + Apache, document root `public/` | 8080 → 80 | `bhromon_db`, `bhromon_uploads` |
| `db` | MySQL 8.0 | not published | `db_data` |
| `wordpress` | WordPress 6.7 on PHP 8.3 | 8081 → 80 | `wp_data` |
| `bhromon-cli` | the Bhromon image without Apache | – | same as `bhromon` |
| `wp-cli` | WordPress CLI, runs `scripts/docker-entrypoint.sh` | – | same as `wordpress` |

MySQL is not published because nothing outside the stack needs it. WordPress is on
8081 rather than its usual 8080 so the two can run together; `WP_HOME` and
`WP_SITEURL` are set to match.

### Finish the WordPress side (once)

```bash
docker compose --profile tools run --rm wp-cli setup
```

That installs WordPress at `http://localhost:8081` with **admin / demo1234**, then
symlinks the seven themes and seven plugins from the course folder into
`wp-content`. Then, to activate one project:

```bash
docker compose --profile tools run --rm wp-cli seed 07
```

Everything here is demo data for learning. Do not reuse those credentials anywhere
real.

## 2. Bhromon alone

```bash
cd bhromon-bd-capstone
docker compose up -d --build
open http://localhost:8080
```

First start writes `config.php`, creates the schema, loads the 11 sample tours, and
leaves the admin area closed unless you set `ADMIN_EMAIL` and `ADMIN_PASSWORD`.

```bash
# tests, inside the same image
docker compose --profile tools run --rm cli php tests/run.php
docker compose --profile tools run --rm cli bash tests/smoke.sh

# an administrator, without a password in any file
docker compose --profile tools run --rm cli php bin/create-admin.php
```

Details, the environment variables and the two volume gotchas (the database is kept
outside the checkout; the uploads `.htaccess` is restored at boot) are in
`bhromon-bd-capstone/docs/docker.md`.

## 3. The course alone

```bash
cd wordpress-web-design-50-days
docker compose up -d --build
docker compose run --rm cli setup
open http://localhost:8080/wp-admin     # admin / demo1234
```

Its own `docs/how-to-run.md` covers the manual route on a WordPress you already
have, which is the route that has actually been used.

## 4. Everyday commands

```bash
docker compose ps                       # what is running
docker compose logs -f wordpress        # follow the log of one service
docker compose restart bhromon          # restart; the entrypoint is idempotent
docker compose down                     # stop, keep all data
docker compose down -v                  # stop and delete both databases and the uploads
```

Rebuild Bhromon after a code change (the code is copied into the image, so a
restart alone will not pick it up):

```bash
docker compose up -d --build bhromon
```

## 5. Machine requirements

* Docker Engine 24 or newer with Compose v2 (`docker compose`, not `docker-compose`)
* About 2 GB of images: `php:8.3-apache`, `wordpress:6.7-php8.3-apache`,
  `wordpress:cli-php8.3`, `mysql:8.0`
* Ports 8080 and 8081 free. Change the left-hand side of `ports:` if they are not.

## 6. What is still missing

Both projects are demos: no payment, no email, no live URL, no screenshots. In the
containers specifically:

* the images have never been built here, so a first-build problem is possible;
* Apache is only used inside the Bhromon image — its `.htaccess` rules
  (`/tour/<slug>` rewrite, security headers, the "no PHP in uploads" rule) were
  never seen working under Apache;
* nothing here was checked in a browser. No claim is made about layout, contrast or
  responsiveness.
