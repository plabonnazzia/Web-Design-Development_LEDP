# Decisions

Why the project is the way it is. Each entry is a decision that was made
deliberately, with the alternative that was rejected and the cost of the choice.
Anything here can be argued with — that is the point of writing it down.

---

## 1. Plain PHP, no framework

**Decision.** One file per route in `public/`, classes in `src/`, `require` through
a single `bootstrap.php`. No Laravel, no Symfony, no Slim, no Composer at all.

**Why.** The capstone is about showing that the fundamentals are understood:
routing, validation, escaping, sessions, prepared statements, uploads. A framework
would hide exactly the parts worth demonstrating, and the reviewer would be reading
framework configuration rather than code.

**Cost.** No router means no route table; a new page is a new file. No ORM means SQL
is written by hand. No dependency injection means repositories are static. All three
are acceptable at this size and would become painful at ten times the size.

---

## 2. SQLite, and the schema is created whole

**Decision.** One SQLite file, created from `schema.sql` by `bin/init-db.php`. No
migration runner.

**Why.** SQLite is a single file: the project runs on a fresh clone with one
command, there is no server to install, and the database can be deleted and rebuilt
in half a second while testing.

**Cost.** SQLite writes are serialised and there is no real concurrent-write story.
The schema is created once and never altered, so changing a column later would mean
editing `schema.sql` and living with `--fresh`. A production project needs a server
database and migrations; `DATABASE.md` says which four places would have to change.

---

## 3. jQuery, vendored, and Bootstrap

**Decision.** Bootstrap 5.3.3, Bootstrap Icons 1.11.3 and jQuery 3.7.1 are copied
into `public/assets/vendor/` with their licences. No CDN, no build step, no npm at
runtime.

**Why.** A demo that needs a network to look right is a demo that looks broken on
the reviewer's train. Vendoring also means the site works offline and cannot break
because a CDN changed a version. jQuery is here because the assignment asked for it
and because Bootstrap's JS needs it anyway.

**Cost.** 1.7 MB in the repository, and upgrades are manual (the README in
`public/assets/vendor/` explains the exact procedure).

---

## 4. A hand-written validator instead of a library

**Decision.** `src/Validator.php` with rule strings — `'required|min:2|max:120|no_html'`
— that collects every error at once.

**Why.** Validation is one of the things the project exists to demonstrate, and the
rule set needed is small and specific: Bangladeshi phone numbers, "tomorrow or
later" dates, guest bounds. Writing it means the error messages are consistent and
the behaviour is testable without a web server. `min`/`max` are length-only on
purpose, and numbers use `gte`/`lte`, so a rule means the same thing whatever the
field holds.

**Cost.** It is not as complete as a library: no conditional rules, no custom
messages per field, no nested arrays. Nothing in the project needed them.

---

## 5. Prices are never trusted from the browser

**Decision.** The booking form posts a tour id, a guest count and the traveller's
details. It does not post a price. `BookingFlow::create()` re-reads the tour,
re-runs `Pricing::quote()` and stores that total.

**Why.** It is the single most common bug in a booking form, and demonstrating that
you can avoid it is worth more than any feature. `tests/run.php` posts
`unit_price=1, total_price=2` and asserts the stored total is still the real one.

**Cost.** The server does one extra query per booking. Nothing of value.

---

## 6. A booking is always `pending`, and there is no payment

**Decision.** No payment gateway, no card form, no `paid` status, no invoice. The
interface says "no payment is taken" wherever money appears.

**Why.** A fake payment step teaches nothing and invites a reviewer to wonder what
is being simulated. Skipping it means the state machine stays small and honest:
`pending → confirmed | cancelled`, with `cancelled` terminal.

**Cost.** The project cannot show a payment integration. It can show that it knows
where one would go, which is what `PROGRESS.md` and this file are for.

---

## 7. No email anywhere

**Decision.** No signup confirmation, no booking confirmation, no password reset,
no contact-form notification. Messages are stored and read in the admin panel.

**Why.** Sending mail needs a mailer, credentials, a queue and a domain with SPF and
DKIM. Half of that would be a stub that silently drops mail — worse than not having
it. The form says the message is stored, and the admin panel proves it was.

