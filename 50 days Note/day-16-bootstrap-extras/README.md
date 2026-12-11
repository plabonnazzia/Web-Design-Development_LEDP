# Day 16 — Bootstrap 5: carousel, tabs, accordion, pagination, alerts, progress, list group, breadcrumbs

**Topic:** The rest of Bootstrap's component shelf — content rotation, tabbed panels, collapsible FAQ blocks, and the small UI pieces.
**Course unit:** Bootstrap 5 module (course outline days 13–17) · day 4 of 5.
**Reuses:** day 13 (grid/CDN), day 15 (data-bs-* wiring pattern), day 04 (media elements in slides).

---

## What I built

`index.html` — one demo page containing all eight components:

1. **Carousel** — 3 slides (picsum placeholders), indicators + prev/next controls, `data-bs-ride`/interval, with a screen-reader-friendly caption region.
2. **Tabs** — `nav-tabs` + `tab-content` with `fade` transitions (`data-bs-toggle="tab"`).
3. **Accordion** — three FAQ items using Bootstrap's accordion classes; item 1 open by default via `collapse show`.
4. **Pagination** — page list with `active`/`disabled` states and `aria-label`.
5. **Alerts** — color-coded messages, one dismissible (`data-bs-dismiss="alert"`).
6. **Progress bars** — labeled, striped, animated, stacked multi-bar example.
7. **List group** — plain, clickable, with badges and `active` state.
8. **Breadcrumbs** — hierarchical trail with `aria-label="breadcrumb"`.

## Key concepts

- **Carousel is a slideshow of `.carousel-item` slides** — only one active at a time; `data-bs-ride="carousel"` starts it on load, and controls use `data-bs-slide="prev|next"`. Never auto-rotate content users must read (accessibility rule) — pause on hover/focus is built in.
- **Tabs are toggled collapses:** `nav-link[data-bs-toggle="tab"]` + `tab-pane` with matching `href`/`id` — remember `role="tablist/tab/tabpanel"` and `aria-selected`, which Bootstrap manages.
- **Accordion = stacked collapses:** `accordion-item > accordion-header(button) + accordion-collapse` — the `<button>` (not a div) is required so keyboard users can operate it; `aria-expanded` updates automatically.
- **Pagination is a `<nav>` with an ordered list:** `aria-label="breadcrumb"`/`"pagination"` tell screen readers what the list is; `disabled` items must not be links.
- **Alerts are status messages:** colors carry meaning (`success`, `warning`, `danger`, `info`, `primary`) — add an icon or text so meaning doesn't rely on color alone; dismissible alerts need `role="alert"`.
- **Progress bars need visible labels:** `aria-valuenow/min/max` is added by Bootstrap from inline `style="width: …%"`, but you must show the percentage as text too.
- **List groups work as menus:** `.list-group-item-action` items are focusable links/buttons; combine with badges (`badge text-bg-*`) for counts.
- **Breadcrumbs show hierarchy:** current page gets `aria-current="page"` — copy this pattern into the WordPress themes later.

## Files

| File | Purpose |
| --- | --- |
| `index.html` | Eight Bootstrap components in one page (CDN + SRI) |
| `README.md` | These notes |

## How to run

Double-click `index.html` — internet required. Keyboard checks: Tab to the
carousel controls, switch tabs with Tab+Enter, open accordion items, dismiss
the alert with its button.

## Practice ideas

1. Add a fourth slide to the carousel with a Bangla caption (`lang="bn"`).
2. Build a 5-item pagination with a "»" next button and correct `aria-disabled`.
3. Stack two progress bars into one track (HTML order = fill order).
4. Convert the list group into a "recent posts" widget with dates in badges.
