# Project 02 — Swad Restaurant (theme `swad` + plugin `swad-core`)

> **Scenario — demo, no real client.** A fictional restaurant in Chattogram:
> a menu to publish, opening hours that must be right in the restaurant's own
> timezone, and tables to book without two guests taking the last seat. Every
> dish, price, phone number and booking on this site is invented. All phone
> numbers are `01XXXXXXXXX`, all email is `@example.com`.

---

## 1. What this is

| Part | Slug | Contains |
| --- | --- | --- |
| Theme | `swad` | 15 templates, editorial menu layout, **no CSS framework**, 3 block patterns, 5 Customizer settings, 4 widget areas, 3 menus |
| Plugin | `swad-core` | dish CPT + 2 taxonomies, meta boxes, **reservations table with live capacity**, opening hours with "open now" logic, 4 shortcodes, admin reservations screen |
| Design tokens | `README` §2 + `theme/swad/assets/css/theme.css` | warm paper palette, Fraunces/Inter type scale |

The rule from project 01 holds and is stricter here: **the plugin owns the data
and the business rules, the theme only presents it.** Delete the theme and every
booking survives. Deactivate the plugin and the theme renders a working site
with an empty menu and a notice telling you what is missing — not a fatal.

## 2. Design decisions (why it doesn't look like project 01)

| Decision | Reason |
| --- | --- |
| **No Bootstrap** | project 01 already proves framework use. This one shows the layout can be built in ~1,000 lines of hand-written CSS Grid with custom properties — a smaller download and no CDN dependency |
| Serif display face (Fraunces) + Inter body | a restaurant reads as editorial, not corporate; the serif does the work without images |
| Dotted price leaders | the one visual cliché that earns its place: it is how printed menus align prices |
| Sharp 6px radius, warm paper background | deliberately not the 12px/white/deep-blue language of the coaching centre |
| No dark mode here | dark mode is project 01's feature. Shipping the same toggle twice would be filler, not work |
| Hours as an option, not code | a client changes the closing time on a Sunday without editing PHP |

## 3. Install

```bash
cp -r theme/swad          /path/to/wp/wp-content/themes/
cp -r plugin/swad-core    /path/to/wp/wp-content/plugins/
# Appearance → Themes → activate "Swad"   (a warning tells you if the plugin is off)
# Plugins → "Swad Core" → Activate          (creates the table, seeds 6 menu sections, writes default hours)
# Settings → Permalinks → Save               (flush the /menu/ rewrite rule)
# Settings → Reading → homepage stays the blog; front-page.php takes over the site root
```

Pages the theme links to, if you want them: `menu` (the CPT archive is
`/menu/` already), `book-a-table` (put `[swad_reservation]` in it), `about`.

Requires WordPress 6.0+, PHP 8.0+.

## 4. What was actually tested

`tests/matrix2.py` — **41/41 assertions**, run twice, after importing
`demo-content/swad-demo.xml` (added in phase 8: this project had only hand-run
checks before). `tests/README.md` lists what it needs.


Runtime-tested on a **real WordPress 7.2** install (PHP 8.3 built-in server +
the official *SQLite Database Integration* drop-in, because this sandbox has no
MySQL server).

| Test | Result |
| --- | --- |
| Plugin activation | ✅ table created, 6 menu sections seeded, default hours written, rewrite rules flushed |
| Theme switch | ✅ with the plugin inactive it renders a notice, not a fatal |
| `/menu/` archive | ✅ 200, 6 section headings, 8 dishes, prices, sold-out and spice badges |
| Single dish | ✅ 200, price block, facts list, "also in this section" |
| Front page | ✅ 200 (41 KB): hero, 3 specials, menu teaser, hours table, booking form |
| 404 | ✅ real **404 status**, restaurant-specific copy |
| Search | ✅ 200 |
| Valid booking | ✅ 302 → `?swad_booking=sent&swad_code=SWD-…`, code shown on return |
| **Capacity: 12 covers booked into a 20-seat slot** | ✅ success; a second party of 12 → **refused** |
| **Capacity: 4 + 4 fills the slot exactly** | ✅ both accepted, then a party of **1 → refused with `?swad_errors=capacity`** |
| Different slot unaffected | ✅ 18:00 still had 18 covers left |
| Covers per slot in admin | ✅ `19:30 → 20 of 20`, `18:00 → 2 of 20` |
| Forged nonce | ✅ `?swad_errors=nonce`, nothing written |
| Bad fields (5-digit phone, party 99) | ✅ `?swad_errors=fields` |
| Past date / `2026-02-31` / +90 days | ✅ all rejected |
| Time outside service windows (16:15) | ✅ rejected |
| Junk email | ✅ rejected (and see the bug note below) |
| Honeypot filled | ✅ fake "sent" redirect, **nothing written** |
| Closed day (Thursday marked closed) | ✅ booking refused with a clear message |
| Admin: confirm / cancel / seated | ✅ status changes, notice shown, counts update |
| Admin: action link with nonce stripped | ✅ **403** "That link has expired" |
| Admin: delete while logged out | ✅ 302 → login |
| Open-now logic, 6 timestamps | ✅ see §5 — including a window that runs past midnight |
| PHP warnings/notices from theme or plugin | ✅ **none** |

**Not tested:** real MySQL (everything ran through SQLite — and §6 shows exactly
why that matters); visual rendering (no browser here, so the layout is
code-reviewed, never *seen*); Lighthouse (tables left empty on purpose); email
delivery (nothing is emailed).

## 5. The two rules that carry this project

### Opening hours, including past midnight

