# Day 32 — PHP basics: local server, syntax, echo, strings, variables

**Topic:** Running PHP for the first time — the interpreter, `echo`, variables, and PHP's string toolbox.
**Course unit:** PHP/MySQL module (course outline days 32–37) · day 1 of 6.
**Reuses:** day 18 (data types — PHP's differ slightly), day 21 (functions preview).

---

## What I built

`index.php` — a single tutorial page that:

- explains the three ways to run PHP (Docker in this repo, XAMPP, `php -S`),
- demonstrates `<?php … ?>` tags, `//`/`#`/`/* */` comments, `echo` vs `print`,
- covers variables (`$name` — always with `$`), type juggling, string concatenation `.`, interpolation `"{$var}"`, escape sequences,
- walks the string functions you'll use in every project: `strlen`, `strpos`, `substr`, `strtoupper`, `strtolower`, `trim`, `str_replace`, `explode`, `implode`, `number_format`,
- defines constants with `define()` / `const`.

## Key concepts

- **PHP runs on the server and outputs text** — the browser receives plain HTML; `<?php` blocks never appear in the source the visitor sees (view-source to confirm).
- **Three ways to run it:** (1) this repo's `docker-compose up` (days 35+ need MySQL), (2) XAMPP/Local WP — put the folder in `htdocs` and open `/folder/`, (3) the built-in dev server: `php -S localhost:8000` in this folder.
- **Variables start with `$` and are case-sensitive:** `$Course` ≠ `$course`; untyped — the value carries the type.
- **Type juggling is real:** `"50" + 1` → `51` (numeric strings convert), `"abc" + 1` → `1` in PHP 8 with a warning — always validate input first (day 34).
- **Two concatenation styles:** `'text ' . $var . ' more'` (explicit) vs `"text {$var} more"` (interpolation — double quotes only; single quotes stay literal).
- **Prefer single quotes when there's no interpolation** — fewer escape surprises, marginally faster.
- **String functions are 0-indexed:** `strpos` returns `false` when not found — compare with `===`, never `==`.
- **`htmlspecialchars($str, ENT_QUOTES, 'UTF-8')` before echoing user data** — this one habit prevents XSS; we will hammer it in days 36–37.
- **Constants don't use `$`:** `define('APP_NAME', '…')` or `const APP_NAME = '…'` — read-only after definition.

## Files

| File | Purpose |
| --- | --- |
| `index.php` | The tutorial page (pure PHP output) |
| `README.md` | These notes |

## How to run

```bash
# Option A — built-in server (no database needed for this day)
cd day-32-php-basics
php -S localhost:8000
# open http://localhost:8000

# Option B — XAMPP: copy the folder into htdocs, visit
# http://localhost/day-32-php-basics/
```

> In this repo's sandbox I ran it with the static PHP binary:
> `php -S localhost:8000` + `curl` — see the phase notes in PROGRESS.md.

## Practice ideas

1. Add a `describe($value)` function that returns `gettype($value)` + the value (day 33 formalises functions).
2. Build a "slug generator" from a title with `strtolower` + `str_replace(' ', '-')`.
3. Count how many times `PHP` appears in a paragraph using `substr_count`.
4. Break the page on purpose (remove a `?>` semicolon), read the error line number, fix it.
