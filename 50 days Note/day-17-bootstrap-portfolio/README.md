# Day 17 — Project: portfolio page (Bootstrap 5)

**Topic:** Bootstrap module capstone — a complete responsive personal portfolio built from Bootstrap components plus one small stylesheet.
**Course unit:** Bootstrap 5 module (course outline days 13–17) · day 5 of 5 (module project).
**Reuses:** day 13 (grid/utilities), day 14 (forms, images), day 15 (navbar + modal), day 16 (carousel/accordion-lite: progress + list group), day 12 (landing-page structure).

---

## What I built

A one-page **portfolio site for a fictional junior web designer** ("Nusrat
Jahan — demo"), assembled almost entirely from Bootstrap classes with a small
`style.css` for the two things Bootstrap doesn't provide (hero gradient
tweaks, card hover):

- sticky responsive navbar with dropdown + modal contact form (day 15 pattern),
- hero with call-to-action buttons,
- **services** (3 cards), **skills** (progress bars), **portfolio** (6-item
  grid with category badges), **experience** (timeline-style list group),
- **about** with a picsum portrait, **contact** form (demo, `action="#"`),
- dark footer with dummy contact details.

**Honesty:** person, links, phone (`01XXXXXXXXX`) and every project title are
demo data; no clients, awards, metrics or testimonials are claimed.

## Key concepts (module recap)

- **Components first, custom CSS second:** ~90% of the page is utility classes — the stylesheet only adds a gradient and a hover lift, exactly how you should work in real projects.
- **The page is a grid of `row`/`col` sections** inside one `container` — the same rhythm WordPress themes will repeat in their templates.
- **Interactive parts reuse Day 15/16 wiring:** dropdown, modal, accordion-free progress/list-group demos — all data-attribute driven.
- **Forms are visual demos only:** `action="#"` + native `required` — server handling belongs to Day 34 and the WordPress projects.
- **Mobile-first check:** works at 320px (stacked columns), improves at 768/992/1200px; the nav collapses under 992px.
- **Images:** picsum placeholders with explicit `width`/`height` (no layout shift) and meaningful `alt`.
- **Landmarks and headings:** one `h1`, section `h2`s, `header`/`main`/`footer`, labelled nav — a11y baseline for the whole course.

## Files

| File | Purpose |
| --- | --- |
| `index.html` | The portfolio page |
| `style.css` | Small custom additions (gradient hero, card hover) |
| `README.md` | These notes |

## How to run

Double-click `index.html` — internet needed (Bootstrap CDN + Google Fonts
optional + picsum images). Test the nav at <992px, open the modal, tab through
the form.

## Practice ideas

1. Add a filter row above the portfolio grid (pure JS — preview of Day 25).
2. Duplicate the page as `bn.html` with `lang="bn"` and Bangla copy.
3. Replace the modal contact form with a `mailto:` link and compare UX.
4. Run Lighthouse yourself and record results in *your* notes (empty table in `screenshots/README.md`).
