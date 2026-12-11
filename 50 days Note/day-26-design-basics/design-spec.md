# Design Spec — "Shikkha Coaching" website (demo)

> **Demo scenario, no real client.** This specification guides days 27–31 of the
> Digital Bangladesh Web Design Course (2020) and becomes the visual base of
> `projects/01-coaching-center`. All content is dummy data.

## 1. Canvas & grid

| Item | Value |
| --- | --- |
| Design canvas | 1440 × (long scroll), desktop-first artboard |
| Content container | 1140px max-width, centered, 16px side padding below 1140 |
| Grid | 12 columns |
| Column width | 65px |
| Gutter | 30px (15px each side of a column) |
| Math check | 12 × 65 + 11 × 30 = 780 + 330 = **1110** … container adds 15px outer padding per side → 1140 total |
| Breakpoints | `sm ≥576` · `md ≥768` · `lg ≥992` · `xl ≥1200` (Bootstrap 5 defaults) |
| Base spacing unit | 8px (scale: 4, 8, 16, 24, 32, 48, 64, 96) |

**Column usage map (desktop):**

| Section | Columns |
| --- | --- |
| Header bar | 12 (brand 3 · nav 6 · CTA 3) |
| Hero | 12 (text 7 · image 5) |
| Notice board | 8 (list) + 4 (sidebar widget) |
| Course grid | 3 × 4 columns (3 cards per row) |
| Teacher grid | 4 × 3 columns (4 cards per row) |
| Footer | 12 → 4 + 4 + 4 |

## 2. Palette (roles + contrast)

| Token | Hex | Role | Notes |
| --- | --- | --- | --- |
| `--primary` | `#0B3D91` | Nav bar, headings, links | White text on it: 8.6:1 ✓ AA |
| `--primary-dark` | `#082C6B` | Hover states, footer bg | |
| `--accent` | `#F59E0B` | Primary CTA buttons only | Dark text `#1A202C` on it: 9.3:1 ✓ |
| `--success` | `#16A34A` | "New" badges, pass status | |
| `--danger` | `#DC2626` | Errors, "closed" labels | |
| `--ink` | `#1A202C` | Body text on light | 14.9:1 on white ✓ |
| `--muted` | `#4A5568` | Secondary text | 7.5:1 on white ✓ |
| `--line` | `#E5EAF0` | Borders, dividers | |
| `--surface` | `#FFFFFF` | Cards, content bg | |
| `--surface-alt` | `#F5F7FA` | Alternating sections | |

**Dark mode tokens (defined for the WP theme):**

| Token | Hex |
| --- | --- |
| `--bg` | `#0F172A` |
| `--surface` | `#1E293B` |
| `--text` | `#E2E8F0` |
| `--primary` | `#60A5FA` (lightened for dark bg) |

## 3. Typography

| Use | Font | Fallback | Size / line-height (desktop → mobile) |
| --- | --- | --- | --- |
| H1 (hero) | Poppins 700 | system-ui | 44px / 1.2 → 30px |
| H2 (section) | Poppins 600 | system-ui | 32px / 1.3 → 24px |
| H3 (card) | Poppins 600 | system-ui | 20px / 1.4 → 18px |
| Body | Poppins 400 | system-ui | 16px / 1.6 (both) |
| Small / meta | Poppins 400 | system-ui | 14px / 1.5 |
| **Bangla H1/H2** | Hind Siliguri 600 | system-ui | 40px → 28px |
| **Bangla body** | Hind Siliguri 400 | system-ui | 17px / 1.7 |

- Letter-spacing: `0` for body, `-0.01em` for large headings, `0.08em` uppercase for eyebrows.
- Google Fonts request: `Poppins:400,600,700` + `Hind Siliguri:400,600` with `display=swap`.

## 4. Section heights & rhythm (desktop → mobile)

| Section | Height / padding | Notes |
| --- | --- | --- |
| Header | 72px fixed, `sticky-top` | Shrinks to 60px on scroll (optional) |
| Hero | min 480px (target ~520px), 64px inner padding | bg: gradient `#0B3D91 → #1D4ED8` |
| Notice strip | auto, 48px vertical padding | date badge 56×56px |
| Courses | 64px vertical padding | 3 cards/row → 2 (`md`) → 1 (`sm`) |
| Teachers | 64px padding, `--surface-alt` bg | 4/2/1 cards |
| Admission CTA | 96px vertical, `--primary` bg | full-bleed band |
| Footer | auto (~260px desktop), 48px padding | 3 columns → stacked |

Mobile rules: hero `auto` + 48px padding; all grids collapse per breakpoint;
section padding halves (32px) below 768px.

## 5. Component recipes

- **Button primary:** bg `--accent`, text `#1A202C`, radius 8px, padding 12×24, Poppins 600; hover brightness +10%.
- **Button outline:** 2px `--primary` border, transparent bg, hover fills `--primary`/white.
- **Card:** bg `--surface`, 1px `--line` border, radius 12px, padding 20px, shadow `0 1px 3px rgba(16,35,63,.08)`; hover translateY(-4px).
- **Notice "New" badge:** bg `--success`, white text, radius 999px, 12px uppercase — shown when item date ≥ today−7 days.
- **Form input:** height 44px, 1px `--line` border, radius 8px; focus ring 3px `#F59E0B` offset 2px (visible focus, day 11).

## 6. Asset export list (from the design file)

> Licensing rule: no copyrighted stock — demo build uses **picsum.photos**
> placeholders + inline SVG/emoji icons instead of exported bitmaps.

| # | Asset | Size | Format | Used in | Demo substitute |
| --- | --- | --- | --- | --- | --- |
| 1 | `logo.svg` | 160×40 | SVG | Header, footer | text + inline SVG mark |
| 2 | `logo-light.svg` | 160×40 | SVG | Footer (dark bg) | same, `currentColor` |
| 3 | `hero-illustration` | 720×540 | PNG@2x | Hero right column | `picsum.photos/seed/shikkha-hero/720/540` |
| 4 | `course-*.jpg` ×6 | 640×400 | JPG | Course cards | `picsum.photos/seed/course-N/640/400` |
| 5 | `teacher-*.jpg` ×4 | 400×400 | JPG | Teacher cards | `picsum.photos/seed/teacher-N/400/400` |
| 6 | `icon-*.svg` ×8 | 32×32 | SVG | Feature list, buttons | emoji + inline SVG |
| 7 | `og-image.jpg` | 1200×630 | JPG | Social preview | `picsum.photos/seed/og/1200/630` |
| 8 | `favicon.svg` | 32×32 | SVG | Tab icon | inline SVG data URI |

## 7. Accessibility contract (applies to every slice)

- One `h1` per page; heading levels never skip.
- All images need `alt` (empty only when decorative).
- Focus visible: 3px `#F59E0B` outline, 2px offset — everywhere.
- Color never the only signal (e.g. "New" badge has text, errors have icons + text).
- Keyboard: nav, dropdowns, forms fully operable without a mouse.
