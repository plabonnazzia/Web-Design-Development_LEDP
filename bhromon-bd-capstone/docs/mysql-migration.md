# Moving the database to MySQL

The site ships on SQLite. This page is what it takes to run the same application on
MySQL instead: the schema translated table by table, the five places in the code
that know about SQLite, and the order to do it in.

**Nothing on this page has been executed.** There is no MySQL server in the
environment where this project was written — only SQLite 3.45.2 through
`pdo_sqlite`. The DDL below is a translation of `database/schema.sql` and has been
read against the MySQL 8 reference manual, not run. The two code changes marked
*untested* later are the same: written out, not compiled. Treat the first run as the
first run.

What is *not* in doubt: the application talks to the database through PDO and
prepared statements only. There is no `mysqli`, no `sqlite3_*` function, no ORM and
no query builder — `grep -rn "mysqli\|sqlite3_" src bin public` finds nothing. Five
SQLite-specific strings exist, listed in §3, and three of them are in one file.

---

## 1. Why the code is close to portable already

| Decision in the code | Why it helps here |
| --- | --- |
| Every query is a prepared statement with named parameters | no string building to rewrite |
| `PDO::ATTR_EMULATE_PREPARES => false` | real server-side prepares, which is what MySQL wants |
| `PDO::ATTR_ERRMODE => EXCEPTION` | the same exception class on both drivers |
| money is `INTEGER` taka, never a float | maps to `INT UNSIGNED`, no `DECIMAL` rounding questions |
| timestamps are `'Y-m-d H:i:s'` strings made by `now()` in `src/helpers.php` | maps to `DATETIME`, and both drivers accept the same string |
| dates are `'Y-m-d'` strings (`iso_date()`) | maps to `DATE` |
| JSON is stored in a `TEXT` column and moved with `json_encode`/`json_decode` | stays `TEXT`; the `JSON` type is optional, see §2.4 |
| enums are `CHECK` constraints, not a MySQL `ENUM` | the same constraint works on MySQL 8.0.16+ |
| no `AUTOINCREMENT` in queries — the code reads `lastInsertId()` | the same call works on MySQL |
| no `strftime`, no `datetime('now')`, no `COLLATE NOCASE` in queries | nothing time- or collation-specific to rewrite |
| `INSERT OR IGNORE` in exactly one place | one line to change (§3.2) |

## 2. The schema, translated

Two conventions to note before the DDL:

* **Charset.** `utf8mb4` everywhere, `utf8mb4_unicode_ci` (MySQL 5.7 and 8.0 both
  have it). The tour titles and division names contain Bangla, so this is not
  optional; it also means the connection must be `utf8mb4` (§3.1), or the text will
  arrive as `????`.
* **Engine.** `InnoDB`, because the schema relies on foreign keys with
  `ON DELETE RESTRICT` and `ON DELETE CASCADE`. MyISAM would silently drop them.

Column lengths are not invented: they are the `max:` values the validators already
enforce (`src/Validator.php` call sites), so the database cannot hold a value the
application would refuse.

### 2.1 `users`

