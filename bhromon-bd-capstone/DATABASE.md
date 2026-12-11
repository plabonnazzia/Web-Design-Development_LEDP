# Database

SQLite, one file, `database/bhromon.sqlite`, created by `php bin/init-db.php` from
the two committed SQL files:

* `database/schema.sql` — **21 statements**: 8 tables and 12 indexes, plus comments.
* `database/seed.sql` — **14 statements**: 8 divisions, 11 published tours, 22
  gallery rows. Every tour carries `is_sample = 1`. **No users, no bookings.**

The schema is SQLite-flavoured: `AUTOINCREMENT`, `CHECK` constraints and JSON in
`TEXT` columns. Running the same application on MySQL is a written-down, per-table
translation in [`docs/mysql-migration.md`](docs/mysql-migration.md) — the DDL for all
eight tables plus the five strings in the code that are SQLite-specific. That page is
a plan: no MySQL server has ever run this schema.

```
$ php bin/init-db.php --fresh
database: /path/to/bhromon-bd-capstone/database/bhromon.sqlite
  deleted the old file (--fresh)
  schema: 21 statements
  seed: 14 statements (SAMPLE DATA — see database/seed.sql)
  tables: bookings, contact_messages, divisions, login_attempts, tour_images, tours, users, wishlist
  tours: 11 (11 published, 3 featured) · divisions: 8 · users: 0
```

The database file itself is ignored by git; the schema and seed are committed. The
schema is written in portable SQL (no SQLite-only syntax beyond
`INTEGER PRIMARY KEY AUTOINCREMENT`), so a move to MySQL or PostgreSQL would mean
changing the DDL and the four `INSERT OR IGNORE`/`ON CONFLICT` spots, not the
application.

---

## Relationships

```
divisions 1 ──── n tours 1 ──── n tour_images
                     │
                     ├──── n wishlist ──── n users        (one row per user+tour)
                     └──── n bookings ──── 1 users

users 1 ──── n login_attempts   (by email + ip, not by foreign key)
contact_messages                (standalone; nobody has to be signed in to write)
```

* `bookings.tour_id` and `tours.division_id` are `ON DELETE RESTRICT`: a tour with
  requests cannot be deleted, and a division with tours cannot be deleted. The admin
  panel turns the first into a message ("Unpublish it instead of deleting it").
* `wishlist`, `tour_images` and `bookings.user_id` are `ON DELETE CASCADE`: removing
  an account removes its own wishlist and requests.
* `login_attempts` is not a foreign key on purpose — the rate limiter must record
  failures for email addresses that do not exist.

---

## Tables

### `users`

| Column | Type | Notes |
| --- | --- | --- |
| `id` | INTEGER PK | |
| `name` | TEXT NOT NULL | 2–80 characters, no HTML (validator) |
| `email` | TEXT NOT NULL | unique index `users_email_unique`, stored lowercase |
| `password_hash` | TEXT NOT NULL | `password_hash()`, bcrypt by default; rehashed on login if cost changes |
| `phone` | TEXT NOT NULL DEFAULT `''` | Bangladeshi mobile format when provided |
| `role` | TEXT NOT NULL DEFAULT `'user'` | `CHECK (role IN ('user','admin'))`; **only `register.php` writes this, and always `user`** |
| `created_at`, `updated_at` | TEXT | `YYYY-MM-DD HH:MM:SS`, UTC or the configured timezone |

### `divisions`

| Column | Type | Notes |
| --- | --- | --- |
| `id` | INTEGER PK | |
| `slug` | TEXT NOT NULL | unique; `dhaka`, `chattogram`, … |
| `name` | TEXT NOT NULL | `Dhaka`, `Chattogram`, … |
| `sort_order` | INTEGER NOT NULL DEFAULT 0 | the order the home page shows them in |

Eight rows, one per division of Bangladesh.

### `tours`

