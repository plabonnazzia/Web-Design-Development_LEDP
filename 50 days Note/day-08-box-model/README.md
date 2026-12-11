# Day 08 — The box model: border, margin, padding

**Topic:** Every element is a box — controlling the space inside and around it.
**Course unit:** CSS module (course outline days 6–12) · day 3 of 7.
**Reuses:** day 06 (selectors, external CSS), day 07 (borders/ backgrounds on components).

---

## What I built

- `index.html` — interactive-looking demos: a visual box-model diagram drawn as inline SVG (no image file), padding/margin comparison boxes, `border` styles, `box-sizing: border-box` vs content-box, margin collapsing, and `margin: 0 auto` centering.
- `style.css` — commented rules plus a shared `.demo-box` component used by most demos.

## Key concepts

- **Content → padding → border → margin:** content holds the text, padding is space *inside* the border, margin is space *outside* separating boxes.
- **`box-sizing: border-box` changes the math:** `width: 300px` then means the whole box (content + padding + border) is 300px — this is why nearly every project sets it globally on `*, *::before, *::after`.
- **Shorthand order is memory-friendly:** `margin: top right bottom left` (clockwise), or two values `margin: 10px 20px` (vertical / horizontal).
- **Borders need three values minimum:** `border: 2px solid #333` (width, style, color); styles include `solid`, `dashed`, `dotted`, `double`.
- **Margins are transparent and collapse:** two stacked siblings' touching margins become the *larger* of the two — not the sum — which is why vertical rhythm looks consistent.
- **`margin-left/right: auto` centers a fixed-width block** inside its parent; inline elements ignore auto margins for horizontal centering.
- **Padding grows the clickable/hit area** of links and buttons — good for touch targets (≥ 44×44 px recommended).
- **Outline vs border:** `outline` draws outside the border without affecting layout — the default keyboard-focus ring, and it must stay visible (accessibility).

## Files

| File | Purpose |
| --- | --- |
| `index.html` | Box model diagram + spacing demos |
| `style.css` | Stylesheet for the demos |
| `README.md` | These notes |

## How to run

Double-click `index.html`, then inspect any box in DevTools — the
**Computed** panel draws the color-coded box model for you.

## Practice ideas

1. Build a card with `padding: 16px`, `border: 1px solid #ddd`, `border-radius: 8px` and compare content-box vs border-box widths at `width: 300px`.
2. Demonstrate margin collapsing with two `<p>` elements having `margin-bottom: 30px` and `margin-top: 30px`.
3. Center a `max-width: 600px` container with `margin: 0 auto`.
4. Give a link `padding: 10px 14px` and measure the tap target in DevTools.
