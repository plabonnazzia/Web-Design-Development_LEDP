# Day 31 — Project: complete responsive HTML template (base of project 01)

**Topic:** PSD-to-HTML module capstone — the finished, polished, responsive coaching-center template that `projects/01-coaching-center` rebuilds as a WordPress theme.
**Course unit:** PSD-to-HTML module (course outline days 26–31) · day 6 of 6 (module project).
**Reuses:** day 29 (header/hero), day 30 (body/sidebar/footer), day 26 (`design-spec.md`), day 28 (asset list), day 11 (responsive habits), day 22 (badge script).

---

## What I built

The **complete static template** — every slice assembled and polished:

- skip link → sticky header (inline-SVG brand, ARIA-wired collapse nav) → gradient hero (EN + BN copy) → notice board with 7-day NEW-badge rule + labelled sidebar → course grid (3/2/1) → teacher grid (4/2/1) → full-bleed admission CTA → **contact section with demo form** → 3-column footer.
- Full document head: charset, viewport, description, `og:` tags, inline-SVG favicon, Google Fonts (Poppins + Hind Siliguri), Bootstrap 5.3.3 CDN with SRI.
- `script.js`: NEW-badge rule (same rule as project 01's PHP) + scroll-spy for the active nav link.
- `style.css`: design-spec tokens and all component styles; mobile-first media queries at 576/768/992.

**Honesty:** demo scenario, no real client — every fee, name, phone and address is dummy and marked as such.

## Key concepts (module recap)

- **Spec → plan → build, in that order:** this file exists because days 26/27/28 wrote the spec and the slicing plans first; nothing here was invented while coding.
- **One template, many surfaces:** alternating `--surface` / `--surface-alt` sections, one card component reused for courses and teachers, one button system — consistency is the design.
- **Business rules are portable:** the JS `date >= today − 7 days` badge rule becomes PHP in `shikkha-core` with identical behaviour — portability beats cleverness.
- **Progressive accessibility layer:** skip link, landmarks (`header/main/footer/aside/nav`), `aria-current` on the active link, `aria-live`-free static content, visible focus everywhere, contrast-checked palette.
- **Responsive QA checklist (run it):** 320 / 576 / 768 / 992 / 1200 / 1440 px — no horizontal scroll, no overlapping text, tap targets ≥44px, images never stretch.
- **This is the theme's front-page.php preview:** every section maps to a future WordPress template part (header.php, front-page sections, sidebar.php, footer.php) — see `projects/01-coaching-center` for the port.
- **Placeholders are documented:** picsum seeds match `day-28/asset-export-list.md` exactly, so replacing them later touches one table.

## Files

| File | Purpose |
| --- | --- |
| `index.html` | The complete template |
| `style.css` | Full stylesheet (spec tokens + components + responsive) |
| `script.js` | NEW-badge rule + nav scroll-spy |
| `README.md` | These notes |

## How to run

Double-click `index.html` (internet for CDN/fonts/picsum). Run the module QA:

1. ☐ 320px: no horizontal scroll, buttons stack, nav collapses
2. ☐ 768px: courses 2-up, teachers 2-up, footer stacked
3. ☐ 992px: nav inline, all grids at full column counts
4. ☐ Keyboard: skip link works, every control focus-visible
5. ☐ NEW badges: only notices within 7 days of *your current date*
6. ☐ `html-validate` passes; all local references resolve

## Practice ideas

1. Build `courses.html` + `notices.html` reusing this header/footer (first multi-page site).
2. Add a dark-mode toggle using day 26's dark tokens (preview of the WP themes).
3. Print the page (`Ctrl+P`) and clean up the print layout.
4. Port the whole template to `projects/01-coaching-center/theme/` — compare line counts.
