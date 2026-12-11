# Project 04 — Sheba (theme `sheba` + plugin `sheba-core`)

> **Scenario — demo, no real clinic.** A six-department clinic in Chattogram that
> takes appointments online instead of by phone queue. A patient picks a doctor,
> sees only the times that are genuinely free, books one of them, and keeps a
> reference number to look the booking up later.
>
> Every doctor, department, fee, chamber hour, patient and appointment in this
> folder is invented. There is no real clinic, no real doctor, no medical advice,
> and nothing is emailed or texted by this code.

---

## 1. What this is

| Part | Slug | Contains |
| --- | --- | --- |
| Theme | `sheba` | 16 templates + 6 template parts, sticky header with a utility bar, mobile nav, 2 block patterns, 6 Customizer settings, 3 menus, 4 widget areas, `editor.css`, a `.pot` |
| Plugin | `sheba-core` | doctor CPT + department taxonomy, a chamber meta box, **an appointments table**, slot generation, a booking form, a lookup form, an appointments admin screen with a status workflow, a JSON slot feed, an uninstall that keeps patient data by default |
| Distinguishing idea | — | **the slot is the record.** A UNIQUE index on `slot_key` is what stops double-booking — not a PHP `if` |

```
projects/04-clinic-appointment/
├── README.md                     ← you are here
├── demo-content/demo-content.xml ← WXR: 6 departments, 8 doctors, 3 notes, 2 pages
├── theme/sheba/                  ← the theme
└── plugin/sheba-core/            ← the plugin
```

## 2. How the booking actually works

This is the part worth reading, because it is where the project earns its keep.

```
doctor CPT meta                    one row per appointment
┌───────────────────────┐          ┌──────────────────────────────────────┐
│ _sheba_days   0,1,2,3,4,6 │      │ id, reference (SHB-XXXXXX)           │
│ _sheba_start  09:00    │  ───►  │ doctor_id, doctor_name, department   │
│ _sheba_end    13:00    │        │ appointment_date DATE                │
│ _sheba_slot_minutes 15 │        │ appointment_time VARCHAR(5)          │
└───────────────────────┘          │ slot_key VARCHAR(64) NULL UNIQUE ◄──┐ │
                                   │ status pending|confirmed|completed  │ │
slots are generated, never stored  │        |cancelled|no_show           │ │
                                   └─────────────────────────────────────┘ │
the UNIQUE index on slot_key is the double-booking guard ────────────────────┘
```

1. **Slots are computed on the fly.** `sheba_core_slots( $doctor, $date )` walks
   from `_sheba_start` to `_sheba_end` in `_sheba_slot_minutes` steps, skips days
   the doctor does not sit, marks slots already taken (`slot_key IS NOT NULL`),
   and marks slots inside the lead time as `past`.
2. **The slot is claimed by the insert, not by a check.** `slot_key` has the
   shape `d34-2026-12-14-09:00`. The insert either wins or hits the UNIQUE index;
   the plugin turns that DB error into `slot_taken` and the patient is asked to
   pick again. Two people clicking the same time in the same second is a database
   question, not a PHP question.
3. **Cancelling frees the slot; completing does not.** `status` moves
   `pending → confirmed → completed`; `cancel` and `no_show` set `slot_key = NULL`
   so the time goes back on sale. `completed` keeps it held, because that hour is
   spent. (NULLs are distinct in a UNIQUE index, in MySQL and SQLite alike — which
   is exactly why the column is nullable.)
4. **Limits.** Booking window 45 days ahead, minimum lead time 60 minutes,
   chamber step 10/15/20/30/45 minutes, default chamber 09:00–13:00, default
   clinic days Saturday–Thursday (Friday off).

## 3. Install

Requires WordPress 6.5+ and PHP 8.0+ (tested on WP 7.2 / PHP 8.3).

```bash
cp -r theme/sheba       /path/to/wp/wp-content/themes/
cp -r plugin/sheba-core /path/to/wp/wp-content/plugins/
```

1. **Appearance → Themes →** activate **Sheba**. The theme shows an admin notice
   while the plugin is off — the templates still render, they just have no data.
2. **Plugins → Sheba Core →** activate. Activation creates the appointments table
   and seeds six departments.
3. **Settings → Permalinks →** Save. This flushes `/doctors/` and
   `/department/{slug}/`.
4. **Doctors → Add doctor.** Set designation, fee, chamber days, start/end and
   the slot length. That is the whole configuration — there is no separate
   "working hours" screen.
5. **Appearance → Customize → Clinic details.** Phone, address, opening hours,
   emergency note, hero title and text.
6. Optional: **Tools → Import → WordPress** and import
   `demo-content/demo-content.xml` (8 doctors, 3 notes, the `appointments` page
   and an `about` page).

