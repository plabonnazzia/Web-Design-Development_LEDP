# Day 24 — jQuery plugins: Owl Carousel, Isotope, counters, popup

**Topic:** Standing on the shoulders of open-source plugins — carousel, filterable grid, animated counters and lightbox.
**Course unit:** JavaScript & jQuery module (course outline days 18–25) · day 7 of 8.
**Reuses:** day 23 (jQuery ready/selectors/events), day 13 (CDN + SRI pattern), day 16 (Bootstrap carousel concept).

---

## What I built

`index.html` + `style.css` + `script.js` — four plugin demos in one page, all
loaded from public CDNs with **real computed SRI hashes**:

1. **Owl Carousel 2.3.4** — a responsive image slider (picsum placeholders) with arrows, dots, `loop` and breakpoint settings.
2. **Isotope 3.0.6** — a filterable portfolio grid (`data-category` + filter buttons, `layoutMode: 'fitRows'`).
3. **Counter-Up 1.0.0 + jQuery Waypoints 4.0.1** — numbers that animate when scrolled into view (the counters show *course facts*: 50 days, 25 exercises, 7 planned projects — no invented metrics).
4. **Magnific Popup 1.2.0** — click-to-zoom image lightbox with gallery navigation.

## Key concepts

- **A jQuery plugin just extends `$.fn`:** `$('.x').owlCarousel({…})` works because Owl attached a method to the jQuery object — same chaining style you learned on Day 23.
- **Initialize once, after the DOM is ready:** plugins read the markup and rewrite it; call the initializer *after* elements exist, and *after* all their CSS/images are declared.
- **Options objects configure behaviour:** `{ items: 3, loop: true, nav: true }` — every plugin documents its option names; read the docs before guessing.
- **Isotope's contract:** each item carries a `data-category`, filters are selectors like `'.web'` or `'*'`, and you call `$grid.isotope({ filter: … })` on button clicks (wired with Day 23's `.on`).
- **Waypoints = "run code when an element scrolls into view"** — that's the trigger Counter-Up needs; `triggerOnce: true` means the animation runs a single time.
- **Lightbox UX:** Magnific intercepts the link click, shows the image full-screen, supports gallery next/prev and `Esc` — always give links real `alt` text on the `<img>` inside.
- **SRI matters:** every `<script>`/`<link>` above carries `integrity="sha384-…"`, so a tampered CDN response is refused by the browser.
- **Licensing honesty (important):** these plugins are *linked*, never vendored — our repo code stays MIT; the plugins keep their own licenses: jQuery/Owl/Waypoints/Magnific = **MIT**, Isotope = **GPLv3 (or commercial)**, Counter-Up = **GPLv2**. Nothing premium/paid is used.

## Files

| File | Purpose |
| --- | --- |
| `index.html` | Four plugin demos (CDN + SRI) |
| `style.css` | Layout for grid/carousel/counter sections |
| `script.js` | Initializations and filter wiring |
| `README.md` | These notes |

## How to run

Double-click `index.html` — **internet required** (5 CDNs + picsum). Test:
carousel arrows/dots, grid filters, scroll down to trigger the counters, click
a gallery image and navigate with arrows/`Esc`.

## Practice ideas

1. Add a `responsive: { 0: { items: 1 }, 600: { items: 3 } }` block and test at phone width.
2. Add a "Design" category button to Isotope with 3 matching items.
3. Change Counter-Up's `time: 2000` and feel the slower count.
4. Swap Magnific `type: 'image'` for an iframe popup of a local HTML file.
