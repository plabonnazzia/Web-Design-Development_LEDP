# Day 38 — Installing WordPress: Docker, dashboard tour, file &amp; database structure

**Topic:** Standing up a real WordPress install and learning what is on disk and in the database before touching a single line of theme code.
**Course unit:** WordPress module (course outline days 38–50) · day 1 of 13.

> **Honest testing note:** this sandbox has no Docker and no MySQL server
> (`which docker mysqld mariadbd` → empty), so the Docker/XAMPP install below is
> **documented, not performed here**. What I *did* run is described in
> `setup-log.md`: a throwaway WordPress install using PHP's built-in server plus
> the SQLite drop-in, which is how I runtime-tested the theme in
> `projects/01-coaching-center` later in this phase.

---

## What I built

| File | Purpose |
| --- | --- |
| `compose.snippet.yml` | A day-local Docker Compose file: WordPress + MySQL 8, with a named volume and a bind mount for this repo's projects |
| `wp-filesystem.md` | Annotated tree of an install — what you may edit and what you must never edit |
| `wp-database.md` | The 12 default tables, the rows that matter, and why `wp_options` is the hinge |
| `setup-log.md` | Exactly the install steps, in order, including what I could not run |
| `README.md` | These notes |

## Key concepts

- **WordPress is just PHP + a MySQL database.** Every page request boots `wp-load.php`, connects to the DB, and runs a query loop through the template hierarchy. No build step is required to run it.
- **Three zones, three rules:** `wp-admin/` + `wp-includes/` = **core** (never edit, update freely); `wp-content/themes/` + `wp-content/plugins/` = **yours** (where this course lives); `wp-config.php` = **configuration** (git-ignored in real projects, secrets inside).
- **`wp-config.php` essentials:** `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_HOST`, `$table_prefix`, and the eight `AUTH_KEY`/`SALT` values (generate fresh, never reuse another site's).
- **The table prefix is not cosmetic:** `wp_` is the default and the most-attacked; a custom prefix (`wdc_`) makes mass SQL-injection tooling miss. It also lets several sites share one database.
- **`wp_options` runs the site** — `siteurl`, `home`, `template`/`stylesheet` (active theme), `active_plugins`, `permalink_structure`, `blogname`. Corrupt it and a site "disappears" while the files are fine.
- **Docker keeps the demo reproducible:** `WP_PORT` + `DB_PORT` bound on the host, MySQL data in a named volume (so `down` doesn't destroy it), and this repo mounted at `wp-content/plugins/web-design-course` for live PHP files.
- **`WP_DEBUG` is a development-only switch** — it belongs in `wp-config.php` on your machine, never on a live site (it prints paths and warnings to visitors).
- **Install order that avoids 90% of beginner pain:** database → `wp-config.php` → run installer → log in → set permalinks → *then* start coding.
- **`wp-content/uploads` is data, not code:** never in git, never "cleaned", backed up with the database.

## Files

`compose.snippet.yml`, `wp-filesystem.md`, `wp-database.md`, `setup-log.md`, `README.md`.

## How to run

```bash
# from this folder (or paste into the repo-root docker-compose.yml in phase 8)
docker compose -f compose.snippet.yml up -d
# WordPress: http://localhost:8080   phpMyAdmin-ish alternative: use the mysql CLI below
docker compose -f compose.snippet.yml exec db mysql -udemo -pdemo -e "SHOW TABLES;" wordpress
```

**XAMPP alternative:** install XAMPP → start Apache + MySQL → download
`wordpress.zip` → unzip into `htdocs/` → create a database `wordpress` in
phpMyAdmin → open `http://localhost/wordpress/` and follow the installer.

## Practice ideas

1. Install twice — once with Docker, once with XAMPP — and list three differences you noticed.
2. Change `$table_prefix` in a fresh install and rename the tables to match; confirm the site still loads.
3. Open `wp-config.php`, set `WP_DEBUG` to `true`, then deliberately call an undefined function from a plugin and read the error.
4. Break `siteurl` in `wp_options` and fix it from the database — the classic "white screen after moving a site".
