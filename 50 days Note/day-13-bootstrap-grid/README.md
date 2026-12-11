# Day 13 — Bootstrap 5: grid, typography, utilities

**Topic:** The 12-column responsive grid, Bootstrap's type scale, and the utility classes that replace hundreds of custom CSS lines.
**Course unit:** Bootstrap 5 module (course outline days 13–17) · day 1 of 5.
**Reuses:** day 10 (grid/flex concepts behind the Bootstrap grid), day 07 (typography, contrast).

---

## What I built

`index.html` — a single Bootstrap 5.3.3 page (loaded from the cdnjs CDN with
real `integrity` hashes) demonstrating:

- `container` vs `container-fluid`, `row`, `col-*` with the four breakpoints,
- type scale: `display-*`, `lead`, `h1–h6`, `small`, `text-muted`, `blockquote`,
- utilities: spacing (`m-*`/`p-*`), flex helpers (`d-flex`, `justify-content-*`,
  `align-items-*`, `gap-*`), colors (`bg-*`, `text-*`), borders, `rounded`,
  `shadow`, responsive display (`d-none d-md-block`), truncation,
- a Bangla sample set in **Hind Siliguri** so both scripts look right.

## Key concepts

- **Bootstrap's grid = 12 columns per row:** `col-md-4` means "take 4 of 12 columns from the `md` breakpoint up"; below that breakpoint columns stack full-width.
- **Breakpoints are min-width:** `col-sm` (≥576px), `col-md` (≥768px), `col-lg` (≥992px), `col-xl` (≥1200px), `col-xxl` (≥1400px) — mobile-first, like Day 11.
- **`container` centers content with a max-width per breakpoint; `container-fluid` spans the full width** — pick per section, not per site.
- **Always put columns inside a `row`:** the row cancels the container's negative gutters so padding lines up (negative margins + gutters is how Bootstrap keeps alignment).
- **Utilities are single-purpose classes:** `d-flex justify-content-between align-items-center gap-3` reads like a sentence — compose, don't override.
- **Spacing scale:** `m`/`p` + side (`t b s e x y`) + size (`0–5`, plus `auto`): `mt-4`, `px-3`, `mb-auto`. The `s`/`e` names are logical (start/end) and flip in RTL.
- **Typography utilities change scale without touching CSS:** `fs-1…fs-5`, `fw-bold`, `fst-italic`, `text-truncate`, `text-wrap`, `lh-lg`.
- **Accessibility built in:** Bootstrap's color tokens (`bg-body-tertiary`, `text-body`) keep contrast safe; still write real `alt`, headings in order, and semantic markup around the classes.

## Files

| File | Purpose |
| --- | --- |
| `index.html` | Grid, typography and utility demos (CDN + SRI) |
| `README.md` | These notes |

## How to run

Double-click `index.html` — **internet required** (Bootstrap CSS/JS load from
cdnjs; the `integrity` attributes are real, computed hashes, so a tampered CDN
file would be rejected). Resize across 576/768/992/1200px to watch the columns.

## Practice ideas

1. Build a 3-column feature row that stacks to 1 column on phones (`col-12 col-md-4`).
2. Recreate Day 12's hero using only Bootstrap utilities (`bg-dark text-white p-5 rounded-3`).
3. Replace every `text-center` with `text-md-start text-lg-center` and observe the shift.
4. Use `d-none d-lg-block` to hide a sidebar on small screens — then justify why that hurts phone users.
