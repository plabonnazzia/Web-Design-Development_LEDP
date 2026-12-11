# Day 06 — CSS syntax, ids, classes, div/span

**Topic:** How CSS is written and attached to HTML; the selectors you will use every day.
**Course unit:** CSS module (course outline days 6–12) · day 1 of 7.
**Reuses:** day 02 (ids/classes on elements), day 05 (resume structure to style later).

---

## What I built

- `index.html` — a page that shows each selector type live: element selector, `.class`, `#id`, grouped selectors, an inline `style` attribute (and why to avoid it), plus `div` (block container) vs `span` (inline marker) demos.
- `style.css` — the external stylesheet, loaded with `<link>`; contains heavily commented rules in a consistent order (selector → declarations → values).

## Key concepts

- **A CSS rule = selector + block:** `p { color: navy; }` — the selector targets elements, declarations are `property: value;` pairs ending with semicolons.
- **Three ways to attach CSS:** external file (best), `<style>` in head (ok for one-page demos), inline `style=""` (last resort — mixes structure with presentation).
- **Class `.box` vs id `#main`:** classes are reusable and win the "one id per page" rule; ids are unique and also anchor `href="#target"` links.
- **Specificity:** element `p` (0,0,1) < class `.box` (0,1,0) < id `#main` (0,1,0 + 100) < inline style (wins always). Same specificity → last rule wins.
- **Grouping:** `h1, h2, h3 { font-family: sans-serif; }` applies one declaration to many selectors.
- **`div` is a block-level box, `span` is an inline marker** — wrap chunks of content for styling/layout without adding visual meaning.
- **External stylesheet keeps one source of truth:** one `<link rel="stylesheet" href="style.css">` in `<head>`, cached by the browser for the next page.
- **Comments:** `/* like this */` — the browser ignores them; use them to study.

## Files

| File | Purpose |
| --- | --- |
| `index.html` | Selector playground |
| `style.css` | Commented stylesheet for the page |
| `README.md` | These notes |

## How to run

Double-click `index.html` (keep `style.css` in the same folder — the browser
loads it over `file://` without any server).

## Practice ideas

1. Add a `.highlight` class and apply it to three different elements.
2. Give one element both a class and an id with different colors; predict the winner, then check in DevTools.
3. Move an inline `style` into the external file as a class and confirm the page looks identical.
4. Write a grouped selector that styles `h2` and `p` at once.
