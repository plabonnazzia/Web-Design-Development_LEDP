# Day 37 — Module project: contact form + admin panel

**Topic:** PHP/MySQL module capstone — a public contact form that writes to the database, plus a password-protected admin screen that reads, updates and deletes those records.
**Course unit:** PHP/MySQL module (course outline days 32–37) · day 6 of 6 (module project).
**Reuses:** day 34 (validation, sessions, CSRF), day 35 (schema, PDO factory), day 36 (CRUD, PRG), day 31 (the template's contact layout).

> **Honest testing note:** no MySQL server binary exists in my sandbox, so the SQL
> here was **not executed against a real database**. Verified instead: `php -l` on
> all files, runtime behaviour of the non-DB paths (`php -S` + `curl`: login form,
> wrong-password path, CSRF rejection, 405 on GET delete), plus a manual review of
> every statement. Import `database.sql` with Docker/XAMPP to test the DB paths.

---

## What I built

| File | Role |
| --- | --- |
| `database.sql` | `contacts`, `admissions`, `admins` tables + seed (incl. a bcrypt demo admin) |
| `db.php` | PDO factory + escaping/CSRF/flash helpers (from day 36) |
| `functions.php` | Validation rules + auth helpers (`require_admin()`, `login()`, `logout()`) |
| `contact.php` | Public form: validate → `INSERT` into `contacts` → PRG + flash |
| `admin.php` | Login screen + dashboard: list contacts, toggle `is_read`, set admission `status`, delete (all POST + CSRF) |
| `README.md` | These notes |

Demo login: **user `admin`, password `demo1234`** — a bcrypt hash created with
`password_hash()`, stored in `admins.password_hash`. Obviously a demo credential.

## Key concepts

- **Authentication = verify a hash, not a password:** `password_verify($typed, $hash)`; never compare plaintext, never store plaintext. `PASSWORD_DEFAULT` (currently bcrypt) is the right choice; `password_needs_rehash()` handles upgrades.
- **Session fixation defence:** call `session_regenerate_id(true)` right after a successful login.
- **`require_admin()` as a guard clause** at the top of any privileged page: still 200 OK if logged out (it redirects), so URLs can't reveal "there is an admin page here" via status codes alone.
- **Login errors stay vague:** "wrong username or password" — never "that username exists" (that is an account-enumeration leak).
- **Every state change is POST + CSRF:** marking a message read, approving an admission, deleting a row. The dashboard has no state-changing GET links at all.
- **Bulk actions in the UI, checks on the server:** the delete handler re-validates the id (`(int)`, `> 0`) and never trusts the hidden field.
- **UNIQUE keys as a data guarantee:** `admins.username` unique, admissions validated against a whitelist (`pending|approved|rejected`) — the ENUM defends the database even if the PHP check is bypassed.
- **Rate-limit thinking:** the contact form has a honeypot field + a minimum-fill-time check (timestamp in the session) — cheap deterrence; real deployments add IP throttling or a captcha.
- **Output escaping at the edge:** `e()` on every echo, even for rows you wrote yourself yesterday.
- **The 7-day NEW rule appears here too** (`latest_notices()` is not in this demo, but the `admissions.status` workflow and `contacts.is_read` are the same pattern of "small state machine in a column" the theme uses for notices).
- **Where WordPress replaces all of this:** `wp_insert_post()`, nonces (`wp_nonce_field` / `check_admin_referer`), `current_user_can()`, and `$wpdb->prepare()` instead of the hand-rolled versions — the security *habits* carry over 1:1 (projects 01–07 apply them).

## How to run

```bash
docker compose up -d
docker compose exec db mysql -uroot -pdemo webdesign_demo < day-37-contact-admin/database.sql
# public form:  http://localhost:8080/day-37-contact-admin/contact.php
# admin:        http://localhost:8080/day-37-contact-admin/admin.php   (admin / demo1234)
```

XAMPP: import the SQL, copy the folder into `htdocs`, open the two URLs.

## Practice ideas

1. Add pagination + a "mark all read" bulk action (POST, of course).
2. Email a notification on a new contact message (`mail()` locally is unreliable — log to a file instead).
3. Add a second admin user with a different role and gate delete behind `role === 'admin'`.
4. Replace the hand-rolled CSRF with a per-form token that expires after 2 hours.
