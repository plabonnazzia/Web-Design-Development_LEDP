# Project 05 — Basha (theme `basha` + plugin `basha-core`)

> **Scenario — demo, no real agency.** A property desk in Chattogram: twelve
> fictional listings across six areas, a filter form whose state lives entirely in
> the URL, viewing requests that land in the WordPress admin, and an instalment
> calculator that does its arithmetic on the server.
>
> No real property, agency, agent, owner, price or address appears in this folder.
> The demo phone number is `01XXXXXXXXX` on purpose.

---

## 1. What this is

| Part | Slug | Contains |
| --- | --- | --- |
| Theme | `basha` | 19 templates + 5 template parts, property cards, area shortcuts, a sticky header, 2 block patterns, 6 Customizer settings, 3 menus, 4 widget areas, `editor.css`, a `.pot` |
| Plugin | `basha-core` | property CPT + **area** and **type** taxonomies, a facts meta box, **GET-based filtering** (`area`, `type`, `purpose`, `min_price`, `max_price`, `beds`, `sort`), three shortcodes, **viewing requests as a private CPT**, an admin inbox with a "mark handled" action, property columns, a dashboard widget |
| Distinguishing idea | — | **every filter is a URL.** No AJAX, no REST, no JavaScript required: `/properties/?area=khulshi&purpose=rent&sort=price-asc` is a page you can bookmark, share, and read in the address bar. |

```
projects/05-real-estate/
├── README.md
├── demo-content/demo-content.xml   ← WXR: 6 areas, 4 types, 12 listings, 3 notes, 2 pages
├── theme/basha/
├── plugin/basha-core/
└── tests/matrix5.py                ← the 51-assertion harness
```

## 2. How the filtering works

```
search form (GET)                  basha_core_read_filters()          WP_Query
─────────────────────────────      ────────────────────────────       ─────────────────────
?area=khulshi                      sanitize_title + term_exists  ─┐
&type=apartment                    sanitize_title + term_exists   ├─► tax_query  (AND)
&purpose=rent                      in_array(['sale','rent'])      ├─► meta_query (_basha_purpose)
&min_price=2000000                 absint, and swapped if         ├─► meta_query NUMERIC >=
&max_price=9000000                 someone typed them backwards   ├─► meta_query NUMERIC <=
&beds=3                            absint, capped at 20           ├─► meta_query NUMERIC >=
&sort=price-asc                    must be a known key            └─► orderby meta_value_num
```

Three rules hold the whole thing together:

1. **Nothing from `$_GET` reaches the query unfiltered.** An unknown area is
   dropped, an unknown sort key falls back to `newest`, `beds` is capped, and a
   reversed price range is *swapped* rather than treated as "no results".
2. **`type => 'NUMERIC'` on every price and bedroom comparison.** Without it,
   SQLite (and MySQL on a VARCHAR cast) compares `"12000000"` with `"9000000"` as
   text and 12 comes before 9. This is the single most important line in
   `includes/query.php`.
3. **The main archive query is filtered too.** The shortcode and the archive share
   `basha_core_query_args()`, and `pre_get_posts` feeds the same filter set into
   the archive's main query — merging `tax_query` with `AND` when a taxonomy
   archive already has one. (The first version forgot this; see bug 1 below.)

Nine properties per page on the archive, so `/properties/page/2/` is meaningful.

## 3. Install

Requires WordPress 6.5+ and PHP 8.0+ (tested on WP 7.2 / PHP 8.3).

```bash
cp -r theme/basha       /path/to/wp/wp-content/themes/
cp -r plugin/basha-core /path/to/wp/wp-content/plugins/
```

1. **Appearance → Themes →** activate **Basha** (notice while the plugin is off;
   the pages still render).
2. **Plugins → Basha Core →** activate — creates nothing in the database, seeds six
   areas and four property types, and flushes `/properties/`.
3. **Settings → Permalinks →** Save.
4. **Property → Add property.** The "Property facts" box holds price, size, beds,
   baths, floor, address, year, service charge and the featured flag.
5. **Appearance → Customize → Agency details** for the phone (keep the placeholder),
   address, hours, hero copy and the notice above the listings.
6. Optional: **Tools → Import → WordPress** → `demo-content/demo-content.xml`.

Pages worth creating: `calculator` (`[basha_calculator]`), `about`
(`[basha_search]`). No static front page is needed — `front-page.php` builds the
home page from the Customizer, the listings and the two shortcodes.

**Demo admin credentials are not in this repo.**

## 4. What was actually tested

Runtime-tested on **WordPress 7.2** with the **PHP 8.3 built-in server** and the
**SQLite database drop-in**; no MySQL server is available here. The site's content
came from `demo-content/demo-content.xml` through the real WordPress Importer
plugin (0.9.4), so the numbers below are numbers about the shipped demo content.

