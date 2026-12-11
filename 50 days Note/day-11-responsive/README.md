# Day 11 — Pseudo-classes, pseudo-elements, media queries, responsive design

**Topic:** Interactive states without JavaScript, generated content, and making one page work on every screen.
**Course unit:** CSS module (course outline days 6–12) · day 6 of 7.
**Reuses:** day 09 (`:hover` opacity), day 10 (flex/grid reflow), day 07 (link states).

---

## What I built

- `index.html` — a mobile-first demo page: styled `:hover`/`:focus-visible`/`:nth-child` states, `::before`/`::after` generated content (badges, counters), a pure-CSS checkbox-hack navigation menu for small screens, fluid images, and three breakpoints (600px, 900px) switching a 1-column layout into a flex nav + grid gallery.
- `style.css` — written **mobile-first**: base styles target phones, `min-width` media queries add capability as the screen grows.

## Key concepts

- **Pseudo-classes describe states or position:** `:hover`, `:focus`, `:focus-visible`, `:active`, `:visited`, `:nth-child(an+b)`, `:first-child`, `:last-child`, `:not()`.
- **`:focus-visible` is the accessible focus ring** — it appears for keyboard users but not for mouse clicks; never remove outlines without replacing them.
- **Pseudo-elements generate content:** `::before` / `::after` need `content: "…"` and are decorative only (screen readers mostly ignore them — never put essential info there).
- **Mobile-first media queries use `min-width`:** base CSS = smallest screens; `@media (min-width: 600px)` *adds* layout as space grows. This is easier to reason about than shrinking with `max-width`.
- **Breakpoints follow the content, not device names:** pick widths where your own layout starts to look cramped (here 600px and 900px) — there are thousands of screen sizes.
- **Fluid media:** `img { max-width: 100%; height: auto; }` prevents horizontal scrolling on phones; fixed `width`/`height` attributes still reserve space.
- **The checkbox hack = CSS-only toggle:** a hidden `<input type="checkbox">` + `:checked ~ .menu` shows/hides the nav; keyboard focus still works because the real input stays in the DOM.
- **Test by resizing, not by guessing:** DevTools device toolbar + real phone; also check at 320px width and 200% zoom.

## Files

| File | Purpose |
| --- | --- |
| `index.html` | States, generated content, responsive nav and gallery |
| `style.css` | Mobile-first stylesheet with 2 breakpoints |
| `README.md` | These notes |

## How to run

Double-click `index.html`. Resize the window across 600px and 900px, open the
hamburger menu on narrow widths, and Tab through links to see focus rings.

## Practice ideas

1. Add a `::after` "NEW" badge to the first `li` using `:first-child`.
2. Create a fourth breakpoint at 1200px that adds a sidebar (layout from Day 10).
3. Replace the checkbox hack with `<details>`/`<summary>` and compare accessibility.
4. Test the page at 320px width and 200% browser zoom; fix any overflow.
