# Security

The project was built against a fixed checklist, and the checklist is repeated
here with the code that enforces each line. This is a capstone exercise, not a
security review of a production system: the last section says what is still
missing, and it is not empty.

---

## 1. Output escaping (XSS)

* **`e()` on every value.** `e()` is `htmlspecialchars(…, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`.
  Every template in `src/partials/` prints through it.
* **The rule was checked mechanically**: a grep for `<?php echo $var` not wrapped
  in `e()`, `url()`, `asset()`, `image_url()`, `money()`, `nice_date()`, `plural()`
  or `is_current()` returns only ternaries that emit fixed class strings such as
  `' active'`.
* **Stored text is plain.** Descriptions, notes and messages are stored and printed
  as text; the few places that need line breaks use `white-space: pre-line`, never
  `innerHTML` or `{!! !!}`.
* **Nothing is printed unescaped into an attribute.** `e()` is used inside
  attributes too, and `ENT_QUOTES` covers both kinds of quote.

## 2. CSRF

* One token per session, 64 hex characters, `Csrf::token()`; forms carry
  `Csrf::field()`, AJAX sends `X-CSRF-Token`.
* **Every file that reads `$_POST` calls `Csrf::requireOrRedirect()` before it reads
  anything** — 13 files, checked by a grep recorded in `PROGRESS.md`.
* Sign-out is a GET, and it still requires the token, so an `<img src>` cannot sign
  a visitor out.
* `Csrf::rotate()` runs on sign-in and after a password change, so a token from
  before the privilege change stops working.
* The smoke test proves a token-less admin POST changes nothing.

## 3. SQL injection

* **No query is built by concatenating a value.** Every statement is a prepared
  statement with bound parameters; the `WHERE`/`ORDER BY` fragments that *are*
  concatenated come from fixed arrays (`self::SORTS`, the allowed filters), never
  from the request.
* `LIKE` search binds `:q`; `LIMIT`/`OFFSET` are bound as integers.
* A grep for `" . $` in SQL strings returns nothing.

## 4. Authentication and sessions

| Concern | Implementation |
| --- | --- |
| Password storage | `password_hash()` (bcrypt by default), verified with `password_verify()`; the hash is upgraded on next login if PHP's default cost changes |
| Brute force | `login_attempts` counts failures per **email + IP**; 5 failures in 15 minutes refuse further attempts until the window passes; success clears the rows |
| User enumeration | the same message for "no such account" and "wrong password" |
| Session fixation | `session_regenerate_id(true)` on sign-in and on password change |
| Cookie flags | `HttpOnly`, `SameSite=Lax`, `secure` from `config['session_secure']` — set to `true` behind HTTPS |
| Privilege | `Auth::requireAdmin()` is the first statement of every file in `public/admin/`; a signed-in non-user-admin gets a 403 page |
| Elevation by form | `register.php` never reads a role from the request; the only way to become an admin is `bin/create-admin.php` on the server |
| Registration | an existing email is refused with a message; the password rules are length + a letter + a digit |

## 5. Authorisation (IDOR)

* Every booking query carries `user_id`: `findForUser()`, `forUser()`,
  `cancelByOwner()`.
* Every wishlist query carries `user_id`; the table's primary key is
  `(user_id, tour_id)`.
* `cancelByOwner()` and `setStatus()` put the current status in the `WHERE` clause,
  so a replayed request changes nothing and returns `false`.
* An administrator's booking list is not scoped by user — that is the point of it —
  and it is behind `requireAdmin()`.

## 6. Uploads

`src/Upload.php` is the only writer of `public/uploads/`.

1. the upload must be a real upload (`is_uploaded_file`), with no PHP error code;
2. it must be under `max_upload` (1.5 MB by default);
3. **the type is read from the file with finfo** — the browser's `type`, the
   filename and the extension are all ignored;
4. `getimagesize()` must find real dimensions;
5. the name written to disk is 20 random hex characters, with an extension chosen
   from the whitelist in `config.php`;
6. the destination is checked with `realpath()` before the move.

`public/uploads/.htaccess` denies execution of `.php`, `.phtml`, `.phar`, `.cgi`,
`.pl`, `.py`, `.sh` and turns the PHP engine off for older Apache. **A rejected file
aborts the save** rather than half-writing the rest of the form.

The tests feed it a real PNG, a real JPEG, PHP code named `.png`, a text file, an
empty file and an oversized file.

## 7. Response headers

Sent from `src/Security.php` before any page output:

```
X-Content-Type-Options: nosniff
X-Frame-Options: DENY
Referrer-Policy: strict-origin-when-cross-origin
Permissions-Policy: geolocation=(), microphone=(), camera=(), payment=()
Cross-Origin-Opener-Policy: same-origin
Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-…';
  style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self';
  connect-src 'self'; form-action 'self'; frame-ancestors 'none';
  base-uri 'self'; object-src 'none'
Strict-Transport-Security: …     ← only when the request is HTTPS
```

* `X-Powered-By` is removed, so the PHP version is not advertised.
* The CSP is strict for scripts: **no `'unsafe-inline'`**. The single inline script
  (the theme snippet that must run before first paint) carries a per-request nonce.
  There are no inline `on*` handlers anywhere — the three confirmation dialogs use
  `data-confirm` and a delegated listener.
* `style-src` does allow `'unsafe-inline'`, because Bootstrap's collapse/fade and a
  handful of `style="…"` attributes need it. Inline styles cannot execute code, and
  this exception is written down rather than hidden.
* No third-party origin is allowed: everything, including the fonts, is served from
  this site.

## 8. Errors, secrets and files

* `display_errors` is on only when `config['debug']` is true; the default example
  config has it off. Errors are logged, never printed.
* `config.php` is ignored by git; `config.example.php` contains no secrets, keys or
  credentials. No committed file contains a password (the test accounts are created
  by the tests at run time).
* Directory listing is off (`.htaccess`, and `php -S` never lists).
* The document root is `public/`; `src/`, `database/`, `tests/`, `bin/` and `docs/`
  are outside it. The root `.htaccess` refuses them for a host that points at the
  wrong directory.
* `shell_exec` appears exactly twice, both in `bin/create-admin.php`, both
  hard-coded `stty` calls to hide the password prompt. The script refuses to run
  under a web server.

## 9. Known gaps — what a real deployment would still need

Written down because this is the section that gets skipped.

1. **No CSRF protection for header-less clients is impossible to add, but
   `SameSite=Lax` plus a token is the whole defence.** There is no double-submit
   cookie fallback and no `Origin` check.
2. **No password reset, no email verification, no 2FA.** There is no mailer, so
   "forgot password" would be a lie. A real site needs all three.
3. **No account lockout at the IP level** — the 5-per-15-minutes limit is per
   email+IP, so an attacker with many IPs is only slowed down.
4. **SQLite under concurrency.** Fine for a demo; a real booking system wants a
   server database with row locks and transactions around availability checks.
   **There is no availability/inventory check at all**: two people can book the same
   twelve seats.
5. **No audit trail.** Status changes are not recorded with who made them.
6. **No rate limit on the contact form or the booking endpoint**, only on sign-in.
7. **No backup, no monitoring, no alerting.** Nothing watches for a failed cron or a
   growing `login_attempts` table.
8. **HTTPS is assumed, not enforced** in the repository: `session_secure` is `false`
   in the example config because the development server is plain HTTP. Set it to
   `true` and terminate TLS at the web server.
9. **No security contact or disclosure policy** in the repository — a real project
   would have `SECURITY.md`.
10. **The Apache `.htaccess` rules are not exercised by the tests**, because the
    tests use `php -S`, which ignores them.
