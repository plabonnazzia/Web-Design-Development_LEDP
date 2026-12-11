# Day 07 — Text, fonts, backgrounds, links, lists, tables styling

**Topic:** Making content look right: typography, color, backgrounds, and component-level styling for links, lists and tables.
**Course unit:** CSS module (course outline days 6–12) · day 2 of 7.
**Reuses:** day 06 (selectors, external stylesheet), day 02 (lists), day 03 (table markup).

---

## What I built

- `index.html` — a typography specimen page: font stacks (system + Google Fonts **Poppins** and **Hind Siliguri** via `<link>`), text properties, a gradient background, styled links with hover/focus states, three list styles, and a fully styled striped table.
- `style.css` — rules organized the same way as Day 06, with comments explaining each property.

## Key concepts

- **`font-family` is a fallback stack:** `Poppins, system-ui, sans-serif` — if the first font fails to load, the browser uses the next one; always end with a generic family.
- **Bangla text needs a Bangla-capable font:** Hind Siliguri (Google Fonts) renders Bengali script properly; declare it before generic sans-serif for `lang="bn"` blocks.
- **Readable typography defaults:** body `16px` base, line-height `1.5–1.7`, measure of ~60–75 characters (`max-width: 65ch`), sensible `h1`–`h6` scale using `rem`.
- **Color contrast matters:** dark text on light background (≥ 4.5:1 for normal text) — this is a WCAG requirement and a habit of good design.
- **Backgrounds:** `background-color`, `background-image` (gradient examples need no image file), `background-size: cover`, `background-position: center`, and `background-attachment`.
- **Restyle links in a fixed order:** default → `:visited` → `:hover` → `:focus-visible` → `:active` — never remove the underline without adding another affordance, and keep the focus outline visible.
- **Lists:** `list-style-type`, `list-style-position`, and custom markers via `::marker`/images; `list-style: none` must not hide meaning when used in nav (add other cues).
- **Tables:** `border-collapse: collapse` first, then `th` background, `td` padding, `:nth-child(even)` striping, `text-align` and `caption-side`.

## Files

| File | Purpose |
| --- | --- |
| `index.html` | Typography and component styling demos |
| `style.css` | The stylesheet |
| `README.md` | These notes |

## How to run

Double-click `index.html`. Google Fonts need a network connection; without it
the page falls back to system fonts and still works.

## Practice ideas

1. Set `max-width: 65ch` on the article paragraph and compare readability.
2. Restyle the striped table for dark background (preview of Day 11's media work).
3. Add a `::after` arrow (`→`) to every `.external` link.
4. Change the palette to 3 colors only and check contrast with a color-contrast checker.
