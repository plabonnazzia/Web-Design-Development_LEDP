# Project 01 — Shikkha Coaching Centre (theme `shikkha` + plugin `shikkha-core`)

> **Scenario — demo scenario, no real client.**
> I invented a coaching centre in Chattogram to have a realistic brief for a
> full WordPress build: courses to list, teachers to show, dated notices to
> publish, applications to collect and a way for an applicant to check their
> status. Nothing here is real: no client, no institution, no fees, no
> testimonials, no metrics. Every phone number is `01XXXXXXXXX` and every email
> is `@example.com`.

---

## 1. What this is

A classic WordPress theme plus a companion plugin that together turn the static
template from days 26–31 into a working site:

| Part | Slug | Contains |
| --- | --- | --- |
| Theme | `shikkha` | 13 templates, dark mode, bilingual strings, 3 block patterns, Customizer options, 4 widget areas, 3 menu locations |
| Plugin | `shikkha-core` | 3 custom post types, 2 taxonomies, meta boxes, a **custom admissions table**, 4 shortcodes, an admin list screen, `uninstall.php` |
| Demo content | `demo-content/demo-content.xml` | WXR 1.2: 4 pages, 1 post, 3 courses, 3 teachers, 4 notices |
| Design contract | `design-spec.md` | every measurement, colour, type size and interaction rule |

**The plugin holds the data; the theme only presents it.** Deactivate the theme
and your courses still exist. Deactivate the plugin and the theme degrades to a
blog without fataling.

## 2. Install (5 minutes)

```bash
# 1. copy the theme and plugin into a WordPress install
cp -r theme/shikkha          /path/to/wp/wp-content/themes/
cp -r plugin/shikkha-core    /path/to/wp/wp-content/plugins/

# 2. activate
#    Appearance → Themes  → activate "Shikkha"
#    Plugins → "Shikkha Core" → Activate   (this creates the admissions table)

# 3. import demo content
#    Tools → Import → WordPress → upload demo-content/demo-content.xml

# 4. create the pages menu + set the front page
#    Settings → Reading → "A static page" → Homepage: Home
#    Appearance → Menus → create "Primary" with Home/Courses/Teachers/Notices/Contact
#                          assign it to "Primary menu (header)" + "Footer menu"

# 5. if /courses/ or /notices/ 404 → Settings → Permalinks → Save (flush rewrites)
```

Requires: WordPress 6.0+, PHP 8.0+. Bootstrap 5.3.3 is loaded from cdnjs with
SRI; Poppins + Hind Siliguri come from Google Fonts.

**Demo admin credentials are never shipped** — you create your own at install.

## 3. What was actually tested (and what was not)

`tests/matrix1.py` — **36/36 assertions**, run twice against a fresh import of
`demo-content/demo-content.xml` through the real WordPress importer. It is the
reproducible half of the table below; `tests/README.md` explains the two helper
files it needs and, importantly, what it does not cover.


I ran this theme and plugin on a **real WordPress 7.2 install** inside this
sandbox, using PHP 8.3's built-in server and the official *SQLite Database
Integration* drop-in instead of MySQL.

| Test | Result |
| --- | --- |
| Plugin activation via `activate_plugin()` | ✅ no errors; custom table created by `dbDelta` |
| Theme activation via `switch_theme()` | ✅ no errors |
| CPTs + taxonomy registered | ✅ `shikkha_course`, `shikkha_teacher`, `shikkha_notice`, `shikkha_course_category` |
| All 4 shortcodes registered | ✅ |
| Front page (`front-page.php`) | ✅ 200, hero + notice board + courses + teachers + CTA + admission form |
| Course archive `/courses/` | ✅ 200, 3 cards, fee meta printed from `_shikkha_fee` |
| Notice archive `/notices/` | ✅ 200, **2 of 4 notices carried NEW** (the 2 within 7 days) — rule verified |
| Single notice / single course | ✅ 200, NEW badge, pinned marker with accessible name, course CTA |
| Teacher archive | ✅ 200 |
| Search `/?s=wordpress` | ✅ 200 with result count |
| 404 | ✅ **404 status** + helpful template (no redirect to home) |
| Public admission form, logged out | ✅ nonce checked, row inserted, **302 → success page with reference `SHK-…`** |
| Result checker with that reference | ✅ shows applicant + `Pending` status |
| Result checker with a wrong reference | ✅ returns `null` (no data leak) |
| Invalid submission (empty name, bad email, 5-digit phone) | ✅ rejected with error redirect |
| **Forged nonce** | ✅ rejected (no row written) |
| Admin screen `?page=shikkha-admissions` while logged out | ✅ 302 → login |
| Block patterns | ✅ 3 registered (hero, notice board + callout, three cards) |
| Editor palette | ✅ 9 colours |
| Menus / widget areas | ✅ `primary`, `footer`, `legal` / `sidebar-1`, `footer-1..3` |
| Bengali translation (`.mo`) | ✅ `load_textdomain()` + `switch_to_locale('bn_BD')` → `Notice board` → **নোটিশ বোর্ড** |
| PHP warnings/notices from theme or plugin | ✅ **none** in `debug.log` with `WP_DEBUG` on |

**Not tested — no way to test it here:**

- **Real MySQL.** The admissions table and every query ran through the SQLite
  drop-in. `dbDelta` + `$wpdb->prepare()` are MySQL-specific in their details;
  import `includes/db.php`'s schema on MySQL before trusting it in production.
