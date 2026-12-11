# Project 07 — Ghuraghuri (theme `ghuraghuri` + plugin `ghuraghuri-core`)

> **Scenario — demo, no real operator.** A small tour operator in Chattogram:
> nine fictional trips, each with a hand-kept departure calendar and a seat
> count, a quote that is computed on the server from season, group size, child
> fare and extras, a booking that lands in an admin queue, and a cached public
> REST endpoint that answers the same question.
>
> Every tour, price, departure date and seat count in this folder is invented.
> The phone number is `01XXXXXXXXX` on purpose, and no money moves anywhere.

---

## 1. What this is

| Part | Slug | Contains |
| --- | --- | --- |
| Theme | `ghuraghuri` | 13 templates, 3 template parts, a hero home page, region strip, itinerary and departure templates, 2 block patterns, 6 Customizer settings, 2 menus, 1 widget area, `editor.css`, a 60-line script, a `.pot` |
| Plugin | `ghuraghuri-core` | tour CPT + **region** and **trip-style** taxonomies, 11 package fields including two line-format repeaters, **a price engine**, **two registered booking statuses**, a booking queue with confirm/cancel, 5 shortcodes, **a cached read-only REST namespace**, `TouristTrip` JSON-LD, `uninstall.php`, a `.pot` |
| Distinguishing idea from projects 02–06 | — | **derived data computed on the server, twice.** The itinerary and the departure calendar are text fields parsed into rows on save; the price is computed from those rows on every request, on two surfaces (HTML and REST), and the booking handler recomputes it rather than trusting the browser — then checks a fingerprint of the numbers the visitor was shown. |

```
projects/07-travel-packages/
├── README.md
├── demo-content/ghuraghuri-demo.xml   ← WXR: 10 terms, 9 tours, 4 pages/posts
├── theme/ghuraghuri/                  ← 20 PHP files, 2 stylesheets, 1 script, .pot
├── plugin/ghuraghuri-core/            ← 11 PHP files, .pot
└── tests/matrix7.py                   ← the 130-assertion harness
```

How this differs from the six before it: 02 used custom tables, 03 plain CPT +
meta, 04 a UNIQUE-index slot table, 05 a CPT-only inbox with a PHP calculator,
06 two anonymous write paths and a moderation workflow. Here the work is
**parsing free text into structure, then pricing that structure** — the only
project whose central function is arithmetic with published rules, exposed on
two interfaces that must agree, with a cache and an invalidation path.

## 2. The three moving parts

```
admin types                        parser                     site uses
────────────                       ──────                     ─────────
"Day 1 | Kotka | Walk to …"   ──►  ghuraghuri_parse_itinerary ──► rows, sorted by day
"2027-01-08 | 12 | 0"         ──►  ghuraghuri_parse_departures ─► date, seats, delta
                                        │                         │
                                        └── rewritten in canonical form on save
                                                                  │
quote form (GET) ──► ghuraghuri_quote() ──────────────────────►  HTML breakdown
REST /quote      ──► ghuraghuri_quote() ──────────────────────►  JSON, cached 5 min
booking (POST)   ──► ghuraghuri_quote() ──► recomputed ───────►  booking + seats taken
```

Three rules hold it together:

1. **The parser is the source of truth, not the textarea.** A line that cannot be
   read is dropped and reported; what is saved is the canonical form, so the
   editor sees exactly what the site is using. No JS row builder, no serialised
   arrays nobody can edit by hand, and a package can be created by the importer
   or a script as easily as by a person.
2. **The browser never states a price.** The booking form posts the *selection*
   only. The handler recomputes the quote from the package, then compares an
   HMAC fingerprint of the numbers that were displayed; a mismatch means the
   price changed while the form was open and the visitor is asked to look again
   (`stale`) instead of being charged the old figure.
3. **A cached answer must be invalidated by a write.** REST quotes live in a
   transient for five minutes, keyed by the request plus a version counter that
   every `save_post_ghuraghuri_package` bumps. Errors are never cached: a
   five-minute-old 422 is a good way to confuse everybody.

## 3. The price rules, in full

| Step | Rule |
| --- | --- |
| Season | 15 Dec – 15 Jan and 1 – 15 Apr: **+15%**. 1 Jun – 31 Aug: **−10%**. Otherwise standard. |
| Unit | `round(base_price × season) + departure difference` |
| Child (3–11) | `round(unit × child_pct ÷ 100)` — 60% by default. Under 3 free. |
| Group | 7+ paying travellers: **10%** off the adult subtotal. 4–6: **5%**. Paying = adults + children. |
| Extras | Pickup ৳2,500 per booking; single supplement per single room, from the package. |
| Total | `adults×unit − discount + children×child + extras` |
| Deposit | `deposit_pct` (30%) of the total, rounded **up** to the next ৳100, never more than the total. |
| Balance | Total − deposit. |

The test harness reimplements every line of that table in Python and compares
the site's integers to its own, so a change to the rounding is a red test rather
than a silent one.

## 4. Install

