# Day 09 — Display, positioning, float, width/height, opacity

**Topic:** Controlling how boxes flow, where they sit, and how transparent they are.
**Course unit:** CSS module (course outline days 6–12) · day 4 of 7.
**Reuses:** day 08 (box model), day 06 (div/span block vs inline introduced).

---

## What I built

- `index.html` — side-by-side demos for `display` (block / inline / inline-block / none / visibility), all five `position` values (static, relative, absolute, fixed, sticky) with a positioned "badge" and a sticky section header, `float`/`clear`, size units (`px`, `%`, `vw`, `max-width`) and `opacity`.
- `style.css` — commented rules; positioning demos use a relatively-positioned parent to show that absolute children anchor to it.

## Key concepts

- **`display` decides layout participation:** `block` starts a new line and respects width/height; `inline` flows with text and ignores width/height; `inline-block` sits inline but accepts dimensions; `display: none` removes the element from layout entirely.
- **`visibility: hidden` keeps the space** — the element is invisible but still occupies layout; `display: none` does not.
- **`position: static` is the default** — no offsets apply. `relative` offsets from its *own* normal spot and creates a containing block for children.
- **`position: absolute`** leaves normal flow and anchors to the nearest positioned ancestor (or the page if none); **`fixed`** anchors to the viewport (menus, back-to-top buttons); **`sticky`** behaves like relative until a scroll threshold, then pins (section headers, table heads).
- **Offsets are `top/right/bottom/left`** — they push the box *from* that edge; `z-index` stacks overlapping positioned elements (only works on positioned boxes).
- **`float` was the original layout tool** — text wraps around floated boxes; modern layouts use flexbox (day 10), but floats still serve image wrap-around and you must know `clear: both`.
- **Sizes:** `%` refers to the parent, `vw/vh` to the viewport, `max-width` prevents over-stretching while `width: 100%` fills safely — the core of responsive images/containers.
- **`opacity: 0` hides visually but the element still receives clicks** — unlike `visibility`/`display`; use it for fades, not for hiding interactive content.

## Files

| File | Purpose |
| --- | --- |
| `index.html` | Display, position, float, sizing, opacity demos |
| `style.css` | Stylesheet for the demos |
| `README.md` | These notes |

## How to run

Double-click `index.html`. Scroll slowly to catch the `position: sticky`
header and the `fixed` badge; press Tab to confirm focus still works.

## Practice ideas

1. Change a demo from `position: absolute` to `fixed` and describe the scroll behaviour difference.
2. Build a two-column blog with `float: left` + `clear`, then rebuild it with flexbox on Day 10 and compare the code.
3. Make an image wrap text using `float: right; margin: 0 0 8px 12px`.
4. Fade a card to `opacity: 0.5` on `:hover` and verify the link inside stays clickable.