```sql
CREATE TABLE users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name          VARCHAR(120) NOT NULL,
  email         VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  phone         VARCHAR(20)  NOT NULL DEFAULT '',
  role          VARCHAR(16)  NOT NULL DEFAULT 'user',
  created_at    DATETIME     NOT NULL,
  updated_at    DATETIME     NOT NULL DEFAULT '1970-01-01 00:00:00',
  PRIMARY KEY (id),
  UNIQUE KEY users_email_unique (email),
  CONSTRAINT users_role CHECK (role IN ('user', 'admin'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

* `AUTOINCREMENT` → `AUTO_INCREMENT`; `lastInsertId()` behaves the same.
* `TEXT` with a unique index → `VARCHAR(190)`. `190 × 4 bytes = 760`, comfortably
  inside InnoDB's 3072-byte index limit; it is also the length the email validator
  already refuses to exceed.
* `password_hash` is `VARCHAR(255)`: bcrypt is 60 characters today, but argon2id is
  ~97 and a future `PASSWORD_DEFAULT` change must not truncate a hash.
* `CHECK (role IN …)`: MySQL *parses and ignores* `CHECK` before 8.0.16. On 8.0.16+
  it is enforced exactly like SQLite's. If you are on 5.7, the application's own
  validation is the only guard — which is why the code validates anyway.

### 2.2 `divisions` and `tours`

```sql
CREATE TABLE divisions (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug       VARCHAR(160) NOT NULL,
  name       VARCHAR(120) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY divisions_slug_unique (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tours (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug            VARCHAR(160) NOT NULL,
  title           VARCHAR(140) NOT NULL,
  division_id     INT UNSIGNED NOT NULL,
  summary         VARCHAR(200) NOT NULL DEFAULT '',
  description     TEXT         NOT NULL,
  price           INT UNSIGNED NOT NULL,
  duration_days   INT UNSIGNED NOT NULL,
  duration_nights INT UNSIGNED NOT NULL DEFAULT 0,
  max_guests      TINYINT UNSIGNED NOT NULL DEFAULT 12,
  image           VARCHAR(255) NOT NULL DEFAULT '',
  image_alt       VARCHAR(160) NOT NULL DEFAULT '',
  highlights      TEXT         NOT NULL,
  itinerary       TEXT         NOT NULL,
  is_featured     TINYINT(1)   NOT NULL DEFAULT 0,
  is_sample       TINYINT(1)   NOT NULL DEFAULT 1,
  status          VARCHAR(16)  NOT NULL DEFAULT 'draft',
  created_at      DATETIME     NOT NULL,
  updated_at      DATETIME     NOT NULL DEFAULT '1970-01-01 00:00:00',
  PRIMARY KEY (id),
  UNIQUE KEY tours_slug_unique (slug),
  KEY tours_division (division_id),
  KEY tours_status_price (status, price),
  KEY tours_featured (is_featured),
  CONSTRAINT tours_price_non_negative       CHECK (price >= 0),
  CONSTRAINT tours_duration_at_least_a_day  CHECK (duration_days >= 1),
  CONSTRAINT tours_max_guests_range         CHECK (max_guests BETWEEN 1 AND 12),
  CONSTRAINT tours_featured_bool            CHECK (is_featured IN (0, 1)),
  CONSTRAINT tours_sample_bool              CHECK (is_sample IN (0, 1)),
  CONSTRAINT tours_status_enum              CHECK (status IN ('draft', 'published')),
  CONSTRAINT tours_division_fk FOREIGN KEY (division_id)
    REFERENCES divisions (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

* `is_featured` / `is_sample` are `0/1` integers in the SQLite schema; `TINYINT(1)`
  is the MySQL spelling of the same thing and reads back as `0`/`1` (or `"0"`/`"1"`
  with `PDO::ATTR_EMULATE_PREPARES => false`, which is what the code expects —
  it casts with `(int)` or compares with `== 1`).
* `highlights` and `itinerary` are JSON-in-`TEXT`. They keep `NOT NULL` but **lose
  the `DEFAULT '[]'`**: MySQL only gained default values on `TEXT` in 8.0.13, and a
  `TEXT` column cannot take a literal default before that. The application always
  writes the column explicitly (`json_encode` of an array), so nothing breaks; if you
  want the default back on 8.0.13+, write it as an expression:
  `highlights TEXT NOT NULL DEFAULT ('[]')`.
* `CHECK (price >= 0)` on an `INT UNSIGNED` is redundant but harmless and keeps the
  schema readable next to the SQLite one. `INT UNSIGNED` alone already refuses a
  negative.
* `max_guests` fits in `TINYINT UNSIGNED` (0–255) with a `BETWEEN 1 AND 12` check.

### 2.3 `tour_images`, `wishlist`, `bookings`, `contact_messages`, `login_attempts`

```sql
CREATE TABLE tour_images (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tour_id    INT UNSIGNED NOT NULL,
  path       VARCHAR(255) NOT NULL,
  alt        VARCHAR(160) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY tour_images_tour (tour_id, sort_order),
  CONSTRAINT tour_images_tour_fk FOREIGN KEY (tour_id)
    REFERENCES tours (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per (account, tour). The composite primary key is what makes the toggle
-- idempotent; MySQL has no INSERT OR IGNORE, see §3.2.
CREATE TABLE wishlist (
  user_id    INT UNSIGNED NOT NULL,
  tour_id    INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (user_id, tour_id),
  CONSTRAINT wishlist_user_fk FOREIGN KEY (user_id)
    REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT wishlist_tour_fk FOREIGN KEY (tour_id)
    REFERENCES tours (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bookings (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  reference      VARCHAR(16)  NOT NULL,
  tour_id        INT UNSIGNED NOT NULL,
  user_id        INT UNSIGNED NOT NULL,
  guests         TINYINT UNSIGNED NOT NULL,
  unit_price     INT UNSIGNED NOT NULL,
  total_price    INT UNSIGNED NOT NULL,
  travel_date    DATE         NOT NULL,
  customer_name  VARCHAR(120) NOT NULL,
  customer_email VARCHAR(190) NOT NULL,
  customer_phone VARCHAR(20)  NOT NULL,
  notes          VARCHAR(500) NOT NULL DEFAULT '',
  status         VARCHAR(16)  NOT NULL DEFAULT 'pending',
  created_at     DATETIME     NOT NULL,
  updated_at     DATETIME     NOT NULL DEFAULT '1970-01-01 00:00:00',
  PRIMARY KEY (id),
  UNIQUE KEY bookings_reference_unique (reference),
  KEY bookings_user (user_id, created_at),
  KEY bookings_status (status),
  CONSTRAINT bookings_guests_range  CHECK (guests BETWEEN 1 AND 12),
  CONSTRAINT bookings_status_enum   CHECK (status IN ('pending', 'confirmed', 'cancelled')),
  CONSTRAINT bookings_tour_fk FOREIGN KEY (tour_id)
    REFERENCES tours (id) ON DELETE RESTRICT,
  CONSTRAINT bookings_user_fk FOREIGN KEY (user_id)
    REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE contact_messages (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name       VARCHAR(120) NOT NULL,
  email      VARCHAR(190) NOT NULL,
  subject    VARCHAR(160) NOT NULL,
  message    TEXT         NOT NULL,
  status     VARCHAR(16)  NOT NULL DEFAULT 'new',
  created_at DATETIME     NOT NULL,
  PRIMARY KEY (id),
  KEY contact_status (status, created_at),
  CONSTRAINT contact_status_enum CHECK (status IN ('new', 'read', 'archived'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Login rate limiting. This is a table, not a session counter: the count has to
-- survive a restart of PHP, a new browser and a different worker process.
CREATE TABLE login_attempts (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  email        VARCHAR(190) NOT NULL,
  ip           VARCHAR(45)  NOT NULL,   -- 45 = the longest IPv6 form, with a scope id
  attempted_at DATETIME     NOT NULL,
  PRIMARY KEY (id),
  KEY login_attempts_lookup (email, ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

`travel_date` is `DATE` rather than `DATETIME` because the application stores it as
an ISO date (`iso_date()`), never as a time. MySQL will happily compare it with a
`'2026-12-10'` string parameter.

### 2.4 Should the JSON columns become the `JSON` type?

They can, but there is no need and one reason not to. With `JSON`:

* MySQL validates the document on insert — a nice extra guarantee;
* `PDO` still returns a string, so `json_decode()` in `src/helpers.php` and the
  repositories keeps working unchanged;
* but `JSON` columns cannot have a literal default, and a `JSON` column sorts and
  compares by the document rather than byte-wise, which is not what any query here
  does. `TEXT` keeps the migration a pure type rename.

If you do switch, add `CHECK (JSON_VALID(highlights))` so the guarantee is
explicit.

## 3. The code changes

Five strings in three files. Everything else is `config.php` and a DSN.

### 3.1 `src/Database.php` — the DSN, and two PRAGMAs

```php
// today
self::$pdo = self::make( 'sqlite:' . $path );
```

```php
// MySQL
$pdo = new PDO(
    'mysql:host=127.0.0.1;port=3306;dbname=bhromon;charset=utf8mb4',
    $user,
    $password,
    array(
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    )
);
// MySQL needs no "foreign keys on" switch (InnoDB enforces them), but it does need
// a strict mode so a silent truncation becomes an error:
$pdo->exec( "SET SESSION sql_mode = 'STRICT_ALL_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'" );
```

`Database::make()` currently runs two statements that are SQLite-only and will throw
on MySQL (`PRAGMA foreign_keys`, `PRAGMA busy_timeout`) — they have to be behind a
driver check, or replaced by the `SET SESSION sql_mode` line above. The credentials
belong in `config.php` (which is git-ignored), not in the DSN string in the file.

### 3.2 `src/WishlistRepository.php` — `INSERT OR IGNORE`

```php
// today (SQLite)
'INSERT OR IGNORE INTO wishlist (user_id, tour_id, created_at) VALUES (:user_id, :tour_id, :created_at)'
```

```php
// MySQL — same meaning: a second save of the same tour changes nothing
'INSERT INTO wishlist (user_id, tour_id, created_at) VALUES (:user_id, :tour_id, :created_at)
 ON DUPLICATE KEY UPDATE created_at = created_at'
```

`INSERT IGNORE` also works but it ignores *every* error, including a foreign-key
violation, which would hide a real bug. `ON DUPLICATE KEY UPDATE` only swallows the
duplicate-key case. This keeps the endpoint idempotent, which the tests in
`tests/run.php` rely on.

### 3.3 `src/Database.php` — the two introspection queries

`Database::tableExists()` and `Database::tables()` read `sqlite_master`. On MySQL:

```sql
-- tableExists()
SELECT COUNT(*) FROM information_schema.tables
 WHERE table_schema = DATABASE() AND table_name = :name

-- tables()
SELECT table_name FROM information_schema.tables
 WHERE table_schema = DATABASE() AND table_name NOT LIKE 'sqlite_%'
 ORDER BY table_name
```

Both are used by `bin/init-db.php` and by the test harness; nothing in the public
pages calls them.

### 3.4 `bin/init-db.php` — `--fresh` is a file delete

`--fresh` unlinks `database/bhromon.sqlite` and rebuilds it. With MySQL it has to
drop and recreate the database (or `TRUNCATE` the eight tables in reverse FK order).
`splitStatements()` — the function that reads `schema.sql` and `seed.sql` — works on
`;` and needs no change, but it does not understand `DELIMITER`, so keep the DDL free
of stored procedures and triggers.

### 3.5 `tests/run.php` and `config.php`

* `tests/run.php` defines `BHROMON_TESTING`, and `src/bootstrap.php` then forces
  `sqlite::memory:`. On MySQL there is no in-memory mode, so the suite needs its own
  empty database (`bhromon_test`) and a `DROP TABLE` between runs, or the same
  `--fresh` path `bin/init-db.php` uses. This is the largest single piece of work in
  the migration and it is the reason to keep SQLite for the tests even if production
  moves.
* `config.php` gains `driver`, `host`, `name`, `user`, `password` keys;
  `database` stops being a file path. `src/bootstrap.php` calls
  `bhromon_absolute()` on that value, so the absolute-path branch (§ line 66 of
  bootstrap) has to be skipped when the driver is not SQLite.

## 4. The order to do it

```bash
# 1. a database and a user
mysql -u root -p -e "CREATE DATABASE bhromon CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p -e "CREATE USER 'bhromon'@'localhost' IDENTIFIED BY '…';
                     GRANT ALL ON bhromon.* TO 'bhromon'@'localhost';"

# 2. the schema above, in one file, then the seed
mysql -u bhromon -p bhromon < database/schema.mysql.sql
mysql -u bhromon -p bhromon < database/seed.mysql.sql

# 3. the code changes in §3, then
php -r 'require "src/bootstrap.php"; var_dump(count(TourRepository::published(20, 0)));'
```

`database/seed.sql` uses `INSERT INTO … (columns) VALUES (…), (…);` with explicit
ids and no SQLite-specific syntax, so it runs on MySQL as it is — with one caveat:
it is written in the order `divisions → tours → tour_images`, which is the same order
the foreign keys require on InnoDB. `PRAGMA foreign_keys = ON` at the top of both
files must be deleted for MySQL (it is a syntax error there).

## 5. What changes in behaviour, and what does not

| Thing | On SQLite today | On MySQL | Care needed |
| --- | --- | --- | --- |
| `LIKE` in the tour search | case-insensitive for ASCII only | case- **and accent**-insensitive with `utf8mb4_unicode_ci` | a search for `sundar` may match more than it did; acceptable, but it is a real difference |
| Duplicate emails | unique index + a check in the code | same | none |
| `ON DELETE RESTRICT` / `CASCADE` | needs `PRAGMA foreign_keys = ON` per connection | InnoDB enforces it always | none — this is the one thing MySQL does better |
| Money | `INTEGER` taka | `INT UNSIGNED` taka | none, but keep it integer |
| Timestamps | text, compared as text | `DATETIME`, compared as time | the format is identical (`Y-m-d H:i:s`), so both work |
| Concurrent writes | one writer at a time (SQLite lock), `busy_timeout` 5 s | row-level locking | better under load; no code change |
| `lastInsertId()` | integer id | integer id | none |
| Booleans | `0`/`1` integers | `TINYINT(1)` | the code already casts to `(int)` |

## 6. Why the project still ships SQLite

Because it is a capstone, not a deployment: one file to copy, nothing to install, the
whole test suite in memory in under a second, and a schema you can read in one
sitting. `docs/decisions.md` records that decision and what it costs. This page exists
so that the cost is a known, written-down afternoon rather than a surprise.

## 7. Honest status

| Claim | Status |
| --- | --- |
| The DDL above is a faithful translation of `database/schema.sql` | read against the MySQL manual, **not executed** |
| The five code changes are correct | written and reasoned, **not compiled or run** |
| Anything about MySQL performance | not measured, not claimed |
| The application is PDO-only | checked: no `mysqli`, no `sqlite3_*`, no ORM — `grep` finds none |
| Rate limiting lives in a table, not the session | checked by running it: five failures across two server processes refused a correct password with *"Too many failed attempts. Try again in 15 minutes."*; the rows were in `login_attempts` both times |
