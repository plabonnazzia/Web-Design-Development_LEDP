# Installation

Everything below was run in the environment this project was written in (PHP
8.3.27, SQLite 3.45.2, Linux). Where a command's output is quoted, it is quoted
from a real run.

---

## 1. Requirements

| Requirement | Why | Check |
| --- | --- | --- |
| PHP **8.2+** | `readonly` promoted properties, `never` return type, `match`, `str_starts_with` | `php -v` |
| `pdo_sqlite` | the only database driver used | `php -m \| grep -i sqlite` |
| `fileinfo` | image uploads are typed by reading the file | `php -m \| grep -i fileinfo` |
| `mbstring` | multi-byte text length and slug handling | `php -m \| grep -i mbstring` |
| `json` | highlights, itinerary, API responses | `php -m \| grep -i json` |
| SQLite 3 | the database itself | `php -r 'echo (new PDO("sqlite::memory:"))->query("select sqlite_version()")->fetchColumn();'` |

No Composer, no npm, no build step. Bootstrap 5.3.3, Bootstrap Icons 1.11.3 and
jQuery 3.7.1 are committed under `public/assets/vendor/` with their licences.

The upload limit is `1.5 MB` by default (`max_upload` in `config.php`). If your
PHP's `upload_max_filesize` is smaller, PHP rejects the file before this project
sees it and the error message comes from PHP rather than from `Upload`.

---

## 2. Get the code

```bash
# clone this repository, or download the zip and unpack it, then:
cd bhromon-bd-capstone
```

## 3. Configuration

```bash
cp config.example.php config.php
```

`config.php` is ignored by git and must never be committed. The defaults work for
local development. The keys that matter:

| Key | Default | Notes |
| --- | --- | --- |
| `base_url` | `''` | empty means "served from the document root". Set it to `/subfolder` if the site lives in one |
| `database` | `database/bhromon.sqlite` | relative to the repository root, or an absolute path |
| `uploads_path` | `public/uploads` | where uploaded images are written |
| `uploads_url` | `uploads` | the URL that path is served from |
| `max_upload` | `1572864` | 1.5 MB, in bytes |
| `allowed_types` | jpeg, png, webp | MIME type → extension; the extension written to disk comes from here |
| `currency` | `BDT ` | printed before every amount |
| `timezone` | `Asia/Dhaka` | used for `now()` and travel dates |
| `debug` | `false` | `true` prints PHP errors to the page. **Never `true` in public** |
| `session_secure` | `false` | set to `true` behind HTTPS or the cookie is sent over plain HTTP |

## 4. Create the database

```bash
php bin/init-db.php
```

```
$ php bin/init-db.php
database: /path/to/bhromon-bd-capstone/database/bhromon.sqlite
  schema: 21 statements
  seed: 14 statements (SAMPLE DATA — see database/seed.sql)
  tables: bookings, contact_messages, divisions, login_attempts, tour_images, tours, users, wishlist
  tours: 11 (11 published, 3 featured) · divisions: 8 · users: 0

No administrator yet. Create one with:
  php bin/create-admin.php
```

Running it again is safe: the schema uses `CREATE TABLE IF NOT EXISTS` and the seed
is only loaded when the database has no divisions yet (or when `--fresh` is given).

`php bin/init-db.php --fresh` deletes the existing file first and rebuilds it.
That is the only command in the project that destroys data, and it only ever
touches the SQLite file named in `config.php`.

The seed data is sample data. Every seeded tour has `is_sample = 1`, which is what
draws the "Sample data" badge on the cards and the "Sample data · invented tour"
label on the detail page.

## 5. Create the first administrator

```bash
php bin/create-admin.php
```

It asks for a name, an email and a password (hidden while you type where the
terminal allows it). Non-interactive use:

```bash
php bin/create-admin.php --name="Admin" --email="admin@example.com" --password="something-long"
php bin/create-admin.php --email="existing@example.com" --promote   # promote, keep the password
```

