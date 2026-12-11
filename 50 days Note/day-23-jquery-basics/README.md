# Day 23 — jQuery: syntax, selectors, effects

**Topic:** The classic JavaScript library — shorter selection and DOM code, plus built-in effects.
**Course unit:** JavaScript & jQuery module (course outline days 18–25) · day 6 of 8.
**Reuses:** day 22 (DOM and events — the same tasks, now in jQuery), day 13 (Bootstrap CDN + SRI pattern).

---

## What I built

- `index.html` — loads jQuery 3.7.1 from code.jquery.com with a real SRI hash, then a playground that mirrors Day 22's exercises in jQuery style: selector gallery, `.css/.addClass/.toggleClass/.attr/.val`, effects (`.hide/.show/.toggle/.fadeIn/.slideUp/.animate`), `.on('click')` handlers, and a counter app.
- `script.js` — everything wrapped in the ready function; heavy comments comparing each jQuery line to its vanilla equivalent from Day 22.

## Key concepts

- **`$(selector)` wraps DOM nodes in a jQuery object** — chainable, with 100+ methods; `$('#id')`, `$('.class')`, `$('tag')`, `$('li:first')`, `$('input[type="text"]')` all work (CSS selectors plus a few jQuery extras).
- **`$(document).ready(fn)` (or its shorthand `$(fn)`) runs after the DOM exists** — script placement at the end of `<body>` makes it optional, but keep the habit when scripts live in `<head>`.
- **Chaining is the style:** `$('#box').addClass('big').fadeIn(400).text('done')` — one statement, many steps, because each method returns the same jQuery object.
- **Get vs set:** `.text()` reads, `.text('new')` writes; same pattern for `.html()`, `.val()`, `.attr()`, `.css()`.
- **Effects:** `.show/.hide/.toggle`, `.fadeIn/.fadeOut/.slideToggle`, `.animate({ props }, ms)` — all accept a duration (`'slow'`, `400`) and a callback for sequencing.
- **`.on('click', handler)` is the standard event API** (replaces the removed `.click(fn)` shorthand for anything complex); it supports delegation: `$('ul').on('click', 'li', fn)`.
- **jQuery objects are array-like:** `.length`, `.each(function (i, el) { … })`, index access `$(el)[0]` returns the raw DOM node — escape hatch back to vanilla.
- **Why learn it in 2020's course:** thousands of legacy themes/plugins (including the Day 24 plugins) are built on jQuery; modern code may use vanilla/`fetch`, but reading jQuery is still a real job skill.

## Files

| File | Purpose |
| --- | --- |
| `index.html` | jQuery playground page (CDN + SRI) |
| `script.js` | Selectors, manipulation, effects, events — with vanilla equivalents in comments |
| `README.md` | These notes |

## How to run

Double-click `index.html` — internet required (jQuery CDN). Open the console:
each jQuery action logs a vanilla-JS equivalent for comparison.

## Practice ideas

1. Rewrite the Day 22 task-list add/delete entirely with `.on('click', 'li', …)` delegation.
2. Chain `.hide('slow').fadeIn('slow')` on the panel headings in sequence with callbacks.
3. Use `.each()` to log every `.panel` heading with its index.
4. Compare `$(':checkbox')` vs `$('input[type="checkbox"]')` — which is clearer?
