# Day 10 — Flexbox and CSS Grid

**Topic:** The two modern layout systems: one-dimensional flex rows, two-dimensional grids.
**Course unit:** CSS module (course outline days 6–12) · day 5 of 7.
**Reuses:** day 08 (box model, gap), day 09 (display values), day 07 (card/table styling).

---

## What I built

- `index.html` — three exercises: (1) a flex toolbar with `justify-content`/`align-items` switches, (2) a responsive card gallery using `flex-wrap` and `flex` grow/shrink/basis, (3) a CSS Grid page skeleton (header/nav/main/sidebar/footer) plus a `grid-template-columns: repeat(auto-fit, minmax(...))` responsive gallery.
- `style.css` — every rule commented with *why*, not just *what*.

## Key concepts

- **Flexbox = one axis at a time:** set `display: flex` on the *parent*, then children line up on the main axis (`flex-direction: row|column`).
- **`justify-content` distributes along the main axis; `align-items` lines up the cross axis** — the two properties beginners mix up most.
- **`gap: 16px` replaces margins between flex/grid children** — no more first/last-child margin hacks.
- **`flex: 1 1 auto` = grow, shrink, basis** — `flex: 1` on equal cards makes them share space; `flex-wrap: wrap` lets items move to the next line (responsive galleries).
- **Grid = rows *and* columns at once:** `grid-template-columns: 200px 1fr 200px` builds classic 3-column page shells; `1fr` means "share the remaining space".
- **Named areas (`grid-template-areas`) make page skeletons readable:** `header`/`nav`/`main`/`aside`/`footer` map directly to the markup.
- **`auto-fit` + `minmax()` is the responsive-gallery one-liner:** `repeat(auto-fit, minmax(220px, 1fr))` produces as many columns as fit — no media queries needed.
- **Which to choose:** nav bars, toolbars, centering, equal-height cards → flex; page shells, card grids with rows+columns, dashboards → grid. Use both together freely.

## Files

| File | Purpose |
| --- | --- |
| `index.html` | Flex + grid demonstrations |
| `style.css` | Stylesheet for the demos |
| `README.md` | These notes |

## How to run

Double-click `index.html` and resize the window — the galleries reflow at
every width thanks to `flex-wrap` and `auto-fit`.

## Practice ideas

1. Rebuild the card gallery with `grid-template-columns: repeat(auto-fill, minmax(220px, 1fr))` and note the difference vs `auto-fit`.
2. Center a logo both horizontally *and* vertically with `justify-content: center; align-items: center` on a `100vh` flex container.
3. Convert the 3-column grid shell to a single column below 600px using a media query (preview of Day 11).
4. Make the toolbar `flex-direction: column` on mobile and `row` on desktop.
