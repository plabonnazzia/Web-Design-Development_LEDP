# Screenshots — a capture list, not a gallery

**There are no screenshots in this repository, and that is deliberate.** The
environment where these projects were built has no GUI browser, so any image file
here would either be a mock-up or a fabrication. A mock-up pretending to be a
screenshot is worse than an honest gap.

What ran instead: `php -l`, phpcs (WordPress-Extra), html-validate, and seven
HTTP test harnesses against a real WordPress (428 assertions in total). Those
check behaviour and markup, not appearance. Nothing in this repository claims a
visual result.

If you fork this and want the images, capture them yourself — the list below is
everything a README would need, in the order worth doing.

## Rules when you do capture

* Real browser, real site with the demo content imported, no devtools open.
* One viewport per shot: **360×640**, **768×1024**, **1440×900**. Say which.
* Full page for the long ones (`archive`, `single`), viewport-only for heroes.
* PNG, named `<project>-<page>-<width>.png`, e.g. `07-tour-1440.png`.
* No personal data on screen; the demo content is fictional, keep it that way.
* If a screenshot shows a form filled in, fill it with obvious demo data.

## Capture list

| Project | Pages worth capturing |
| --- | --- |
| 01 Shikkha | home (hero + notice board), `/courses/`, a course page, `/admission/` filled, `/admission/` with a result, admin Admissions screen |
| 02 Swad | home (specials), `/menu/` full page, a dish page, `/book-a-table/` filled, admin Reservations day view |
| 03 Folio | home, `/work/` with a skill filter applied, a project page, `/contact/` filled, admin inbox + detail view |
| 04 Sheba | home, a doctor page with the slot picker, the booking confirmation, admin day view with the UNIQUE-index refusal |
| 05 Basha | home (search + featured), `/properties/` with filters, a property page with the calculator, admin viewings |
| 06 Kajkhoj | `/jobs/` with filters, a job page, `/post-a-job/` filled, the moderation queue, an expired job page |
| 07 Ghuraghuri | home (featured + region strip), `/tours/` with filters, a tour page (itinerary + calendar + quote), a quote with the breakdown open, admin bookings |

For each project, two extra shots that are usually forgotten and usually the ones
that catch a bug:

* the **404** page,
* the **empty state** (a filter with no results, a screen with no rows).

## Lighthouse tables — empty on purpose

Fill these in when you run them yourself, on the built site, with the mobile
preset, three runs, median reported. Do not fill them from memory.

### Day pages (`_site` from `tools/build-pages.py`)

| Page | Perf | A11y | Best practices | SEO | LCP | CLS |
| --- | --- | --- | --- | --- | --- | --- |
| day-12 landing page | — | — | — | — | — | — |
| day-17 portfolio | — | — | — | — | — | — |

### Projects (Docker WordPress, before/after any caching plugin)

| Project / page | Perf | A11y | Best practices | SEO | LCP | CLS |
| --- | --- | --- | --- | --- | --- | --- |
| 01 home | — | — | — | — | — | — |
| 02 `/menu/` | — | — | — | — | — | — |
| 03 `/work/` | — | — | — | — | — | — |
| 04 doctor page | — | — | — | — | — | — |
| 05 `/properties/` | — | — | — | — | — | — |
| 06 `/jobs/` | — | — | — | — | — | — |
| 07 tour page | — | — | — | — | — | — |

Known costs, stated before any measurement: each theme loads two Google Fonts
families from a CDN (a third-party request and a render-blocking stylesheet), and
the tour, property and job archives print every card in the first page with no
lazy loading. Those will show up as LCP on a throttled connection. Nothing has
been measured, so no number is claimed.
