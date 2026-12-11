# Project 03 — Folio (theme `folio` + plugin `folio-core`)

> **Scenario — demo, no real client.** A WordPress freelancer's portfolio:
> case studies you can filter by skill, an enquiry form that files leads instead
> of emailing them into the void, and settings the owner can change without
> touching code. Every project, client, budget and date here is fictional.

---

## 1. What this is

| Part | Slug | Contains |
| --- | --- | --- |
| Theme | `folio` | 15 templates, dark editorial design, 2 block patterns, 5 Customizer settings, 3 widget areas, 2 menus |
| Plugin | `folio-core` | project CPT + skill taxonomy, meta boxes, **enquiries table**, **Settings API page**, **dashboard widget**, 3 shortcodes, an inbox with a status workflow |
| Distinguishing feature | — | the only project in this repo with a real settings screen and a dashboard widget — and the only one whose shortcodes render **server-side filtering** |

## 2. What's different from projects 01 and 02

| | 01 shikkha | 02 swad | 03 folio |
| --- | --- | --- | --- |
| CSS | Bootstrap + custom | hand-written, warm | hand-written, dark |
| Write path | admission form | booking form + capacity | enquiry form + **settings** |
| Admin | list + status | list + status + day load | list + read-on-open + **Settings API** + **dashboard widget** |
| Filtering | — | — | `?skill=` links, no JS |
| Standout risk | nonce/PRG | capacity race | **settings sanitisation** |

## 3. Install

```bash
cp -r theme/folio         /path/to/wp/wp-content/themes/
cp -r plugin/folio-core   /path/to/wp/wp-content/plugins/
# Appearance → Themes → activate "Folio"      (notice if the plugin is off)
# Plugins → "Folio Core" → Activate            (creates the table, seeds 6 skills)
# Settings → Permalinks → Save                 (flush the /work/ rewrite rule)
# Portfolio → Settings                          (recipient, min length, availability badge)
```

Pages worth creating: `work` (the CPT archive is `/work/` already) and `about`.

## 4. What was actually tested

`tests/matrix3.py` — **38/38 assertions**, run twice, after importing
`demo-content/folio-demo.xml` (also added in phase 8). `tests/README.md` has the
details.


Runtime-tested on **WordPress 7.2** (PHP 8.3 built-in server + SQLite drop-in).

| Test | Result |
| --- | --- |
| Activation | ✅ table created, 6 skills seeded, settings option written |
| Front page | ✅ 200: hero, availability badge from settings, filtered grid, skill list with counts, enquiry form |
| `/work/` archive | ✅ 200, 6 project cards, 7 filter chips |
| `?skill=php` | ✅ 3 projects; `?skill=css` → 1 project — correct sets, correct `aria-current` chip |
| Single project | ✅ 200, facts `<dl>` with client/role/year/skills |
| 404 | ✅ real 404 status |
| Valid enquiry | ✅ 302 → `?folio_sent=1`, row stored with reference `FL-XXXXXX` |
| Junk email / short message / missing name | ✅ all → `?folio_errors=fields` |
| Forged nonce | ✅ `?folio_errors=nonce`, nothing stored |
| Honeypot filled | ✅ fake success, **nothing stored** |
| 3 links in the message | ✅ stored with status **spam** — filed, not silently dropped |
| Enquiries switched off in Settings | ✅ form replaced by a notice; POST → `?folio_errors=closed` |
| `min_length` setting | ✅ lowering it to 10 made a 12-character message pass (and the closed state still refused it) |
| Settings save round trip via `options.php` | ✅ 302 `settings-updated=true`, all 6 values persisted, new badge text appeared on the front end |
| Invalid email in Settings | ✅ save succeeds but the **previous address is kept** (no blanking) |
| HTML in the thank-you field | ✅ tags stripped before storage |
| Inbox: open an enquiry | ✅ status `new` → `read`, unread badge drops to 0 |
| Inbox: mark replied | ✅ status changes, notice shown, filters preserved in the redirect |
| Inbox: action link without its nonce | ✅ **403** "That link has expired" |
| Inbox while logged out | ✅ 302 → login |
| Dashboard widget | ✅ registered, shows the unread count and the three most recent |
| PHP warnings/notices from theme or plugin | ✅ **none** |