- **Visual design.** No browser in this sandbox. Layout, dark-mode colours,
  hover states and Bootstrap components are **code-reviewed, not seen**.
- **Lighthouse scores** — deliberately absent (see §7).
- **Email sending** — the demo stores submissions and sends nothing.

## 4. Architecture decisions (and why)

| Decision | Reason |
| --- | --- |
| CPTs in the **plugin**, not the theme | switching themes must not delete course data — the #1 beginner mistake this project avoids |
| Admissions in a **custom table** | it is transactional (status workflow, unique reference, lookup by phone+reference), not content. A CPT + meta would make the status list slow and the reference non-unique |
| Shortcodes instead of page templates | `[shikkha_admission]` keeps working if the theme is replaced, and lets the editor place the form on any page |
| Form → `admin_post` handler | the WordPress-native way to accept a POST from logged-out users (`admin_post_nopriv_*`); no custom REST route needed |
| Reference `SHK-XXXXXX` (no `I/O/0/1`) | dictated over the phone without ambiguity; random, so it does not leak how many applications exist |
| Status ENUM-ish allow-list in PHP | the column is `VARCHAR`; validation lives in `shikkha_core_set_status()` so no invalid status can be written |
| `uninstall.php` deletes options, **keeps the table** | a client's applications are data, not plugin leftovers |
| Bootstrap from CDN + SRI | no build step, tiny repo; the integrity hash was **computed by downloading the file**, not copied from a blog post |

## 5. Security checklist (what to look for in the code)

- `ABSPATH` guard in all 13 PHP files.
- Every form: `wp_nonce_field()` + `check_admin_referer()` or `wp_verify_nonce()`.
- Every privileged action: `current_user_can()` (`manage_options` for admissions,
  `edit_post` for meta boxes).
- Every query: `$wpdb->insert()` with explicit formats, `$wpdb->prepare()` for
  reads; `LIMIT` cast with `absint()` because it cannot be a placeholder.
- Every output: `esc_html()`, `esc_attr()`, `esc_url()`, `wp_kses_post()` — see
  `day-49-qa-polish/security-review.md` for the file-by-file audit, including the
  two known limitations (no rate limiting, reference brute-forceable without a
  throttle).

## 6. Accessibility notes

Skip link, landmark elements, one `<h1>` per page, `aria-label` on the nav and
on the sidebar aside, `aria-pressed` + changing `aria-label` on the theme toggle,
`<time datetime>` on every date, screen-reader context on "Read more" links,
labelled form fields with `aria-describedby` hints, visible focus ring on every
control, `prefers-reduced-motion` respected, and the 7-day NEW badge is never the
only signal (the date is always printed).

**Unverified:** real screen-reader output and contrast on the dark palette — see
`day-49-qa-polish/qa-checklist.md` and record your own results.

## 7. Lighthouse

Left empty on purpose. Run it yourself (Chrome → DevTools → Lighthouse, mobile):

| Page | Performance | Accessibility | Best Practices | SEO |
| --- | --- | --- | --- | --- |
| Front page | | | | |
| Course archive | | | | |
| Single course | | | | |
| Notice archive | | | | |
| 404 | | | | |

A score depends on your host, your images and your network. An empty cell is
honest; an invented number is not.

## 8. Screenshots

I cannot take screenshots — there is no browser in this environment — so none are
included, here or anywhere else in this repo. The capture list (file names,
viewport sizes and what each shot must show) lands in phase 8 as
`screenshots/README.md`. If you fork this and take the shots yourself, drop them
in and the empty cells in §7 are yours to fill.

## 9. Files

```
01-coaching-center/
├── README.md                     ← this case study
├── design-spec.md                ← measurements, colours, type, interactions
├── demo-content/demo-content.xml ← WXR 1.2 demo import
├── theme/shikkha/
│   ├── style.css                 (theme header only; real CSS in assets/)
│   ├── functions.php             setup, enqueues, SRI filters, dark-mode boot
│   ├── header.php footer.php sidebar.php comments.php searchform.php
│   ├── index.php front-page.php single.php page.php archive.php search.php 404.php
│   ├── template-parts/content.php template-parts/content-none.php
│   ├── inc/template-tags.php inc/customizer.php inc/block-patterns.php
│   ├── assets/css/theme.css assets/js/theme.js
│   └── languages/shikkha.pot shikkha-bn_BD.po shikkha-bn_BD.mo
└── plugin/shikkha-core/
    ├── shikkha-core.php          activation, version guard, includes
    ├── includes/db.php           custom table + every read/write
    ├── includes/cpt.php          course, teacher, notice
    ├── includes/taxonomies.php   course levels, notice tags
    ├── includes/meta-boxes.php   fee/duration/mode, designation, pinned/date
    ├── includes/shortcodes.php   [shikkha_admission] [shikkha_result] [shikkha_notices] [shikkha_teachers]
    ├── includes/admin.php        admissions list: filter, status, delete
    ├── uninstall.php             removes options, keeps data
    └── languages/shikkha-core.pot shikkha-core-bn_BD.po shikkha-core-bn_BD.mo
```

## 10. What I would do next

1. Add a per-IP transient throttle to the admission form (the one security gap I
   left open deliberately, and documented).
2. Add `single-shikkha_course.php` / `archive-shikkha_notice.php` variants so the
   course page can show a syllabus table.
3. Convert the notice board shortcode to a block (`register_block_type`) — the
   pattern files already show the markup.
4. Run the day-49 checklists on a real MySQL host and fill in the empty tables.