### 4.1 Filtering (`/properties/`)

| Test | Result |
| --- | --- |
| Page 1 / page 2 | ✅ 9 cards / 3 cards |
| `?area=khulshi` | ✅ 3 |
| `?area=khulshi&purpose=rent` | ✅ 1 |
| `?type=apartment` | ✅ 5 |
| `?type=apartment&beds=3` | ✅ 2 |
| `?purpose=rent` | ✅ 4 |
| `?purpose=sale&min_price=20000000` | ✅ 3 |
| `?purpose=sale&max_price=5000000` | ✅ 2 |
| `?min_price=30000000&max_price=10000000` | ✅ swapped → 3 (same as 10M–30M) |
| `?area=atlantis` | ✅ unknown area dropped → 9 |
| `?sort=drop-table` | ✅ unknown sort ignored → 9, newest first |
| `?sort=price-asc` / `?sort=price-desc` | ✅ ৳18,000/mo first / ৳3.80 crore first |
| price sort with no purpose chosen | ✅ a hint appears: rents and sale prices are in one list |
| `/area/khulshi/` and `/type/apartment/` | ✅ 3 and 5 cards |
| `/properties/page/2/` | ✅ 3 cards, pagination correct |

### 4.2 Viewing requests

| Test | Result |
| --- | --- |
| Valid request | ✅ 302 → `?basha_viewing=sent#viewing`, one `basha_viewing` post created (status `private`) |
| Stored fields | ✅ name, phone, date, slot, "handled" flag, property title all round-trip |
| Missing name | ✅ `?basha_errors=fields` |
| Phone `123` | ✅ refused (10–15 digits required after stripping punctuation) |
| A Friday | ✅ refused — the demo office is shut |
| A date 30 days out | ✅ refused — the window is 21 days |
| Forged nonce | ✅ `?basha_viewing=error`, nothing stored |
| Honeypot filled | ✅ fake success, **nothing stored** |
| Inbox lists the request | ✅ name, phone (`tel:` link), preferred slot, handled state |
| "Add New" for viewing requests | ✅ absent — `create_posts => do_not_allow` |
| "Mark handled" row action | ✅ flag set to `1`, notice shown, redirect keeps `post_type` |
| Row action without its nonce | ✅ **403** |
| Dashboard widget | ✅ present, lists the newest five |

### 4.3 Calculator (server-side arithmetic)

| Test | Result |
| --- | --- |
| ৳8,000,000 / 20% down / 15 years / 9% | ✅ monthly **৳64,913**, total **৳13,284,340** — matches an independent calculation |
| Price per sq ft for ৳8,000,000 / 1,200 sq ft | ✅ ৳6,666.67 |
| No price | ✅ "Enter a price to calculate" |
| Down payment 200%, term 99 years | ✅ clamped to 90% and 30 years, and the maths still matches |
| Works without JavaScript | ✅ it is a plain GET form; there is no JS in this project's calculator |

### 4.4 Theme and integration

| Test | Result |
| --- | --- |
| Front page | ✅ 200: hero + search panel, 4 featured cards, 6 area links with counts, 6 latest cards, calculator band, 2 notes |
| Single property | ✅ facts `<dl>`, price per sq ft, viewing form, calculator, 2 "also in this area" cards |
| 404 | ✅ real 404 status |
| `?s=service` | ✅ 200 with a pointer to the property filters |
| Search form, sidebar, comments templates | ✅ load without notices |
| `basha_core_save_meta()` — valid nonce | ✅ all nine fields written, `<script>` in the address stripped |
| `basha_core_save_meta()` — bad nonce | ✅ nothing changes |
| `basha_core_save_meta()` — junk purpose `../etc/passwd` | ✅ falls back to `sale` |
| `basha_core_save_meta()` — price `-500` | ✅ stored as `0`, not `500` |
| Reference left empty | ✅ generated as `BSH-XXXX` |
| `basha_core_format_price()` | ✅ ৳3.80 crore / ৳28 lakh / ৳85,000 / month / "Price on request" |
| `basha_core_loan_math()` — 100% down, and 0% interest | ✅ no division by zero, no NaN |
| Admin property columns | ✅ price, beds/baths/size, reference |
| Sortable price column | ✅ asc: ৳18,000 … ৳28 lakh; desc: ৳3.80 crore … (numeric, not alphabetical) |
| Plugin deactivated | ✅ `/`, `/calculator/`, `/about/` still 200; `/properties/` → **404** |
| Block patterns | ✅ `basha/filtered-grid`, `basha/calculator-page` |
| `.pot` | ✅ 116 theme strings, 115 plugin strings |
| WXR import | ✅ 12 properties, 6 areas, 4 types, meta intact, 0 failures, no duplicate terms |
| PHP warnings / notices from theme or plugin | ✅ **none** |