| Column | Type | Notes |
| --- | --- | --- |
| `id` | INTEGER PK | |
| `slug` | TEXT NOT NULL | unique index `tours_slug_unique`; the public URL |
| `title` | TEXT NOT NULL | |
| `division_id` | INTEGER NOT NULL | → `divisions.id`, `ON DELETE RESTRICT` |
| `summary` | TEXT DEFAULT `''` | one sentence, used on cards and in search |
| `description` | TEXT DEFAULT `''` | plain text, no HTML |
| `price` | INTEGER NOT NULL | `CHECK (price >= 0)`, per person, in taka |
| `duration_days` | INTEGER NOT NULL | `CHECK (duration_days >= 1)` |
| `duration_nights` | INTEGER DEFAULT 0 | the admin form refuses `nights >= days` |
| `max_guests` | INTEGER DEFAULT 12 | `CHECK (max_guests BETWEEN 1 AND 12)` |
| `image` | TEXT DEFAULT `''` | `img/tours/…` for a seeded illustration, `uploads/tours/…` for an upload |
| `image_alt` | TEXT DEFAULT `''` | alt text, edited in the admin panel |
| `highlights` | TEXT DEFAULT `'[]'` | **JSON array of strings** |
| `itinerary` | TEXT DEFAULT `'[]'` | **JSON array of `{day,title,body}`** |
| `is_featured` | INTEGER DEFAULT 0 | `CHECK IN (0,1)`; the home page asks for three |
| `is_sample` | INTEGER DEFAULT 1 | `CHECK IN (0,1)`; draws the "Sample data" badge |
| `status` | TEXT DEFAULT `'draft'` | `CHECK (status IN ('draft','published'))`; only `published` is visible publicly |
| `created_at`, `updated_at` | TEXT | `tours.updated_at` feeds the sitemap's `lastmod` |

Indexes: `tours_division`, `tours_status_price (status, price)` — the list page's
default filter and price range — and `tours_featured`.

### `tour_images`

| Column | Type | Notes |
| --- | --- | --- |
| `id` | INTEGER PK | |
| `tour_id` | INTEGER NOT NULL | → `tours.id`, `ON DELETE CASCADE` |
| `path` | TEXT NOT NULL | same convention as `tours.image` |
| `alt` | TEXT DEFAULT `''` | |
| `sort_order` | INTEGER DEFAULT 0 | index `tour_images_tour (tour_id, sort_order)` |

### `bookings`

| Column | Type | Notes |
| --- | --- | --- |
| `id` | INTEGER PK | |
| `reference` | TEXT NOT NULL | unique index; `BBT-XXXXX` from an alphabet without I/O/0/1 |
| `tour_id` | INTEGER NOT NULL | → `tours.id`, `ON DELETE RESTRICT` |
| `user_id` | INTEGER NOT NULL | → `users.id`, `ON DELETE CASCADE` |
| `guests` | INTEGER NOT NULL | `CHECK (guests BETWEEN 1 AND 12)` — the same bounds as `Pricing` |
| `unit_price` | INTEGER NOT NULL | **the tour's price at the time of booking** |
| `total_price` | INTEGER NOT NULL | `unit_price × guests`, computed by the server, never taken from the form |
| `travel_date` | TEXT NOT NULL | `YYYY-MM-DD`, tomorrow or later |
| `customer_name`, `customer_email`, `customer_phone` | TEXT NOT NULL | copied from the account form, validated |
| `notes` | TEXT DEFAULT `''` | free text, no HTML |
| `status` | TEXT DEFAULT `'pending'` | `CHECK (status IN ('pending','confirmed','cancelled'))` — **there is no `paid`** |
| `created_at`, `updated_at` | TEXT | |

Indexes: `bookings_user (user_id, created_at)` for "my bookings", `bookings_status`
for the admin filter.

The status machine is deliberately small:

```
        confirm (admin)
pending ───────────────► confirmed ──┐
   │                                  │ cancel (admin)
   └────────── cancel (owner/admin) ──┴──► cancelled   (terminal)
```

`cancelByOwner()` and `setStatus()` both carry the current status in the `WHERE`
clause, so a double click or a stale tab changes nothing and returns `false` rather
than an error.

