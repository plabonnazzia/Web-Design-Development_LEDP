# Day 14 — Bootstrap 5: tables, forms, buttons, images

**Topic:** Bootstrap's pre-styled data tables, complete form controls, button system and image helpers.
**Course unit:** Bootstrap 5 module (course outline days 13–17) · day 2 of 5.
**Reuses:** day 03 (table/form markup), day 13 (grid, utilities, CDN + SRI pattern).

---

## What I built

`index.html` — one page with four demo blocks:

1. **Tables:** `table-striped`, `table-hover`, `table-bordered`, `table-dark`, and the `table-responsive` wrapper that turns wide tables into horizontal scrollers on phones.
2. **Forms:** text/email/select/textarea with `form-control` + `form-label`, `input-group` addon, `form-check` radios/checkboxes, `form-text` hints, and a *static* `is-invalid` + `invalid-feedback` state (no JS submission — processing comes on Day 34).
3. **Buttons:** the color/outline matrix, sizes (`btn-sm/lg`), `btn-group`, `disabled`, and full-width `w-100`.
4. **Images:** `img-fluid`, `rounded`, `figure` with `figcaption`, and `img-thumbnail`.

## Key concepts

- **Wrap wide tables in `.table-responsive`:** the wrapper scrolls horizontally per breakpoint (`table-responsive`, `-md`, `-lg`…) instead of breaking the page layout.
- **Every form control needs three partners:** `<label class="form-label" for>`, the control with `form-control`/`form-select`, and (when useful) `<div class="form-text">` for hints — screen readers and sighted users both benefit.
- **`input-group` composes addons:** prefix/suffix spans (`input-group-text`) attach visually without extra markup gymnastics.
- **Validation UI is a two-class pattern:** `is-invalid` on the control + `invalid-feedback` sibling — Bootstrap shows the message only when the class exists; server-side validation (Day 34) adds these classes after checking input.
- **Buttons: one system, three states:** solid (`btn-primary`), outline (`btn-outline-primary`), and `disabled` (never rely on color alone — the `disabled` attribute also stops clicks and announces to assistive tech).
- **`btn-group` is layout, not style:** buttons inside still keep individual roles; keep them related (`aria-label` on icon-only groups).
- **`img-fluid` = `max-width: 100%; height: auto`** — the Day 11 lesson as a class; always keep `width`/`height` attributes to reserve space.
- **Figures are the semantic image unit:** `figure > img + figcaption` pairs a picture with its caption for assistive tech.

## Files

| File | Purpose |
| --- | --- |
| `index.html` | Tables, forms, buttons, images demos (CDN + SRI) |
| `README.md` | These notes |

## How to run

Double-click `index.html` — internet required (Bootstrap CDN). Try submitting
the demo form: the browser blocks it on the `required` field; the `is-invalid`
state below is purely presentational.

## Practice ideas

1. Add a `table-responsive-lg` wrapper around the fee table and test at 320px.
2. Build an input group with a `@example.com` suffix for email.
3. Create a `btn-group` toolbar with 3 outline buttons and an `aria-label`.
4. Convert one plain `<img>` into a `<figure>` with a real caption.
