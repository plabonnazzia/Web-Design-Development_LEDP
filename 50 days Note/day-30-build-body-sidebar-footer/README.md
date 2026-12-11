# Day 30 — Build: body, sidebar, footer

**Topic:** Slices 2 and 3 — notice board with date badges, course & teacher grids, CTA band, sidebar widget and the three-column footer.
**Course unit:** PSD-to-HTML module (course outline days 26–31) · day 5 of 6.
**Reuses:** day 29 (header + hero markup copied forward), day 27/28 (the plans being executed), day 16 (component patterns), day 26 (tokens).

---

## What I built

The coaching-center page grows from slice 1 to slices 1–3:

- **Notice board (8+4):** list of notice items with `<time>` date badges; a tiny inline script flags items from the **last 7 days** with the `NEW` badge — *the same rule the WordPress plugin will implement in PHP* (project 01).
- **Sidebar `aside`:** quick facts (dummy hours, phone, address) labelled with `aria-label`.
- **Course grid:** 3 cards → 2 → 1 with picsum images, dummy fees clearly marked `(demo)`.
- **Teacher grid:** 4 → 2 → 1 cards with dummy qualifications.
- **CTA band:** full-bleed `--primary` background, contained content, gold button.
- **Footer:** 3 columns (brand / quick links / contact) → stacked below `md`, dark `--primary-dark` bg, demo disclaimer.

## Key concepts

- **The NEW-badge rule is a business rule:** `date >= today − 7 days`. Static template: 5 lines of JS; later: PHP in `shikkha-core`. Writing the rule down once (day 28) means both implementations agree.
- **`<time datetime="YYYY-MM-DD">` is semantic time** — machines parse it; the visible text can be "08 Dec" without losing meaning.
- **Lists are lists:** notices use `<ul>/<li>`, not a pile of `<div>`s — screen readers announce "list, 4 items".
- **Cards get `h-100` in Bootstrap rows** so equal-height rows don't need custom CSS (day 10 flexbox lesson, framework-packaged).
- **Full-bleed bands:** background on the `<section>`, content in `.container` — never stretch the container itself (breaks the 1140 spec).
- **`aside` + `aria-label`** makes the sidebar a navigable landmark without overusing `<nav>` (which is reserved for navigation links).
- **Footer link colour on dark** must stay ≥4.5:1 — spec §4 gives `#E2E8F0` on `#082C6B` (≈9:1 ✓).
- **Reuse by copy is intentional here:** days 29→30→31 progressively assemble one template; in the WordPress project this becomes header.php/footer.php (single source of truth instead).

## Files

| File | Purpose |
| --- | --- |
| `index.html` | Full page: header/hero (from day 29) + body + sidebar + footer |
| `style.css` | Day-29 tokens + section/footer styles |
| `README.md` | These notes |

## How to run

Double-click `index.html` (internet for CDN/picsum/fonts). Check: NEW badges
appear only on recent demo dates, grids collapse at the spec breakpoints,
footer stacks below 768px, and everything still passes the day-27 criteria.

## Practice ideas

1. Add a second notice dated 30 days ago and confirm it gets *no* badge.
2. Convert the teacher grid to `grid-template-columns: repeat(auto-fit, minmax(220px, 1fr))` (day 10) and compare.
3. Give each course card a "Details" link and build `course.html` next.
4. Re-run the acceptance checklist from day 28's plan.
