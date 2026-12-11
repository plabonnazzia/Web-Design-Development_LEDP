# Day 29 — Build: header and navigation (Bootstrap)

**Topic:** Implementing slice 1 of the slicing plan — sticky responsive header, brand, nav, CTA, and the hero region.
**Course unit:** PSD-to-HTML module (course outline days 26–31) · day 4 of 6.
**Reuses:** day 27 (the plan being executed), day 15 (navbar patterns), day 13 (grid), day 26 (design tokens).

---

## What I built

The first executable slice of the coaching-center template:

- **Sticky header:** inline SVG logo mark (no image file), wordmark, 5-link nav with `active` state, accent CTA button, Bootstrap collapse toggler below 992px (real `<button>` with `aria-expanded`/`aria-controls`).
- **Hero:** gradient per spec §2, eyebrow → `h1` → lead → two buttons (primary + outline), 7/5 column split with a picsum image carrying explicit `width`/`height`.
- **Slice-notes section** explaining what exists so far (honest content, not a TODO stub) and a minimal footer bar.

The page is built **directly from `day-27`'s acceptance criteria** — each criterion is listed in the README below so you can tick it while testing.

## Key concepts

- **Sticky header needs two supporting rules:** `position: sticky; top: 0` on the header **and** `scroll-margin-top: 72px` on anchor targets, or section headings hide under the bar.
- **The toggler must be a `<button>`** (day 23 lesson): it's keyboard-operable by default, announces as a button, and Bootstrap wires `data-bs-toggle="collapse"` to it.
- **`aria-controls` + `aria-expanded`** connect the button to the menu state — Bootstrap updates `aria-expanded` automatically when wired with data attributes.
- **Logo as inline SVG:** scales crisply, takes `currentColor` (works on light and dark backgrounds), zero requests, no licensing questions.
- **Hero image reservations:** `width="720" height="540"` attributes + `img-fluid` prevent layout shift (CLS) while the placeholder loads.
- **Spec → classes mapping stays visible:** the CSS custom properties at the top of `style.css` are literally design-spec.md §2, so auditing the build against the spec is a scroll, not a treasure hunt.
- **Buttons carry the accent sparingly:** spec says `--accent` is *CTA only* — one gold button in the header, one in the hero; everything else is outline/navy.

## Files

| File | Purpose |
| --- | --- |
| `index.html` | Header + hero slice (Bootstrap 5.3.3 CDN + SRI) |
| `style.css` | Design tokens + header/hero styles from the spec |
| `README.md` | These notes |

## How to run

Double-click `index.html` (internet for CDN/fonts/picsum). Then run the
**day-27 acceptance criteria** against it:

1. ☐ Single `h1`, spec sizes at 1440/768/320px
2. ☐ Every nav item Tab-reachable, focus ring visible
3. ☐ No horizontal scroll at 320px
4. ☐ Sticky header doesn't cover anchors (`scroll-margin-top` set)
5. ☐ Assets load; offline degrades to gradient
6. ☐ `html-validate` passes with the repo config

## Practice ideas

1. Add a "Courses ▾" dropdown to the nav using day 15's pattern.
2. Make the header shrink to 60px after 100px of scroll (5 lines of JS).
3. Add a `prefers-reduced-motion` guard if you introduce any animation.
4. Swap the hero image seed and confirm no layout shift (DevTools → Network → Slow 3G).
