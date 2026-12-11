# Day 02 — Headings, paragraphs, links, images, lists, attributes

**Topic:** The everyday text tags, working links and images, and the attributes that configure them.
**Course unit:** HTML module (course outline days 1–5) · day 2 of 5.
**Reuses:** day 01 (document skeleton, charset, viewport, title).

---

## What I built

`index.html` — one page that demonstrates:

- all six heading levels used sensibly (not skipped),
- paragraphs with `strong`, `em`, `br` and `hr`,
- links: internal page, external page, `mailto:`, `tel:`, `target="_blank"` with `rel="noopener noreferrer"`,
- images from `picsum.photos` (free placeholder service) with `alt`, `width`, `height` and a figure/figcaption caption,
- unordered, ordered and nested lists,
- global attributes used on real elements: `id`, `class`, `title`, `lang`, `dir`.

## Key concepts

- **Headings are an outline:** `h1` once per page, then `h2`…`h6` in order — search engines and screen readers read that outline to understand the page.
- **`<p>` holds one block of text**; use `<br>` only for line breaks inside a poem or address, never to fake paragraphs.
- **Links need three things:** `href` (where), meaningful text (what), and correct `rel` when `target="_blank"` is used so the new tab cannot touch your page via `window.opener`.
- **Images need `alt`:** describe the picture for blind users and for when the file fails to load. Decorative images use `alt=""`.
- **Always set `width` and `height` on images:** the browser reserves the right space and the page does not jump while loading.
- **Lists communicate structure:** `ul` for unordered collections, `ol` for sequences, and lists may nest inside list items.
- **Attributes are `name="value"` pairs** written inside the opening tag; global attributes (`id`, `class`, `title`, `lang`) work on every element.
- **`id` = one unique name per page, `class` = reusable label** you can style from day 06 onwards.

## Files

| File | Purpose |
| --- | --- |
| `index.html` | Demonstrates every tag of this day, with comments |
| `README.md` | These notes |

## How to run

Double-click `index.html`. Images come from `picsum.photos`, so they need an
internet connection; the rest of the page works offline.

## Practice ideas

1. Write a "Contact me" block with a `mailto:` and a `tel:` link using your own dummy number (`01XXXXXXXXX`).
2. Nest a shopping list two levels deep (groceries → fruit → apples) and view it in the browser.
3. Swap one image's `alt` for `alt=""` and run a screen reader / accessibility panel to feel the difference.
4. Validate the page at validator.w3.org and fix every warning it reports.