Requires WordPress 6.5+ and PHP 8.0+ (tested on WP 7.2 / PHP 8.3, SQLite).

```bash
cp -r theme/ghuraghuri          /path/to/wp/wp-content/themes/
cp -r plugin/ghuraghuri-core    /path/to/wp/wp-content/plugins/
```

1. **Appearance → Themes →** activate **Ghuraghuri** (it renders without the
   plugin and says so in a notice).
2. **Plugins → Ghuraghuri Core →** activate. Seeds 5 regions and 5 trip styles,
   registers the tour and booking post types plus the two booking statuses, and
   flushes `/tours/`.
3. **Settings → Permalinks →** Save.
4. Create `home` (empty — `front-page.php` draws it), `about`, `notes` (set as
   the posts page). Set `home` as the front page.
5. **Tools → Import → WordPress →** `demo-content/ghuraghuri-demo.xml`, then set
   the front page again (the importer does not carry `page_on_front`).
6. Optional: **Appearance → Customize → Agency details** for the phone, address
   and the notice above the tour list. Keep the placeholder phone.

Shortcodes: `[ghuraghuri_tours count="9" featured="" region="" style="" columns="3"]`,
`[ghuraghuri_filters]`, `[ghuraghuri_itinerary]`, `[ghuraghuri_departures limit="8"]`,
`[ghuraghuri_includes]`, `[ghuraghuri_quote]` — the last three are already on the
single-tour template.

REST: `GET /wp-json/ghuraghuri/v1/quote?package=<id|slug>&date=YYYY-MM-DD&adults=2`
and `GET /wp-json/ghuraghuri/v1/tours`. Both are public and read-only; there is
no POST route, because a write belongs behind a nonce and `admin-post.php`.

Departure dates in the WXR are fixed. A date in the past is dropped on save, so
importing this after January 2027 leaves some calendars empty until you edit the
departures field — that is the parser working, not a bug.

## 5. What was actually tested

`tests/matrix7.py`, **133/133 assertions passing**, run three times: twice in a
row against the same site, and once after deleting every post and page and
re-importing `demo-content/ghuraghuri-demo.xml` through the real WordPress
importer (0 failures, 14 items, 10 terms). Runtime: WordPress 7.2, PHP 8.3,
SQLite, `php -S`, everything over HTTP.

### 5.1 Board and filters (25 assertions)

Archive = 9 tours, one page. A draft tour is invisible; a tour with no calendar
is listed and says so on its quote form; the Customizer notice renders.
`?region=sundarbans` = 1, `hill-tracts` = 2, `?style=cruise` = 3,
duration bands 3 / 5 / 1, `?max_price=10000` = 2, `?month=2027-01` = 7,
`?month=2027-12` = 1, two filters combined = 1, an unknown region is dropped =
9, `?q=haor` = 2. Sorting by price, price-descending, shortest and **soonest**
each put the right tour first, and a "soonest" list does not start with the tour
that has no dates. The filter select keeps its choice. No PHP notices.

### 5.2 The price engine, from outside (32 assertions)

REST and the HTML form are both checked against the Python implementation:
season band and multiplier, `unit` = 21,275 for a peak-season ৳18,500 trip,
5% and 10% group discounts, child fare 12,765, infants free but counted,
pickup ৳2,500, two single rooms ৳12,000, totals 42,550 / 96,110 / 134,032,
deposits 12,800 / 28,900 with the round-up-to-100 rule, and the monsoon
−10% stacked on a departure's own −1,200. Refused with 422: 13 travellers on a
12-seat date, above `max_group`, below `min_group`, a date that is not a
departure, zero adults, an unknown tour (404). Cache: first call `miss`, second
`hit`, and saving the tour makes the next call a `miss` again. `POST /quote` is
405. `/tours` lists all 9 with price, next date and taxonomies.

### 5.3 Booking (28 assertions)

A quoted page renders the breakdown and the booking form with a nonce and a
fingerprint; an unquoted page shows the starting price instead. A valid POST
redirects with a `GH-XXXXXX` reference, stores the booking as `pending` with the
**server's** total (96,110) and deposit, records the season and extras, and the
confirmation panel names the reference without a quote on the page. Then: five
travellers take exactly five of twelve seats; a tampered fingerprint is `stale`;
a bad nonce, a junk email, a 2-digit phone are each refused with their own
reason; the honeypot looks like success and stores nothing; asking for 11 seats
on a 10-seat date is refused **and takes no seat**; a non-departure date is
refused.

### 5.4 Admin (20 assertions)

The bookings screen lists the booking, totals pending and confirmed value,
confirm and cancel work through nonced links with a notice, and a wrong nonce
changes nothing. The bookings list has Total/deposit and Contact columns; the
tour list has Length, From, Departures and a seat count across the calendar.
The trip-facts meta box renders and saves: a shuffled itinerary comes back
day-sorted and canonical, a line with no pipe is dropped, a duplicated day is
dropped, the editor is told which lines went, and the departure calendar
survives the save.

### 5.5 Schema and theme (23 assertions)

