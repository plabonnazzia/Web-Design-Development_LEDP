# Features

Everything the project does, by area, with the route that does it. Anything a
reader might expect and not find is listed at the bottom under **Deliberately
absent** — the list is part of the specification, not an apology.

---

## Public pages

| Route | Method | What happens |
| --- | --- | --- |
| `/` | GET | Hero, three featured tours, the eight divisions with counts, "how it works", sample-data notice |
| `/tours.php` | GET | Tour list: `q`, `division`, `duration`, `min_price`, `max_price`, `sort`, `page`. Works with and without JavaScript |
| `/tour.php?slug=…` | GET | Gallery (carousel + modal), facts, description, highlights, itinerary accordion, related tours, live price quote, booking form. Unknown or draft slug → 404 |
| `/about.php` | GET | What the project is, and what it is not |
| `/contact.php` | GET, POST | Contact form; the message is stored and appears in the admin panel |
| `/booking.php` | GET, POST | The booking endpoint the tour form posts to. Validates, then either stores the request or asks the visitor to sign in |
| `/404.php` | any | The custom 404, with a real 404 status |
| `/robots.txt` | GET | Crawler rules — no `/admin/`, no `/api/`, no account pages |

**Search and filters.** The list page and `api/search.php` share one repository
method, so the AJAX result and the server-rendered result can never disagree. The
filters submit as a normal GET form; with JavaScript the same form debounces,
aborts the previous request and rewrites the URL with `replaceState`.

**Live price quote.** Changing the guest count asks `api/booking-quote.php` for the
total. The number shown is the server's; multiplying in the browser is instant
feedback only and the page says which is which.

**Sample data.** Every card and detail page carries a badge while
`tours.is_sample = 1`. The seed sets it on all eleven tours, and the admin form
keeps it ticked unless an administrator unties it deliberately.

## Accounts

| Route | Method | What happens |
| --- | --- | --- |
| `/register.php` | GET, POST | Name, email, phone, password (8+ characters, letter and number). Role is forced to `user`; the account is signed in immediately |
| `/login.php` | GET, POST | `Auth::attempt()`: 5 failures per email+IP in 15 minutes, then a lock-out message. Returns the visitor to a safe `intended` path |
| `/logout.php` | GET with token | Sign-out requires a CSRF token even though it is a GET |
| `/account.php` | GET, POST | Two actions, `profile` and `password`, each with its own token. Email is read-only by design |
| `/my-bookings.php` | GET, POST | Your requests with status badges; `cancel` for a pending one |
| `/wishlist.php` | GET, POST | Saved tours; the same heart that works over AJAX has a no-JavaScript fallback |

**The booking wall.** A visitor who fills in the booking form without an account is
not sent away empty-handed: the validated request is stashed in the session,
`/login.php` or `/register.php` finishes it (`BookingFlow::resumeAfterAuth()`), and
the stash is cleared so a refresh cannot create a second booking.

**Cancelling.** Only your own pending request, only once. The status lives in the
`WHERE` clause of the `UPDATE`, so a second click returns `false` and the page says
so, rather than corrupting anything.

## JSON endpoints

| Route | Method | Contract |
| --- | --- | --- |
| `/api/search.php` | GET | `{ok,total,page,pages,per_page,empty,html}` — `html` is the same grid partial the server renders |
| `/api/booking-quote.php` | POST, token | `{ok,unit_price,guests,total,total_display,per_person}`; 419 without a token, 422 outside 1–12 guests, 404 unknown tour |
| `/api/wishlist.php` | POST, token | `{ok,in_wishlist,count,label}`; 401 signed out (`needs_login`), 419 bad token, 422 bad tour, 405 not a POST |

All three answer with `Cache-Control: no-store` and a JSON content type.

## Administration — `/admin/`

Every file here starts with `Auth::requireAdmin()`; a signed-in non-admin gets a
403 page, a signed-out visitor is sent to the sign-in page.

| Route | What it does |
| --- | --- |
| `/admin/index.php` | Dashboard: published/draft counts, booking counts by status, pending value, unread messages, accounts, the six latest requests, the five latest messages |
| `/admin/tours.php` | All tours with status, price, division, request count, updated date. Publish / unpublish / delete, each a POST with a token. Delete is refused while requests exist and the row explains why |
| `/admin/tour-edit.php` | Create or edit: title, slug (auto-made and made unique), division, price, days/nights, max guests, summary, description, highlights, itinerary, main image + alt text, featured, sample, status. Gallery upload (several at once) and per-image removal |
| `/admin/bookings.php` | Requests, filterable by status, with confirm and cancel. Cancelled is final and the page says so instead of offering the button |
| `/admin/messages.php` | Contact messages with read / unread / archive |

**Upload rules**, applied by `src/Upload.php`: a real upload, under `max_upload`,
MIME read with finfo (never the filename or the extension the browser claims),
`getimagesize()` must find real dimensions, and the stored name is 20 random hex
characters with an extension this project chose. A rejected file aborts the save
rather than half-writing the rest of the form.

## Deliberately absent

These are decisions, not omissions discovered too late. Each is recorded with its
reasoning in `docs/decisions.md`.

* **No payment.** No gateway, no card form, no `paid` status, no invoice. The
  interface says "no payment is taken" wherever money is mentioned.
* **No email.** No signup confirmation, no booking confirmation, no password reset,
  no contact-form notification. Messages are stored and read in the admin panel.
* **No real data.** Every tour, image, price and story is invented. There are no
  customers, reviews, ratings, testimonials, certificates or client logos anywhere
  in the repository.
* **No user management screen.** Accounts are created by `register.php`; roles are
  changed only by `bin/create-admin.php`.
* **No image resizing or cropping.** Uploads are stored as they arrive, inside the
  size limit.
* **No i18n.** The interface is English. Bangla titles in a slug fall back to
  `tour-<hash>` rather than pretending to transliterate.
* **No REST/GraphQL API.** The three JSON endpoints exist for the three places the
  interface needs them, and are not a public API.
* **No screenshots, Lighthouse scores or Core Web Vitals.** There is no browser in
  the environment this was built in; see `screenshots/README.md`.
