# Day 36 — CRUD: create, read, update, delete with prepared statements

**Topic:** The full data lifecycle — a course admin built with PDO, prepared statements and CSRF-guarded writes.
**Course unit:** PHP/MySQL module (course outline days 32–37) · day 5 of 6.
**Reuses:** day 35 (schema, `db.php`), day 34 (validation, CSRF, escaping).

> **Honest testing note:** no MySQL server exists in my sandbox, so the SQL in
> this folder was **not executed**. I ran `php -l` on every file, exercised the
> "database unreachable" path with `php -S` + `curl`, and reviewed each query by
> hand. Test with Docker/XAMPP before trusting it.

---

## What I built

A small **course manager** (the admin screen `shikkha-core` will eventually provide
as a Custom Post Type — day 44+ shows why WP_Query replaces all of this):

| File | Request it handles | SQL |
| --- | --- | --- |
| `index.php` | `GET` list + `?q=` search | `SELECT … WHERE title LIKE :q ORDER BY …` |
| `form.php` | `GET ?id=` edit · `GET` new form · `POST` save | `SELECT` by id · `INSERT` · `UPDATE` |
| `delete.php` | `POST` only (never GET) | `DELETE … WHERE id = :id` |

Also included: `database.sql` (courses table + seed) and `db.php` (the day-35 factory, copied here).

## Key concepts

- **CRUD maps to four verbs, and two of them must be POST:** `CREATE`/`UPDATE`/`DELETE` change state, so they belong in POST (or PUT/DELETE); a `GET /delete.php?id=3` link is a bug — prefetchers, browsers and crawlers follow links.
- **One form, two modes:** `?id=` present → edit (load row, `UPDATE`); absent → new (`INSERT`). `$id` decides the flow, not a second form file.
- **`INSERT` vs `UPDATE` with named placeholders** — count the placeholders and the bound values; a mismatch is the classic "Invalid parameter number" bug.
- **`PDO::lastInsertId()`** returns the new auto-increment ID; `rowCount()` tells you if an `UPDATE`/`DELETE` actually hit a row (0 = no such id, not necessarily an error).
- **`LIKE` needs wildcards in the *value*:** `WHERE title LIKE :q` bound with `'%' . $q . '%'` — never `LIKE '%:q%'` (that searches for the literal text `:q`).
- **Whitelist `ORDER BY`:** you cannot bind a column name, so map allowed sorts through an array (`$allowedSorts[$_GET['sort'] ?? 'newest']`).
- **CSRF on every write:** token in a hidden input, `hash_equals()` on submit — day 34's pattern, now protecting destructive actions.
- **Double-submit protection is not theoretical:** refresh after POST re-sends it; PRG (`header('Location: …'); exit;`) prevents duplicate rows.
- **Delete = POST form, not a link**, with a `confirm()` prompt in the button's `onsubmit` as a UX aid only (the server does not trust it).
- **Escaping happens at output, always:** `e()` in every `<?= ?>`, even for data you think is safe because it came from your own form.

## How to run

```bash
# with the repo's Docker stack
docker compose up -d
docker compose exec db mysql -uroot -pdemo webdesign_demo < day-36-crud/database.sql
# http://localhost:8080/day-36-crud/

# XAMPP: import database.sql in phpMyAdmin, copy folder to htdocs
```

## Practice ideas

1. Add pagination (`LIMIT :offset, :perPage`) with a page navigation.
2. Soft-delete instead of `DELETE` (`is_deleted` flag) and explain the trade-off.
3. Add a `notices` CRUD using the same three files — the structure copies over directly.
4. Add server-side validation for `fee` (`is_numeric`, `>= 0`) and `mode` (whitelist).