### 4.5 Not tested — the honest part

| Not tested | Why |
| --- | --- |
| Real MySQL / MariaDB | only the SQLite drop-in exists here. `meta_query` with `NUMERIC` is written for both, but has only run on SQLite. |
| Visual design, responsive breakpoints, hover/focus appearance | no GUI browser in this environment. No pixel was looked at. |
| The mobile nav (`assets/js/theme.js`) | `node --check` proves it parses. It has **not** been clicked in a browser. Everything else on the site works without it. |
| Lighthouse / Core Web Vitals / a11y scores | would be invented; the tables stay blank on purpose. |
| Email or SMS notification of a viewing request | nothing is sent. `basha_core_viewing_created` is the hook. |
| Concurrency | no simultaneous requests were fired at this project (project 04 has the race test, because it has the UNIQUE key). |
| Uninstall data deletion | `uninstall.php` was written and linted but **not executed**. |
| Load beyond a single user, and WordPress Importer versions other than 0.9.4 | — |

## 5. Bugs this testing found (and fixed)

**1. The filters did nothing on the archive.** `/properties/?area=khulshi` returned
all twelve properties. The shortcode built a filtered `WP_Query`, but the archive
template uses the *main* query, which never saw `$_GET`. Fixed with
`pre_get_posts` → `basha_core_query_args()`, merging an existing taxonomy
`tax_query` with `AND` instead of overwriting it. This is the bug that justified
writing the filter tests first.

**2. A price sort compared rents with sale prices.** `?sort=price-asc` put the
৳18,000/month studio above a ৳3.80 crore duplex and said nothing about it. The
sort is mechanically correct, so instead of hiding it the archive now prints a
notice: *"You are sorting sale prices and monthly rents in one list."*

**3. Duplicate `id="property-116"` on the home page.** A featured listing also
appears in "Just listed", so the card's id attribute appeared twice — invalid HTML,
caught by `html-validate`'s `no-dup-id`. The id is gone; the card links to the
permalink and nothing needs to anchor to it.

**4. `৳28.0 lakh`.** `number_format_i18n( $lakh, ( floor( $lakh ) === $lakh ) ? 0 : 1 )`
is always false: `floor()` returns a float and `===` compares types. Prices now use
a tolerance check, so 28 prints as `28 lakh` and 28.5 as `28.5 lakh`.

**5. A negative price became a positive one.** `absint( '-500' )` is `500`. The meta
box now clamps with `max( 0, (int) $raw )`, so a typo cannot invent a price.

**6. The calculator posted `calc_price` twice.** A hidden field carried the old price
while the visible field carried the new one, so the request had two values and
which one PHP kept was an accident of ordering. Removed before testing — found by
reading the markup back rather than by a test.

**7. `grid template-columns` (with a space) in the stylesheet.** One broken
declaration, invisible in review, caught by the brace-and-typo sweep after writing
`theme.css`. The calculator's three-input row had been collapsing to one column.

**8. Nine per page in one place and ten in another.** `basha_core_query_args()`
defaults to 9, but the archive used WordPress's default of 10, so "page 2" showed
different properties depending on how you arrived. `pre_get_posts` now sets 9 for
the archive and its taxonomies.

## 6. Decisions worth defending

- **GET, not AJAX.** A filter state in the URL survives a refresh, a bookmark, a
  share, and a browser with JavaScript off. It also means this project needs no
  REST route and no nonce on the read path.
- **Viewing requests are posts, not a table.** A viewing request is a short note
  with a date — exactly what the posts table is for. Project 04 needed a custom
  table because a *slot* needed a UNIQUE key; nothing here needs one. The cost is
  that viewings live in `wp_posts` with `post_status = private`, which the admin
  list handles fine.
- **`create_posts => do_not_allow`.** Viewings can only be created by the public
  form, never by hand in the admin, so the inbox has no "Add New" button and cannot
  fill with typos.
- **The calculator is PHP.** It is a form and some arithmetic. Shipping 40 KB of
  JavaScript to multiply two numbers is not a trade worth making, and a
  server-rendered result can be checked against a calculator on paper.
- **No photos in the demo content.** Nothing but fabricated placeholder blocks is
  shipped, which keeps the licence question trivial: there are no stock images to
  credit and no unattributed photographs pretending to be properties.
- **No `screenshot.png`.** Nothing here was rendered in a browser, so a screenshot
  would be a mock-up pretending to be a capture.

## 7. Licence

GPL-2.0-or-later, same as WordPress. Fraunces, Inter and Hind Siliguri are loaded
from Google Fonts at runtime and are not bundled. No stock photography ships with
this theme.