One `TouristTrip` block per tour with BDT `offers`, a `startDate` and an
`ItemList` itinerary; a tour with no dates omits `startDate`; the archive prints
none; a draft tour's URL is a 404. Home renders the three featured tours and the
five regions, exactly one `<h1>` per page, skip link before the header, nav
toggle with `aria-expanded`, stylesheet enqueued, REST URL handed to the script,
404 returns 404, site search finds the haor trips, footer shows the placeholder
phone. Finally the claim that the theme survives the plugin being switched off
is tested rather than asserted: plugin off → home still renders with no fatal,
tour URLs are a plain 404, plugin back on.

### 5.6 Not tested — the honest part

* **Nothing visual.** No screenshot file exists in this folder: there is no GUI
  browser here. Layout, the 660px/980px grid breakpoints, the mobile menu
  opening, focus states, contrast and print styles are **unverified**.
* **The live price preview is unverified.** `assets/js/theme.js` fetches
  `/wp-json/ghuraghuri/v1/quote` and writes the total into the form. The
  endpoint is tested; the `fetch` call, the debounce and the DOM update are not.
  The form works without it — that path is tested.
* **Seat reservation is not transaction-safe.** Two simultaneous bookings can
  both pass the seat check, and the loser is flagged `_ghuraghuri_seat_conflict`
  for a human to call back. Not exercised concurrently; the fix (a UNIQUE index
  or `SELECT … FOR UPDATE`) is exactly what project 04 does.
* **No WP-Cron, no email, no payment.** There is no gateway in this demo and
  nothing is sent.
* **MySQL.** Everything ran on SQLite via the official drop-in. The
  `LIKE`-on-a-text-column month filter and the `meta_value` lexical sort on the
  calendar are the two places most likely to differ. Untested.
* **`uninstall.php` never ran**; only its guard is checked.
* **Import was into a site whose content had just been deleted**, not a
  pristine install.

## 6. Bugs this testing found (and fixed)

1. **The archive's search box filtered nothing.** `?q=haor` returned all nine
   tours: `ghuraghuri_read_filters()` read the keyword and `ghuraghuri_query_args()`
   put it in `s`, but `pre_get_posts` only merged `meta_query` and `tax_query`,
   so the main query never saw it. Exactly the bug project 05 shipped, caught
   this time by an assertion instead of by a reader.
2. **"Departs soonest" put the tour with no dates first.** The stored calendar
   is sorted text, so a lexical sort on it is a chronological sort — except that
   an empty field sorts before every date. Fixed with a `!= ''` clause, so a
   tour that has not opened its calendar cannot win a race about departures.
3. **Confirmed bookings disappeared from the bookings screen.** The confirm
   action wrote `post_status = 'confirmed'`, which is not a registered status:
   WordPress stores it and then excludes it from every query that asks for it.
   Both statuses are now registered (`ghuraghuri_confirmed`,
   `ghuraghuri_cancelled`) so they are queryable and countable.
4. **The confirmation message only appeared if you also asked for a quote.**
   The "Booking received — reference GH-…" panel lived inside the quote block,
   and the booking redirect lands on the tour page without a quote, so a
   successful booking looked like nothing happened. The flash is now its own
   function, printed above the form.
5. **A test that passed against untouched data.** The meta-box save test posted
   to `post.php` without WordPress's own `_wpnonce`, so the save was refused
   before the plugin's hook ran — and the "canonical form" assertions were
   reading the seed text, which happened to match. It only surfaced because a
   *different* assertion (departures survived the save) contradicted it.
6. **`ghuraghuri_render_quote()` read `$quote['singles']`,** which the engine did
   not return, so the fingerprint always hashed `0` for single rooms and every
   booking with a single supplement would have been refused as `stale`.

## 7. Decisions worth defending

* **Two line-format fields instead of two extra tables.** A departure is
  `date | seats | delta`; an itinerary stop is `day | title | detail`. It is not
  how you would model a booking engine at scale, and the README says so — but it
  is exact, editable without JavaScript, diffable, and it makes the parser a
  single testable function instead of a form-handling sprawl.
* **The quote is computed twice and compared, not stored and hidden.** The
  browser is told the total for display; the server recomputes it at booking
  time and refuses if the package changed underneath. Storing the number in a
  hidden field and trusting it would have been shorter and wrong.
* **REST is read-only.** A public GET that computes a quote is a cacheable
  question. Creating a booking is a state change and stays on `admin-post.php`
  with a nonce, where WordPress's own conventions already apply.
* **Cache invalidation by version counter, not by hunting keys.** Deleting
  transients by pattern needs a key registry; bumping an integer is one row and
  cannot miss.
* **Seats are taken off the calendar.** A calendar that keeps offering seats
  that have been sold is a lie. The race is documented rather than papered over.
* **The theme degrades.** Every template guards its plugin calls, so switching
  the plugin off gives a readable site with no tours rather than a white screen.

## 8. Licence

GPL-2.0-or-later, same as WordPress. Text and demo data are course material.
