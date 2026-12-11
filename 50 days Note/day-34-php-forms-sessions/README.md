# Day 34 — PHP: form handling, validation, sessions

**Topic:** The request/response cycle — reading `$_GET`/`$_POST`, validating before trusting, and keeping state with `$_SESSION`.
**Course unit:** PHP/MySQL module (course outline days 32–37) · day 3 of 6.
**Reuses:** day 03/14 (form markup), day 32 (strings, escaping), day 33 (conditions, functions).

---

## What I built

`index.php` — one self-contained page that handles a real round-trip:

1. **Enquiry form** (name, email, phone, message) rendered with the values the user typed preserved after a failed validation.
2. **Server-side validation** — required fields, email format (`filter_var`), Bangla-style phone pattern (`/^01[0-9]{9}$/`), message length; errors collected in an array and shown next to the fields.
3. **Success path** — data passes → a confirmation panel + a flash message stored **in the session** so it survives the redirect-free flow (PRG pattern simulated with `?sent=1`).
4. **Session demos** — visit counter, first-visit timestamp, and a "reset session" button; `session_start()` with secure cookie settings explained in comments.

## Key concepts

- **GET vs POST:** GET puts data in the URL (search, filters — bookmarkable, logged, never secrets); POST puts it in the request body (writes, personal data). The form uses `method="post"`; the check is `$_SERVER['REQUEST_METHOD'] === 'POST'`.
- **Never trust the client:** hidden fields, required attributes and `maxlength` are UX only — the server re-validates *everything* (attackers skip your HTML entirely).
- **Validation pipeline:** trim → check presence → check format (`filter_var(FILTER_VALIDATE_EMAIL)`, regex for phone) → check length → only then use the value.
- **Sanitize vs escape vs validate:** validate = decide if input is acceptable; sanitize = normalise (trim, strip control chars); escape = make safe for a context (`htmlspecialchars` for HTML). All three, at the right moments.
- **PRG (Post/Redirect/Get):** after a successful POST, redirect so refresh doesn't resubmit — here shown as `?sent=1` with `header('Location: …')`.
- **`session_start()` must be the first output** (before any HTML); sessions store an ID in a cookie and data server-side — never put passwords or the whole request in `$_SESSION`.
- **CSRF basics:** a per-session token (`$_SESSION['token']`) goes into a hidden input and is compared with `hash_equals()` on submit — day 37 uses the same pattern for the admin delete.
- **Flash messages:** store once (`$_SESSION['flash']`), read once, `unset()` — the standard one-time message p pattern.

## Files

| File | Purpose |
| --- | --- |
| `index.php` | Form + validation + session demos in one file |
| `README.md` | These notes |

## How to run

```bash
cd day-34-php-forms-sessions
php -S localhost:8000
# open http://localhost:8000
```

Sessions need the built-in server's default cookie handling — works out of the
box. XAMPP works the same.

## Practice ideas

1. Add a `subject` `<select>` and validate it against a whitelist array.
2. Implement the PRG redirect properly with `header('Location: ?sent=1'); exit;`.
3. Store submissions in a PHP array for the session (preview of the DB on day 37).
4. Add a honeypot field and explain why it stops naive bots (project 03 uses one).