Pages the theme expects: `appointments` (use `[sheba_booking]` + `[sheba_lookup]`)
and `about`. No static front page is needed — `front-page.php` builds the whole
home page from the Customizer, the doctors, and the two shortcodes.

**Demo admin credentials are not in this repo.** Create your own admin user.

## 4. What was actually tested

Runtime-tested on **WordPress 7.2** with the **PHP 8.3 built-in server** and the
**SQLite database drop-in** (no MySQL server is available in this environment).
Two request-level test scripts were used — 47 assertions against a site whose
content came from `demo-content/demo-content.xml` through the real WordPress
Importer plugin.

### 4.1 Slots and the booking path

| Test | Result |
| --- | --- |
| Slot generation, doctor A (Sun–Thu+Sat, 09:00–13:00, 15 min) | ✅ 16 slots |
| Slot generation, doctor B (Sun/Tue/Thu, 10:00–14:00, 20 min) | ✅ 12 slots |
| Friday (clinic closed) | ✅ 0 slots, message shown |
| Unknown doctor id | ✅ 0 slots, no SQL error |
| Lead time 60 min | ✅ slots inside the hour are `past`; `next_free` skipped to the next open day |
| Valid booking | ✅ 302 → `?sheba_status=sent&sheba_ref=SHB-…`, row stored |
| Same slot booked twice (sequential) | ✅ second → `?sheba_errors=slot_taken` |
| Same slot booked twice (**two parallel POSTs**) | ✅ exactly one `sent`, one `slot_taken` — the UNIQUE index held |
| Junk phone (`abc`) | ✅ `?sheba_errors=fields` |
| Missing patient name | ✅ `?sheba_errors=fields` |
| `not-an-email` | ✅ `?sheba_errors=fields` (raw input checked with `is_email()` first) |
| Friday date submitted by hand | ✅ `?sheba_errors=fields` |
| 46 days ahead | ✅ `?sheba_errors=fields` |
| Honeypot filled | ✅ fake success, **nothing stored**, no reference issued |
| Forged nonce | ✅ `?sheba_errors=nonce`, nothing stored |
| Lookup with the right reference + phone | ✅ ticket with doctor, time, status |
| Lookup with the wrong phone | ✅ "No appointment matches that reference and number" |

### 4.2 Admin screen (`Clinic → Appointments`)

| Test | Result |
| --- | --- |
| Logged out | ✅ 302 → `wp-login.php` |
| Day list renders a booked row | ✅ reference, patient, doctor, time, status pill |
| Action `confirm` | ✅ `pending → confirmed` |
| Action `complete` | ✅ `confirmed → completed`, **slot stays held** |
| Action `cancel` | ✅ `cancelled`, `slot_key` set to NULL |
| The slot after cancelling | ✅ bookable again by a new patient |
| Action `no_show` | ✅ `no_show`, slot freed, rebookable |
| Action `delete` | ✅ row gone |
| Action link with the nonce removed | ✅ **403** "That link has expired" |
| Filter `?sheba_status=pending` / `?sheba_date=` | ✅ include the row; wrong values exclude it |

### 4.3 Theme, front end and integration

| Test | Result |
| --- | --- |
| Front page | ✅ 200: topbar, hero, 6 department chips, 6 doctor cards with "next free", booking form, lookup, 3 notes, 3-column footer |
| `/doctors/` archive | ✅ 200, 8 cards |
| `/department/cardiology/` | ✅ 200, exactly the 2 cardiologists |
| Doctor single | ✅ facts (`dl`), chamber days, hours, fee, next free, booking link |
| `?s=fever` | ✅ 200, results |
| Unknown URL | ✅ **404** status kept, theme 404 template |
| JSON slot feed (`admin-ajax.php?action=sheba_slots`) | ✅ marks the booked time `taken`; bad date → 400; beyond the 45-day window → message, no slots |
| Plugin deactivated | ✅ `/` and `/appointments/` still 200, no fatal; `/doctors/` → **404** (rules dropped on deactivation), admin notice shown |
| Block patterns | ✅ `sheba/how-it-works`, `sheba/booking-callout` registered, category "Sheba sections" |
| Editor stylesheet | ✅ `assets/css/editor.css` loaded in the block editor |
| Customizer | ✅ section "Clinic details" present |
| `.pot` generation | ✅ 114 theme strings, 125 plugin strings (`tools/make-pot.py`) |
| WXR import | ✅ WordPress Importer 0.9.4: "All done", 8 doctors with meta, 6 departments matched, 0 failures |
| PHP warnings / notices from theme or plugin | ✅ **none** |

### 4.4 Not tested — and this list is the honest part