**Not tested:** real MySQL; visual rendering (no browser); Lighthouse (blank on
purpose); email sending (nothing is emailed — the action hook is there).

## 5. Bugs this testing found

**1. `add_settings_error()` fataled outside wp-admin.**
It lives in `wp-admin/includes/template.php`, so calling the sanitize callback
from WP-CLI, REST or a test produced *Call to undefined function*. A
`sanitize_callback` must be callable in any context; it is now guarded with
`function_exists()`.

**2. Every filter chip linked to one project.**
The shortcode used `get_permalink()` to build its base URL. On an archive that
returns the **first post in the loop**, so `?skill=css` pointed at
`/work/job-board-plugin-demo/?skill=css` — you would land on one project, not the
filtered grid. The base is now chosen from the query context (CPT archive →
archive link, singular → permalink, blog → posts page, else home).

Two false alarms that were mine, not the code's: `grep -o` on a shared prefix
made 6 settings fields look like 1, and an unencoded `&` in a curl `-d` value
made the settings redirect look like it dropped `page`. Both re-tested correctly
before I wrote anything down.

## 6. Security notes

`settings_fields()` nonce + `manage_options` on the settings page; a real
`sanitize_callback` that clamps numbers, strips tags and **keeps the previous
value** when an email fails validation; nonce + capability on every inbox action;
read-on-open behind its own nonce; honeypot on the public form; `$wpdb->insert()`
with formats and `prepare()` on reads; `esc_url_raw()` on the stored source URL;
`is_email()` on the **raw** input before sanitising (the lesson from project 02);
no visitor input ever echoed back — only a fixed set of error slugs.

Known limitations, stated rather than hidden: no rate limiting, and the spam
heuristic is three links in one message — good enough to file, not to decide.

## 7. Accessibility notes

Skip link, one `<h1>`, `aria-expanded` + Escape on the mobile menu, `aria-current`
on the active filter chip, labels on every field, `aria-describedby` on the
message hint, `<time datetime>` in the inbox, focus ring on everything,
`prefers-reduced-motion` and `prefers-contrast` honoured, `forced-colors` borders
for the cards and chips.

Note the filter is a list of **links**, not buttons with JS handlers: it works
with a keyboard, with JavaScript off, and it is shareable. That is an
accessibility decision, not just a technical one.

## 8. Lighthouse

Blank on purpose — run it yourself.

| Page | Performance | Accessibility | Best Practices | SEO |
| --- | --- | --- | --- | --- |
| Front page | | | | |
| `/work/` | | | | |
| Single project | | | | |
| 404 | | | | |

## 9. Files

```
03-freelancer-portfolio/
├── README.md
├── theme/folio/
│   ├── style.css functions.php header.php footer.php
│   ├── front-page.php index.php single.php single-folio_project.php
│   ├── archive.php archive-folio_project.php page.php search.php
│   ├── searchform.php 404.php sidebar.php comments.php
│   ├── template-parts/content-card.php content-project.php content-none.php
│   ├── inc/template-tags.php customizer.php block-patterns.php
│   └── assets/css/theme.css editor.css  assets/js/theme.js
└── plugin/folio-core/
    ├── folio-core.php         activation, upgrade, textdomain
    ├── includes/db.php        table, settings defaults, validation, reads/writes
    ├── includes/cpt.php       folio_project + admin columns
    ├── includes/taxonomies.php folio_skill (flat) + seeding
    ├── includes/meta-boxes.php client, year, role, live URL, featured
    ├── includes/settings.php  Settings API: 6 fields, 1 option, real sanitising
    ├── includes/shortcodes.php [folio_grid] [folio_skills] [folio_contact] + handler
    ├── includes/admin.php     inbox, read-on-open, statuses, delete
    ├── includes/dashboard.php dashboard widget
    └── uninstall.php          options removed, enquiries kept unless opted in
```

## 10. If I kept going

1. A REST route so the grid can filter without a page load, while keeping the
   links as the no-JS fallback.
2. An email notification on `folio_core_enquiry_created` (the hook fires today
   and nothing listens).
3. Export enquiries to CSV — a freelancer will ask for it in week two.
4. A block version of `[folio_grid]` using `register_block_type`.
