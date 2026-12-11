# Day 35 — MySQL: schema design, PDO connection, prepared statements

**Topic:** From PHP page to PHP *application* — designing tables and talking to MySQL safely with PDO.
**Course unit:** PHP/MySQL module (course outline days 32–37) · day 4 of 6.
**Reuses:** day 33 (arrays/loops for rendering rows), day 34 (validation + escaping discipline).

> **Honest testing note:** in this sandbox there is **no MySQL server binary**
> (checked: `which mysqld mariadbd mysql` → empty) and no root to install one.
> So for days 35–37 I verified: `php -l` syntax on every file, the
> graceful "database unreachable" path at runtime via `php -S` + `curl`, and a
> careful read-through of each SQL statement. **The SQL was never executed
> against a live MySQL server.** Run it with Docker/XAMPP (see below) before
> trusting it.

---

## What I built

| File | Purpose |
| --- | --- |
| `database.sql` | Full demo schema + seed data (5 tables) |
| `db.php` | PDO connection factory (env-configurable, exceptions on, emulation off) |
| `index.php` | Schema browser: lists tables + row counts, or shows setup help if the DB is unreachable |
| `README.md` | These notes |

**Schema (coaching-centre demo — the shape `shikkha-core` will reuse):**

- `courses` — title, slug, days, fee (DECIMAL), mode ENUM, is_published
- `teachers` — name, designation, bio, photo_url, sort_order
- `notices` — title, body, `published_on DATE` (**the 7-day NEW rule reads this column**), is_pinned
- `admissions` — name, email, phone, course_id FK, `status ENUM('pending','approved','rejected')`, created_at
- `contacts` — name, email, phone, message, created_at, is_read

## Key concepts

- **Design before code:** one table = one kind of thing; foreign keys express relationships (`admissions.course_id → courses.id`); ENUMs pin down states; `DECIMAL(10,2)` for money (never `FLOAT`).
- **InnoDB + utf8mb4:** InnoDB gives transactions and FKs; `utf8mb4` is the only charset that stores Bangla *and* emoji correctly.
- **`NOT NULL` + `DEFAULT` is design work, not fussiness** — a nullable column you never expect is a future bug report.
- **PDO with `ERRMODE_EXCEPTION`:** failures throw; wrap connection in `try/catch` and show a helpful message instead of a stack trace to the visitor.
- **`ATTR_EMULATE_PREPARES => false`** makes MySQL do real server-side prepares — safer and stricter about types.
- **DSN:** `mysql:host=…;dbname=…;charset=utf8mb4` — the charset in the DSN is the one people forget.
- **Credentials via environment variables** (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`) — never hardcode a password into a file you might commit (this repo's `docker-compose.yml` in phase 8 supplies the demo values).
- **`prepare()` + `execute()` beats string concatenation:** placeholders are not SQL, so quotes in input can't break out (SQL injection prevention, day 36 uses it everywhere).
- **Never `echo $e->getMessage()`** in production — it can leak host/user/query details.

## How to run

**Option A — Docker (recommended, from the repo root):**

```bash
docker compose up -d          # brings up PHP + MySQL (see repo root docker-compose.yml)
docker compose exec db mysql -uroot -pdemo webdesign_demo < day-35-mysql-pdo/database.sql
# then visit http://localhost:8080/day-35-mysql-pdo/
```

**Option B — XAMPP:**

1. Start Apache + MySQL in XAMPP.
2. Open phpMyAdmin → *Import* → `database.sql`.
3. Copy the folder to `htdocs` → `http://localhost/day-35-mysql-pdo/`.

**Option C — no database yet:** open the page with `php -S localhost:8000`.
The page detects the missing connection and shows the setup instructions
instead of crashing (this is the path I could actually test here).

Default demo credentials used when no env vars are set:
`DB_HOST=127.0.0.1`, `DB_NAME=webdesign_demo`, `DB_USER=demo`, `DB_PASS=demo`.

## Practice ideas

1. Add a `batches` table with a FK to `courses` and a `starts_on DATE`.
2. Write a query returning each course with its teacher count (`JOIN` + `COUNT`).
3. Add indexes you'd want for the notice board (`published_on DESC`) and explain why.
4. Break the DSN on purpose and confirm the error page doesn't leak credentials.