### `contact_messages`

| Column | Type | Notes |
| --- | --- | --- |
| `id` | INTEGER PK | |
| `name`, `email`, `subject`, `message` | TEXT NOT NULL | validated, HTML rejected |
| `status` | TEXT DEFAULT `'new'` | `CHECK (status IN ('new','read','archived'))` |
| `created_at` | TEXT | |

Index `contact_status (status, created_at)` backs the admin list and the unread
count. Nothing here is emailed: there is no mailer in the project.

### `login_attempts`

| Column | Type | Notes |
| --- | --- | --- |
| `id` | INTEGER PK | |
| `email` | TEXT NOT NULL | the address that was tried, lowercased |
| `ip` | TEXT NOT NULL | `REMOTE_ADDR` |
| `attempted_at` | TEXT NOT NULL | index `login_attempts_lookup (email, ip, attempted_at)` |

Five failures for one email+IP inside 15 minutes (`login_max_attempts`,
`login_window_minutes` in `config.php`) make `Auth::attempt()` refuse until the
window passes. Successful sign-in clears the rows for that pair; failures older
than a day can be pruned with `UserRepository::pruneFailures()`.

---

## The JSON columns

`tours.highlights` and `tours.itinerary` hold JSON arrays because they are ordered
lists that are always read whole with the tour. SQLite has no array type, a join
table for an ordered list buys nothing here, and MySQL/PostgreSQL users would use
`JSON` anyway.

The admin form edits them as text, through two helpers so the format cannot drift:

```
highlights text                    stored JSON
──────────────────────────────     ────────────────────────────────
Karamjal walk                  →   ["Karamjal walk","Watchtower at
Watchtower at Harbaria             Harbaria","Dawn on the Passur"]

itinerary text                           stored JSON
────────────────────────────────────     ────────────────────────────────────
Day 1 | Sail from Khulna | Board at   →  [{"day":1,"title":"Sail from Khulna",
dawn                                      "body":"Board at dawn"}, …]
2 | Forest | Watchtower
```

`highlights_to_json()`, `json_to_highlights()`, `itinerary_to_json()` and
`json_to_itinerary()` live in `src/helpers.php`, and `tests/run.php` pins the round
trip in both directions. A line with no `|` is a title with no body; blank lines are
dropped; `Day 1 |` and `1 |` are both understood.

---

## Queries worth knowing

The tours list and its AJAX endpoint share one method, `TourRepository::search()`,
which builds the `WHERE` clauses from a known set of filters and binds every value:

```sql
SELECT t.*, d.name AS division_name, d.slug AS division_slug
FROM tours t JOIN divisions d ON d.id = t.division_id
WHERE t.status = 'published'
  AND ( t.title LIKE :q OR t.summary LIKE :q )      -- only when q is present
  AND d.slug = :division                            -- only when a division is chosen
  AND t.price BETWEEN :min AND :max                 -- only when a price is given
  AND t.duration_days BETWEEN :dmin AND :dmax       -- only when a duration is chosen
ORDER BY ...            -- one of five fixed orderings, chosen by the sort parameter
LIMIT :limit OFFSET :offset
```

…plus a second `COUNT(*)` query with the same `WHERE`, so pagination and the total
can never disagree.

Cancelling a request is one statement, and the status lives inside it:

```sql
UPDATE bookings SET status = 'cancelled', updated_at = :now
WHERE id = :id AND user_id = :user_id AND status = 'pending'
```

`rowCount() === 1` is the whole answer: somebody else's id, an already-cancelled
row, and a confirmed row all produce `0`.

---

## Backups and resets

* **Reset:** `php bin/init-db.php --fresh` (deletes the file, re-applies schema and
  seed). This is the only destructive command in the project.
* **Backup:** copy `database/bhromon.sqlite` while nothing is writing, or use
  `sqlite3 database/bhromon.sqlite ".backup backup.sqlite"`.
* **Migrations:** there is no migration runner. The schema is created whole, once.
  A real deployment that needed to evolve the schema would add one (see
  `docs/decisions.md`).
