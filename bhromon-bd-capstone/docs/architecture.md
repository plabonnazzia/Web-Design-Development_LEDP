# Architecture

Plain PHP, one entry point per route, no framework. This document is the map: how a
request travels, what each layer is allowed to know, and where the decisions live.

---

## The shape of a request

```
browser
  │
  ├─ public/tours.php ──────────────► src/bootstrap.php
  │                                     ├─ config.php
  │                                     ├─ error policy (display_errors off unless debug)
  │                                     ├─ session (HttpOnly, SameSite=Lax, secure per config)
  │                                     ├─ Security::send()  ← headers before any output
  │                                     ├─ Database::connect()
  │                                     └─ require the classes and helpers
  │
  ├─ the route does the work
  │     Csrf::requireOrRedirect()  →  Validator::make()  →  Repository / Flow  →  redirect
  │
  └─ render_page( 'pages/tours', $data, 'Tours', '…' )
        ├─ partials/header.php   (<html>, <head>, skip link, nav, flash messages)
        ├─ partials/pages/tours.php  (the view; may include tour-grid → tour-card)
        └─ partials/footer.php
```

Nothing outside `public/` is web-reachable, and `public/` holds no classes: every
file there is a route. The application lives in `src/` and is only ever loaded by
`bootstrap.php`.

## The layers, and what each one may do

| Layer | Files | Allowed to | Never does |
| --- | --- | --- | --- |
| Route controller | `public/*.php`, `public/admin/*.php`, `public/api/*.php` | read the request, check CSRF, validate, call one repository, redirect or render | SQL, HTML beyond passing data to a view |
| Flow | `src/BookingFlow.php` | co-ordinate several repositories for one meaningful action | render, read `$_POST` directly |
| Repository | `src/*Repository.php` | SQL with bound parameters, return arrays | echo, redirect, session, validation messages |
| Domain | `src/Pricing.php`, `src/Validator.php`, `src/Slug`/helpers | pure computation | touch the database |
| Infrastructure | `src/Database.php`, `src/Session`/`Csrf`, `src/Security.php`, `src/Upload.php` | one concern each | know about tours or bookings |
| View | `src/partials/**` | escape and print what it is given | query, decide policy, mutate |

The rule that keeps this honest: **a repository never trusts a caller's number.**
`BookingFlow::create()` does not accept a price at all — it reads the tour, runs
`Pricing::quote()`, and writes that. The form's total is decoration.

## The classes

| Class | Responsibility |
| --- | --- |
| `Database` | one PDO handle per request; `splitStatements()` and `runSqlFile()` for the schema/seed; `usePdo()` for tests |
| `Validator` | rule strings (`required\|min:2\|max:120\|no_html`), collect every error at once, `validated()` returns only what passed |
| `Csrf` | one token per session, `field()` for forms, `check()` / `checkRequest()` for AJAX, `rotate()` after sign-in |
| `Auth` | `attempt()` (rate limit, `password_verify`, session regeneration), `register()`, `logout()`, `requireLogin()`, `requireAdmin()` |
| `Security` | the response headers, the CSP nonce, HSTS only over HTTPS |
| `Upload` | `inspect()` (size, finfo MIME, `getimagesize`) and `store()` (a real upload, random name, inside `uploads/`), `remove()` |
| `Pricing` | `quote()` (price × guests inside 1–12), `money()`, `parseGuests()`, the duration buckets |
| `TourRepository` | `search()` (filters, sorts, paging, one count query), lookups, gallery, and the admin writes |
| `BookingRepository` | create, list, `countsByStatus()`, `cancelByOwner()`, `setStatus()`, reference allocation |
| `BookingFlow` | validates a booking request, re-prices it from the database, stores it `pending`; `stash()`/`resumeAfterAuth()` finish a request interrupted by the sign-in wall |
| `WishlistRepository` | toggle, ids, count, tours for the wishlist page |
| `UserRepository`, `ContactRepository` | accounts and messages, plus the rate-limit rows |
| `Seo` | `robots.txt` rules and the sitemap |

Helpers in `src/helpers.php` are the ones used on every page: `e()`, `url()`,
`asset()`, `image_url()`, `money()`, `nice_date()`, `plural()`, `flash()`,
`partial()`, `render_page()`, plus the two text↔JSON pairs for highlights and
itinerary.

## Rendering

There is no template engine. A view is a PHP file that receives an array through
`partial()`, which extracts the keys it is given:

```php
render_page(
    'pages/tour',
    array( 'tour' => $tour, 'gallery' => $gallery, 'wishlist_ids' => $wishlistIds ),
    'Sundarbans Mangrove Cruise',
    'Two nights on the water in the largest mangrove forest on earth.'
);
```

* `render_page()` = header + view + footer.
* `render_admin_page()` = header + sidebar + view + footer, and sets `noindex`.
* `partial( 'tour-card', … )` is used by the home page, the tours page, the related
  row, the wishlist and the admin preview, so a card is identical everywhere.

Every printed value goes through `e()`. The few `echo $var` in the templates are
ternaries emitting fixed class strings — the security re-read in `PROGRESS.md`
records the grep that proves it.

## JavaScript

One file, `public/assets/js/app.js` (518 lines), a jQuery IIFE with six parts:

1. the theme toggle (the stored theme is applied by a nonce'd inline snippet before
   first paint, so dark-mode visitors never see a white flash);
2. scroll reveal via `IntersectionObserver`, skipped under
   `prefers-reduced-motion`;
3. `initTourSearch()` — 320 ms debounce, aborted in-flight requests,
   `history.replaceState` so the URL always matches the list, focus moved to the
   result count after an update;
4. `initBookingQuote()` — instant local arithmetic, then the server's number, and
   the summary says which one you are looking at;
5. `initGallery()` — modal viewer with focus return;
6. `initWishlist()` and `initConfirmations()` — the heart and the
   `data-confirm` dialogs.

Everything degrades: with JavaScript off the tours page is a normal GET form, the
booking form posts and is validated again on the server, and the gallery images are
in the page.

## Where behaviour is enforced

* **Access control** — `Auth::requireAdmin()` is the first statement of every file
  in `public/admin/`. A signed-in non-admin gets the project's 403 page.
* **Ownership** — every booking and wishlist query carries the owner's id;
  `findForUser()` returning `null` produces "That booking is not one of yours".
* **Money** — only `Pricing::quote()` and `BookingFlow` compute a total, always from
  `tours.price`.
* **Files** — `Upload` is the only writer of `public/uploads/`, and the directory's
  `.htaccess` refuses to execute anything even if that class is ever wrong.

## Testing the shape

The suites are described in `docs/testing.md`. The short version: `tests/run.php`
exercises the layers directly against an in-memory database, `tests/smoke.sh`
exercises the routes over real HTTP with curl, and `tests/a11y-check.php` checks the
markup that came out. Nothing in this repository measures how a page looks.