```
Thursday (11:30–23:00)      Sunday (12:00–22:00)
10:59 closed                11:30 closed
11:30 open                  12:00 open
22:44 open (closing-soon)   21:59 open (closing-soon)
22:49 open (closing-soon)   22:00 closed
23:00 closed
```
Simulated Friday 18:00–01:00: `17:59 closed · 19:00 open · 23:59 open ·
00:30 open · 01:00 closed`. That last group is the interesting one — see §6.

### Capacity

20 covers per 30-minute slot by default (`swad_core_slot_capacity` filter).
Pending and confirmed bookings consume seats; cancelled and seated release them.
The check runs **server-side in `swad_core_validate_booking()`**, so a form left
open all afternoon cannot oversell the room.

## 6. Bugs this testing found (and why they mattered)

**1. Capacity was never enforced — a database portability bug.**
`booking_time` was a `TIME` column. It stores `19:30:00`, and the capacity SUM
compared it to `'19:30'`. MySQL silently coerces that comparison; SQLite does
not, so `SUM()` returned 0 and *every* booking looked like the first one. Two
parties of 12 both got a table in a 20-seat slot.
Fixed by making the column `VARCHAR(5)` (a slot is a label from a fixed list,
not an arithmetic time) plus a `1.0.1` migration that normalises existing rows
with `SUBSTR()`. **This is the bug that a MySQL-only test would have shipped.**

**2. A wrong-path label came from string matching.**
The handler decided between "capacity" and "fields" by searching the error
message for the word *cover*. It guessed wrong. Replaced with an explicit
`capacity => true` flag returned by the validator.

**3. A restaurant open until 01:00 reported itself closed at 19:00.**
`is_open_now()` skipped any window where `close < open` on the current day,
so the whole evening half of a past-midnight shift was invisible. Now a wrapping
window is open for `time >= open` today and `time < close` after midnight — both
branches tested at six timestamps.

**4. Junk emails were silently discarded.**
`sanitize_email( 'not-an-email' )` returns `''`, which the old code read as "no
email given" — the guest thought their email was saved and it was not. Now the
**raw** input is validated with `is_email()` first, then sanitised.

**5. The post-action redirect dropped `post_type`**, landing the admin on
WordPress's "invalid page" screen. Fixed, and it now preserves the status and
date filters you were using.

(A sixth, self-inflicted one: an explanatory comment written *inside* the
`CREATE TABLE` string made the schema unparseable. Comments belong above the
statement.)

## 7. Security notes

Nonce + capability on every admin action (`manage_options` — bookings are
owner-level data); nonce on the public form; POST → redirect → GET everywhere so
a refresh never double-books; honeypot above the form; `$wpdb->insert()` with
explicit formats; `prepare()` on every read; `LIMIT`/`OFFSET` cast with
`absint()` because they cannot be placeholders; output escaped at the point of
output; **no booking data is ever echoed back from a query string** — the
confirmation code is read from the database by its own code, and errors are
returned as a fixed set of slugs.

Known limitation, documented rather than hidden: **no rate limiting** on the
public form, and a confirmation code is brute-forceable in principle
(~1 billion combinations, but no throttle). Add a per-IP transient if you deploy
this for real.

## 8. Accessibility notes

Skip link, one `<h1>` per page, `aria-expanded` + Escape-to-close on the mobile
menu, labels on every field (placeholders are hints, never labels), `aria-
describedby` on the phone and notes hints, `<time datetime>`, screen-reader text
for the spice dots and the "(today)" marker in the hours table, visible focus
ring on everything, `prefers-reduced-motion` honoured, and `forced-colors` rules
so the cards/borders survive Windows high-contrast mode.

**Unverified:** real screen-reader output and contrast measurements.

## 9. Lighthouse

Run it yourself (Chrome → DevTools → Lighthouse → mobile). Left blank on
purpose: an invented score is worse than an empty cell.

| Page | Performance | Accessibility | Best Practices | SEO |
| --- | --- | --- | --- | --- |
| Front page | | | | |
| `/menu/` | | | | |
| Single dish | | | | |
| Booking page | | | | |

## 10. Files

```
02-restaurant/
├── README.md
├── theme/swad/
│   ├── style.css                 (header only)
│   ├── functions.php             setup, enqueues (filemtime), fonts, notices
│   ├── header.php footer.php front-page.php index.php
│   ├── single.php single-swad_dish.php archive.php archive-swad_dish.php
│   ├── page.php search.php searchform.php 404.php sidebar.php comments.php
│   ├── template-parts/content-card.php content-dish.php content-none.php
│   ├── inc/template-tags.php inc/customizer.php inc/block-patterns.php
│   └── assets/css/theme.css editor.css  assets/js/theme.js customize-preview.js
└── plugin/swad-core/            v1.0.1
    ├── swad-core.php            activation, upgrade path, textdomain
    ├── includes/db.php          table, validation, capacity, all reads/writes
    ├── includes/hours.php       opening hours, open-now, closing-soon
    ├── includes/cpt.php         swad_dish + admin columns
    ├── includes/taxonomies.php  swad_menu_section (hierarchical), swad_diet (flat)
    ├── includes/meta-boxes.php  price, spice, available, today's special
    ├── includes/shortcodes.php  [swad_menu] [swad_special] [swad_hours] [swad_reservation]
    ├── includes/admin.php       reservations screen, day load, row actions
    └── uninstall.php            options removed, bookings kept unless opted in
```

## 11. If I kept going

1. Per-IP throttle on the booking form (the one gap above).
2. A REST route so the form can show "4 covers left" as you change the time —
   the JS comment says where it would go.
3. Email notification on `swad_core_reservation_created` (the action already
   fires; nothing is wired to it).
4. Table-plan view: seat numbers instead of a single capacity number.