This script is CLI only — it returns 404 under a web server. There is deliberately
no web page that creates an administrator: `register.php` always creates a plain
`user`, so the first admin has to come from a shell on the server.

## 6. Run it

### Docker (nothing to install but Docker)

```bash
docker compose up -d --build
```

That does steps 3 to 5 of this page for you inside the container. The image has
never been built in the environment this project was written in — read
[`docker.md`](docker.md) first. The rest of this section is the by-hand route.

### PHP's built-in server (development)

```bash
php -S localhost:8000 -t public
```

Then open <http://localhost:8000>. This is what `tests/smoke.sh` uses. It is single
threaded and not for production.

### Apache

Point the document root at `public/` and make sure `AllowOverride All` is on, so the
included `public/.htaccess` is read:

```apache
<VirtualHost *:443>
    ServerName tours.example.org
    DocumentRoot /var/www/bhromon-bd-capstone/public

    <Directory /var/www/bhromon-bd-capstone/public>
        AllowOverride All
        Require all granted
    </Directory>

    # Nothing outside public/ may be served.
    <Directory /var/www/bhromon-bd-capstone/src>
        Require all denied
    </Directory>

    SSLEngine on
    # …certificate lines…
</VirtualHost>
```

`public/uploads/.htaccess` denies execution of `.php`, `.phtml`, `.phar`, `.cgi`,
`.pl`, `.py` and `.sh` inside the uploads directory, and turns the PHP engine off
for older Apache. Keep it.

### Nginx + PHP-FPM

```nginx
server {
    listen 443 ssl;
    server_name tours.example.org;
    root /var/www/bhromon-bd-capstone/public;

    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }

    # Belt and braces: never execute anything inside uploads.
    location ^~ /uploads/ {
        location ~ \.php$ { return 403; }
    }

    location ~ /\.(?!well-known) { return 404; }
}
```

Nginx ignores `.htaccess`, so the `try_files` line above is what makes unknown paths
reach `index.php`, which answers them with the project's own 404 page.

## 7. File permissions

The web user needs to write to exactly two places:

```bash
chown -R www-data:www-data public/uploads
chown www-data:www-data database/          # if the database file lives there
chmod 755 public/uploads
```

Everything else can stay read-only for the web user. `src/`, `bin/`, `tests/` and
`database/*.sql` are read at most.

## 8. After installing

```bash
php tests/run.php                     # 30 groups, 415 assertions, no setup needed
PHP_BIN=$(command -v php) bash tests/smoke.sh
```

`smoke.sh` starts its own server on port 8137 (override with `PORT=…`), runs 159
checks, and deletes the rows and files it created. It creates real accounts and a
real tour while it runs, so do not point it at a database you care about — the
cleanup only removes what matches `@test.example` and `smoke-` slugs.

---

## Troubleshooting

**`config.php is missing. Run: cp config.example.php config.php`**
Exactly that. The file is ignored by git, so a fresh clone always needs it.

**A blank page, or "SQLSTATE[HY000]: unable to open database file"**
The directory holding the SQLite file is not writable by the web user. Check
`database/` permissions, or set `database` in `config.php` to a path the web user
can write.

**`Database ready` but the site shows no tours**
`php bin/init-db.php` seeds on creation only. Run `php bin/init-db.php --fresh`
to rebuild from `schema.sql` + `seed.sql`.

**Uploads fail with "That file is larger than this server accepts"**
PHP's `upload_max_filesize`/`post_max_size` are smaller than `max_upload`. Raise
them in `php.ini`, or lower `max_upload`.

**Uploads fail with "The file could not be saved"**
`public/uploads/tours/` is not writable by the web user.

**Every page 404s under Apache**
`AllowOverride All` is off, so `public/.htaccess` is being ignored.

**Sign-in always fails after moving the site**
The session cookie is host-scoped. Clear cookies for the old host. If you enabled
`session_secure`, the site must be served over HTTPS.

**Styles are missing**
`public/assets/vendor/` must be present. It is committed, but a copied folder that
skips dotfiles or excludes `vendor` will break the page.
