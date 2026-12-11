# Day 15 — Bootstrap 5: navbar, dropdown, modal

**Topic:** The three interactive Bootstrap components every site needs — responsive navigation, dropdown menus, and dialogs.
**Course unit:** Bootstrap 5 module (course outline days 13–17) · day 3 of 5.
**Reuses:** day 13 (grid/utilities, CDN + SRI), day 11 (CSS-only hamburger → now JS-powered), day 03 (form controls in the navbar search).

---

## What I built

`index.html` — a working site chrome demo:

- **Navbar:** `navbar navbar-expand-lg` that collapses into a Bootstrap-powered toggler under 992px, with brand, nav links (`nav-link` + `active`), a **dropdown** account menu, and an inline search form.
- **Dropdown:** `data-bs-toggle="dropdown"` buttons with `dropdown-menu`, `dropdown-item`, divider, and `aria-expanded` maintained by Bootstrap's JS.
- **Modal:** a "Send enquiry" button opens `#enquiryModal` (header/body/footer, close button with `aria-label`), wired through `data-bs-toggle="modal"` + `data-bs-target` — no hand-written JS.

All behavior comes from the Bootstrap **bundle** (Bootstrap + Popper) loaded at
the end of `<body>` with its real SRI hash.

## Key concepts

- **Data-API: zero JS to wire components** — `data-bs-toggle="modal|dropdown|collapse"` and `data-bs-target="#id"` (Bootstrap 5 renamed `data-*` → `data-bs-*`) let the bundle handle everything.
- **Navbar collapse is a grid trick:** `navbar-expand-lg` keeps links inline ≥992px; below that, `.collapse.navbar-toggler` toggles visibility — the toggler button needs `aria-label` and `aria-controls`.
- **Dropdowns need Popper.js** for positioning — that is why we load `bootstrap.bundle.min.js`, not `bootstrap.min.js`.
- **Keyboard behavior is built in:** dropdown items are arrow-key navigable, modals trap focus, `Esc` closes both; never remove these by writing your own handlers.
- **Modal accessibility checklist:** `aria-labelledby` on the dialog pointing at the title id, `aria-hidden` managed by Bootstrap, a close button labelled "Close", and focus returning to the trigger on close.
- **`dropdown-item` vs `nav-link`:** items are menu entries (can be buttons), links navigate; `dropdown-divider` separates groups; `dropdown-header` labels them.
- **Sticky option:** `sticky-top` pins the navbar on scroll — remember `scroll-margin-top` for anchor targets so headings aren't hidden underneath.
- **Forms inside components:** `navbar` supports `d-flex` inline forms — labels still required (use `.visually-hidden` for compact search labels).

## Files

| File | Purpose |
| --- | --- |
| `index.html` | Navbar + dropdown + modal demo (CDN + SRI) |
| `README.md` | These notes |

## How to run

Double-click `index.html` — internet required. Test: resize below 992px and
open the nav; open the dropdown with mouse **and** keyboard (Tab + Enter,
arrow keys); open/close the modal and check focus with Tab.

## Practice ideas

1. Add a second dropdown ("Courses") with three `dropdown-item` links.
2. Make the navbar `sticky-top` and add `scroll-margin-top: 80px` to headings.
3. Add a form inside the modal and describe where `method`/`action` would go (Day 34 preview).
4. Put a `dropdown-item` in a disabled state and explain how it is announced.
