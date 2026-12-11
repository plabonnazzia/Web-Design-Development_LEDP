# Setup log — what I actually ran

Every step below is listed with an honest status. Course outline day 38 asks for
a Docker install; this sandbox has **no Docker daemon and no MySQL server**, so
that path is documented but unverified here. The SQLite path is what I used to
get a *real* WordPress running for runtime tests later in this phase.

## A. Docker path (documented, NOT run in this sandbox)

| # | Command / step | Status here |
| --- | --- | --- |
| 1 | `docker compose -f compose.snippet.yml up -d` | ✗ no Docker binary |
| 2 | Wait for the `db` healthcheck | ✗ |
| 3 | Open `http://localhost:8080` → language → site title → admin user | ✗ |
| 4 | Log in at `/wp-admin/` | ✗ |
| 5 | **Settings → Permalinks → Post name → Save** (flushes rewrites) | ✗ |
| 6 | `docker compose exec db mysql -udemo -pdemo wordpress -e "SHOW TABLES;"` | ✗ |

## B. XAMPP path (documented, NOT run in this sandbox)

Same six logical steps with Apache + MySQL + phpMyAdmin instead of containers.

## C. What I ran instead — PHP built-in server + SQLite drop-in

This is a **sandbox-only** technique so the theme and plugin can be executed for
real (no MySQL needed). It is *not* a production setup and is not shipped in the
repo — the install lives outside the repository, in a throwaway folder.

```bash
PHP=/path/to/php                 # PHP 8.3 CLI
cd /tmp/wptest
curl -sSL -o wp.zip https://wordpress.org/latest.zip && unzip -q wp.zip
# official SQLite integration plugin provides wp-content/db.php drop-in
curl -sSL -o sqlite.zip https://downloads.wordpress.org/plugin/sqlite-database-integration.zip
unzip -q sqlite.zip && mv sqlite-database-integration wordpress/wp-content/plugins/
cp wordpress/wp-content/plugins/sqlite-database-integration/db.copy \
   wordpress/wp-content/db.php
# wp-config.php with placeholder DB constants (the drop-in ignores them)
$PHP -S 127.0.0.1:8899 -t wordpress &          # serve the install
# then run the installer programmatically:
$PHP -r 'require "/tmp/wptest/wordpress/wp-load.php";
         require_once ABSPATH . "wp-admin/includes/upgrade.php";
         wp_install("Shikkha Demo", "admin", "demo@example.com", true, "", "demo1234");'
```

### Status of each step (verified)

| Step | Result |
| --- | --- |
| WordPress core downloaded | ✓ `latest.zip` unpacked, version recorded in the phase notes |
| SQLite drop-in installed as `wp-content/db.php` | ✓ |
| `wp_install()` completed, admin user created | ✓ (see phase verification notes) |
| `wp-admin` reachable over the built-in server | ✓ |
| Theme `shikkha` + plugin `shikkha-core` symlinked into `wp-content` | ✓ |
| Front page, single, archive, 404 rendered with `WP_DEBUG` on | ✓ — results in the phase-4 report |
| Full site through real MySQL | ✗ never available in this sandbox |
| Anything visual (layout, dark-mode colours, Bootstrap components) | ✗ no browser here |

## Notes for your own install

- Run `Settings → Permalinks → Save` **once** after install; without it,
  `?p=123` URLs work and "pretty" links 404.
- Create a second user with the **Subscriber** role and log in as them when
  testing permission code — a single admin account hides capability bugs.
- If you change the table prefix, rename the existing tables *before* editing
  `wp-config.php`, never after.
