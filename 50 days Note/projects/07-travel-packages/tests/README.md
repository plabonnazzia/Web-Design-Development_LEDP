# Project 07 test harness

`matrix7.py` is the script behind the results in `../README.md`: **133
assertions** in six sections — board and filters (A), the price engine from
outside (B), booking (C), admin (D), schema and theme (E), source checks (F).

```bash
WP_USER=admin WP_PASS='your-local-password' python3 matrix7.py
```

`WP_PASS` is required: the script exits before running anything without it, so
the admin section can never be silently skipped. `BASE` is hard-coded to
`http://127.0.0.1:8899`; change it at the top to point elsewhere.

## The second implementation

Section B does not hard-code the numbers it expects. `expected_quote()` in this
file reimplements the plugin's rules — season bands, child fare, group discount,
extras, deposit rounded up to ৳100 — in Python, including PHP's
round-half-away-from-zero, and compares the site's integers to its own. If the
rules and the test ever disagree, one of them is wrong and the run says so.

## What the run needs

* WordPress with **Ghuraghuri Core** active and the **Ghuraghuri** theme active.
* The demo content imported from `../demo-content/ghuraghuri-demo.xml` — the
  assertions count specific tours (9 published, 2 in `hill-tracts`, 7 departing
  in January 2027, one with no calendar, one draft).
* These helper endpoints copied into the WordPress root. They are scaffolding,
  they read the database directly, and they must not exist on a real site.

| Helper | Used for |
| --- | --- |
| `_purge7.php` | between runs: deletes bookings made with `@test.example` addresses, restores the two calendars the booking tests spend, restores the base price and itinerary the admin test rewrites, clears the REST cache transients |
| `_check7.php` | a tour's meta (calendar, itinerary, from-price, cache version) and a booking by reference or email, as JSON; `?touch=<slug>` saves a tour to bump the cache version |
| `_plug7.php` | `?do=off` / `?do=on` deactivates and reactivates the plugin, for the two assertions that the theme survives without it |

The rest built the demo data and are kept so the numbers can be reproduced from
nothing: `_wipe7.php`, `_seed7.php` (9 tours, a draft, a tour with no dates, 2
notes), `_setup7.php`, `_fixmenu7.php`, `_wxr7.php` (writes the WXR).

## Repeatable

Purge, assert, leave state the next run purges again. Green three times: twice
in a row against one site, and once after wiping all content and re-importing
`ghuraghuri-demo.xml` through the real WordPress importer (0 failures).

## Deliberately not tested

* Anything visual or interactive: breakpoints, the mobile menu, the live price
  preview in `assets/js/theme.js` (the REST endpoint it calls *is* tested; the
  `fetch`, debounce and DOM write are not), focus states.
* Concurrency: two bookings racing for the last seats. The code flags the loser
  with `_ghuraghuri_seat_conflict`; the race itself is not reproduced here.
* Email, payments (there are none), WP-Cron (unused), `uninstall.php`, MySQL.
