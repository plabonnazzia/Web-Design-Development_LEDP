# Day 12 — Mini project: responsive landing page

**Topic:** CSS module capstone — one page that combines typography, box model, flex/grid, pseudo-elements and responsive design.
**Course unit:** CSS module (course outline days 6–12) · day 7 of 7 (module project).
**Reuses:** day 06 (external stylesheet), day 07 (typography/links), day 08 (box model), day 10 (flex/grid), day 11 (pseudo-classes, media queries, checkbox nav).

---

## What I built

A complete, **static, hand-written landing page** for a fictional training
centre ("Demo IT Training — Chattogram"), styled only with CSS from days
06–11:

- sticky-free simple header with a CSS-only hamburger nav (day 11),
- hero with gradient background and call-to-action buttons (days 07/09),
- feature cards in a responsive grid (day 10),
- "course track" list with `::before` markers (day 11),
- testimonial block with obviously dummy attribution,
- contact strip with dummy phone/email,
- footer — all mobile-first with two breakpoints (600px, 900px).

**Honesty:** every name, phone (`01XXXXXXXXX`), price and quote is fake demo
data; the page claims no metrics, awards or client logos.

## Key concepts (module recap)

- **Structure (HTML) first, decoration (CSS) second** — the page is readable even with the stylesheet removed (test it: DevTools → disable CSS).
- **Mobile-first wins:** base styles serve phones; two `min-width` breakpoints grow the layout — no horizontal scrolling at 320px.
- **One scale, one palette:** a small type scale in `rem`, 3 colors + neutrals, consistent 8px-ish spacing rhythm.
- **Reuse components, not one-off rules:** `.btn`, `.card`, `.section` classes appear across sections exactly like WordPress themes will do later.
- **Accessibility is not optional:** semantic landmarks (`header`/`main`/`footer`), visible `:focus-visible` rings, labelled nav toggle, alt text, contrast-safe colors.
- **Placeholder media only:** picsum.photos + CSS gradients; no copyrighted images.
- **Performance habits:** one CSS file, no images in the hero (gradient), `width`/`height` on every `<img>` to prevent layout shift.

## Files

| File | Purpose |
| --- | --- |
| `index.html` | The landing page |
| `style.css` | Mobile-first stylesheet, 2 breakpoints |
| `README.md` | These notes |

## How to run

Double-click `index.html`. Resize across 600px/900px; toggle the hamburger
menu under 900px; Tab through every interactive element.

## Practice ideas

1. Add a fourth section ("Pricing") using the Day 10 grid + Day 08 box model card pattern.
2. Create a dark version by flipping ~10 color variables — a preview of the themes' dark mode.
3. Translate all visible text to Bangla and add `lang="bn"` where needed.
4. Run Lighthouse yourself (run it yourself — the numbers are yours to record, not mine).
