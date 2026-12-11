# Slicing plan — Header + Hero

> Source: `../day-26-design-basics/design-spec.md` · Demo scenario, no real client.
> Order: this is slice 1 of 4 (header+hero → body+sidebar → footer → polish).

## 1. Region inventory

| # | Region | Spec reference | Build day |
| --- | --- | --- | --- |
| H1 | Sticky header bar (72px) | §4 "Header" | Day 29 |
| H1a | Brand: logo mark + wordmark | asset #1 `logo.svg` | Day 29 |
| H1b | Primary nav (5 links) | §4, component "button" | Day 29 |
| H1c | Header CTA button ("Admission") | §5 button primary | Day 29 |
| H1d | Mobile toggler (<992px) | §1 breakpoints | Day 29 |
| R1 | Hero background gradient | §2 `#0B3D91 → #1D4ED8` | Day 29 |
| R2 | Hero copy: eyebrow, h1, lead | §3 type scale | Day 29 |
| R3 | Hero actions: primary + outline buttons | §5 | Day 29 |
| R4 | Hero image (5 columns) | asset #3 | Day 29 |

## 2. DOM sketch (semantic order = reading order)

```html
<header class="site-header">          <!-- sticky, 72px -->
  <a class="brand" href="#">logo + "Shikkha Coaching"</a>
  <nav aria-label="Primary">
    <ul> Home · Courses · Teachers · Notices · Contact </ul>
  </nav>
  <a class="btn btn-primary" href="#admission">Admission</a>
  <button class="toggler" aria-expanded="false" aria-controls="primary-nav">…</button>
</header>
<main>
  <section class="hero">
    <div class="hero-copy">
      <p class="eyebrow">Demo coaching centre · Chattogram</p>
      <h1> admission open for 2026 batch </h1>   <!-- one h1 per page -->
      <p class="lead">…</p>
      <div class="hero-actions"> primary btn + outline btn </div>
    </div>
    <div class="hero-media">
      <img src="picsum…" width="720" height="540" alt="…">
    </div>
  </section>
</main>
```

## 3. Bootstrap class mapping (day 13 + 15 patterns)

| Spec item | Classes |
| --- | --- |
| Header shell | `navbar navbar-expand-lg sticky-top` + custom `--primary` bg (or `navbar-dark bg-dark` mapped to `#0B3D91`) |
| Container | `container` (1140 at `xl`, matches spec) |
| Nav links | `nav-link` + `active` on current page |
| CTA | `btn btn-warning fw-semibold` (Bootstrap `#F59E0B` = our accent) |
| Hero grid | `row align-items-center g-5` · copy `col-lg-7` · media `col-lg-5` |
| Eyebrow | `text-uppercase small fw-bold letter-spaced` (custom letter-spacing 0.08em) |
| Buttons | `btn btn-warning` + `btn-outline-light` |
| Image | `img-fluid rounded shadow` + explicit `width`/`height` attrs |

## 4. Asset decisions (licensing-safe)

| Spec asset | Demo substitute |
| --- | --- |
| `logo.svg` | Inline SVG book-mark + text wordmark (`currentColor`) |
| `hero-illustration` 720×540 | `https://picsum.photos/seed/shikkha-hero/720/540` |
| `favicon.svg` | Inline SVG data-URI (open book) |

No PSD/screenshot exports exist in this repo — this substitution table *is*
the export list for this slice.

## 5. Breakpoint behaviour

| Width | Header | Hero |
| --- | --- | --- |
| ≥992px (`lg`) | Inline nav + CTA | 7/5 split, image right |
| 768–991px (`md`) | Collapsed toggler | 7/5 split, tighter padding |
| <768px | Collapsed toggler, full-width menu | Stacked: copy first, image below, 48px padding |
| 320px | No horizontal scroll; buttons stack (`d-grid gap-2` or wrap) | `img-fluid` scales; h1 30px per spec |

## 6. States checklist

- [ ] Link hover → underline or `--accent` color; focus → 3px `#F59E0B` ring (spec §7).
- [ ] Toggler: `aria-expanded` flips true/false; menu opens with no layout jump.
- [ ] Sticky header: no content hidden underneath → `scroll-margin-top: 72px` on anchors.
- [ ] Buttons: default / hover / active / disabled styles from spec §5.
- [ ] Hero image: reserved space via `width`/`height` (no CLS).

## 7. Acceptance criteria (tick while building — day 29)

1. `h1` appears exactly once and matches spec §3 sizes at 1440 / 768 / 320px.
2. Every nav item is Tab-reachable; focus ring visible on each.
3. No horizontal scrollbar at 320px width.
4. Header stays visible when scrolling (sticky) and does not cover anchor targets.
5. All asset URLs load (or degrade to solid gradient background if offline).
6. HTML validates with the repo's `.htmlvalidate.json` (0 errors).