| Not tested | Why |
| --- | --- |
| Real MySQL / MariaDB | only the SQLite drop-in is installed here. The schema is written for MySQL first (`dbDelta`, `UNIQUE KEY`) but has only ever run on SQLite. |
| Visual design, responsive breakpoints, hover/focus looks | no GUI browser in this environment. Nothing here claims a pixel was looked at. |
| JavaScript behaviour in a browser | `node --check` proves it parses; the nav toggle and the `fetch()` slot refresh have **not been exercised in a browser**. The form works without JS: the server renders slots for `?doctor=&sheba_date=`. |
| Lighthouse, Core Web Vitals, a11y audit scores | would be invented. Empty on purpose. |
| Email or SMS confirmation | nothing is sent. `sheba_core_booking_created` is the hook you would hang it on. |
| Real load / concurrent users beyond two parallel requests | two is what was fired. |
| Bangla translation loading | the theme has a `.pot` and a Bangla font; no `.po`/`.mo` ships, so nothing is translated at runtime. |
| Uninstall data deletion | the `uninstall.php` path was written and linted but **not executed** — running it would delete the demo data mid-test. |

## 5. Bugs this testing found (and fixed)

**1. Completing an appointment freed its slot.** `sheba_core_set_status()` derived
`slot_key` from "is this a holding status". `completed` is not in
`pending, confirmed`, so completing a visit set `slot_key = NULL` — the 09:00 that
had already happened went back on sale. Found by the test "slot still held after
complete". Fixed by keeping the key for `holding || completed`.

**2. A wrong phone number produced silence.** The lookup form only printed an
error when the `sheba_lookup=notfound` query flag was set — and nothing set it.
Two filled-in fields plus no match redrew an empty form, leaving the patient
unsure whether the request had even run. Now "both fields filled, nothing found"
prints the not-found notice directly.

**3. Deactivating the plugin left `/doctors/` rendering the front page.** The
deactivation hook called `flush_rewrite_rules()`, but the CPT was still registered
during that request, so the rules were saved *including* `/doctors/`. With the
plugin off, that rule mapped to an unregistered post type and WordPress fell back
to the blog index with a 200. Fixed by `unregister_post_type()` /
`unregister_taxonomy()` **before** the flush. `/doctors/` now 404s properly.

**4. `<h2></h2>` when the shortcode title is empty.** `[sheba_booking title=""]`
is the natural way to put the form under a heading the page already has, and it
printed an empty heading. HTML validation (`empty-heading`) caught it; the
shortcode now omits the heading entirely.

**5. `tel:01` from the placeholder phone number.** The default Customizer value is
`01XXXXXXXXX` (the repo forbids real numbers). Stripping non-digits produced
`tel:01`. The helper now only builds a `tel:` link when the number has at least
six digits, and otherwise renders plain text.

**6. Duplicate `id="book"`.** The front page section and the booking shortcode both
carried `id="book"`, so the "Book" buttons in the doctor cards and the skip target
were ambiguous. Validation flagged `no-dup-id`; the section lost its id and the
shortcode keeps the anchor.

**7. `[sheba_booking]` had no way to refresh slots without a page load.** The
first version of the theme shipped a `fetch()`-based slot refresh with nothing to
fetch. The plugin now exposes `admin-ajax.php?action=sheba_slots` — public on
purpose, because it returns exactly what the form already prints: which times are
free for one doctor on one day. It is tested at the request level; the JS that
calls it is not (no browser).

## 6. Decisions worth defending

- **`slot_key` is VARCHAR, not a foreign key.** SQLite has no implicit type
  coercion in `=`, and this project had to run on it. Strings everywhere.
- **Slots are not rows.** Storing 16 rows per doctor per day would mean a cron job
  to top them up and a mess when chamber hours change. Generating them from meta
  keeps one source of truth: the doctor.
- **The public booking form does not 403 on a bad nonce.** It redirects with
  `?sheba_errors=nonce`. A 403 screen tells a patient nothing useful. The admin
  actions *do* 403, because there the person is staff.
- **The uninstall keeps patient rows** unless the site opts in with the
  `sheba_core_delete_data_on_uninstall` filter. Deleting a clinic's appointment
  history because someone clicked "delete plugin" is not a nice default.
- **No screenshot.png.** Nothing in this repo was rendered in a browser, so a
  screenshot would be a mock-up pretending to be a capture. Add your own.

## 7. Licence

GPL-2.0-or-later, same as WordPress. Fonts (Manrope, Inter, Hind Siliguri) are
loaded from Google Fonts at runtime, not bundled. No stock photos ship with the
theme — doctor portraits fall back to a hatched placeholder, which is also why the
demo content imports no attachments.