**Cost.** No password reset flow, which is the one real gap. `docs/security.md`
lists it.

---

## 8. Sample data is a flag in the database, not a footnote in the README

**Decision.** `tours.is_sample` defaults to 1, draws a badge on the card and the
detail page, and the admin form keeps it ticked.

**Why.** A learning project that shows invented tours, invented prices and invented
reviews is one screenshot away from being mistaken for a product. Making the flag
part of the data means the interface tells the truth on every page, not just where
the author remembered to write a disclaimer.

**Cost.** One column, one badge, and a checkbox an administrator could untick
deliberately.

---

## 9. The sign-in wall remembers the booking

**Decision.** A visitor who submits the booking form signed-out gets the request
stashed in the session; `login.php`/`register.php` finish it with
`BookingFlow::resumeAfterAuth()` and then clear the stash.

**Why.** Losing a filled-in form at the login page is the most annoying thing a
booking site can do. The stash is validated again on the way out, and cleared, so a
refresh cannot create a second booking.

**Cost.** A small amount of session state, and one more path to test — which is
tested, twice.

---

## 10. JSON columns for highlights and itinerary

**Decision.** `tours.highlights` and `tours.itinerary` hold JSON arrays rather than
rows in a second table.

**Why.** Both are ordered lists that are always read whole with the tour. A join
table for an ordered list of strings buys nothing here. The admin form edits them as
text (`Day 1 | Title | Body`) through two helpers, so nobody types JSON.

**Cost.** No query can filter on a highlight, and a malformed value would be a
rendering problem rather than a database error. `json_list()` fails safe by
returning an empty array.

---

## 11. Uploads are files on disk, and the type is read from the file

**Decision.** `src/Upload.php` stores images under `public/uploads/tours/` with a
random name. The MIME type comes from `finfo`, never from the browser, and the
extension comes from a whitelist in `config.php`.

**Why.** The alternative — trusting `$_FILES['type']` or the extension — is the
classic way an upload becomes a shell. `public/uploads/.htaccess` refuses to execute
anything in that directory as a second layer, because a single mistake in one class
should not be enough.

**Cost.** No resizing, no cropping, no thumbnails: uploads are stored as they
arrive, inside a 1.5 MB limit.

---

## 12. A strict Content-Security-Policy, with a nonce

**Decision.** `script-src 'self' 'nonce-…'` with no `'unsafe-inline'`, and the
inline `on*` handlers replaced with `data-confirm` plus one delegated listener.

**Why.** A CSP with `'unsafe-inline'` stops nothing. Making it strict meant fixing
the three `onsubmit="return confirm(…)"` attributes, which is also better markup:
the confirmation lives in one place in `app.js` rather than in three templates.

**Cost.** `style-src` still allows `'unsafe-inline'` for Bootstrap's inline styles —
a documented exception. Without JavaScript the confirmation dialog does not appear;
the form still submits.

---

## 13. Tests that do not need a browser, and no claims about looks

**Decision.** `tests/run.php` (in-memory SQLite), `tests/smoke.sh` (curl against
`php -S`) and `tests/a11y-check.php` (structural checks on rendered HTML). No
screenshots, no Lighthouse numbers, no "looks good" claims.

**Why.** The environment this was written in has no browser. The honest options were
to leave the visual layer unverified and say so, or to invent numbers. The
`README`, `screenshots/README.md` and `PROGRESS.md` all say the same thing, and
`screenshots/README.md` explains how to take the screenshots that are missing.

**Cost.** A reviewer cannot see the site without running it. That is the one thing
this project cannot do for them.

---

## 14. A Bangla-only title gets `tour-<hash>`, not a transliteration

**Decision.** `slugify()` keeps ASCII letters, digits and hyphens. If nothing
survives — a title written entirely in Bangla — the slug falls back to
`tour-` plus eight hexadecimal characters, and the admin can type a slug by hand.

**Why.** Transliterating Bangla to Latin is a real problem with no correct
automatic answer, and a wrong romanisation is worse than an ugly-but-stable URL.
The admin form shows the slug field for exactly this reason.

**Cost.** An all-Bangla title gets a URL that says nothing. The tour is still
reachable, and the slug can be corrected in one place.
