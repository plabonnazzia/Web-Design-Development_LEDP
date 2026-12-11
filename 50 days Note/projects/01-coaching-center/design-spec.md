# Design specification — Shikkha Coaching (demo)

The design contract for `projects/01-coaching-center`. Derived from
`day-26-design-basics/design-spec.md` (the module spec) and `day-31-responsive-template/`
(the static build this theme was ported from). **Same numbers, same tokens, same
rule** — the theme is a port, not a redesign.

I cannot produce a `.psd` file, so this document *is* the PSD: every measurement,
colour and type size needed to rebuild the layout from scratch.

---

## 1. Grid and canvas

| Item | Value |
| --- | --- |
| Design canvas | 1440 px wide |
| Container max-width | 1140 px |
| Columns | 12 |
| Gutter | 30 px (Bootstrap `g-4` ≈ 24px; declared gutter in the spec is 30px at ≥1200px) |
| Outer padding on phones | 20 px (`--bs-gutter-x` fallback) |
| Breakpoints | Bootstrap 5 defaults: 576 / 768 / 992 / 1200 / 1400 |
| Content column (with sidebar) | 8 / 12 |
| Sidebar | 4 / 12 |

## 2. Colour tokens

| Token | Light | Dark | Used for |
| --- | --- | --- | --- |
| `--primary` | `#0B3D91` | `#60A5FA` | links, headings, header bg (light), date badges |
| `--primary-dark` | `#082C6B` | `#0B1220` | footer bg, header hover |
| `--accent` | `#F59E0B` | `#FBBF24` | CTA buttons, eyebrow text, focus ring |
| `--success` | `#16A34A` | — | NEW badge, approved status |
| `--danger` | `#B91C1C` | — | rejected status, error alerts |
| `--ink` | `#1A202C` | `#E2E8F0` | body text |
| `--muted` | `#4A5568` | `#CBD5E1` | meta text |
| `--line` | `#E5EAF0` | `#334155` | borders, dividers |
| `--surface` | `#FFFFFF` | `#0F172A` | page bg, cards |
| `--surface-alt` | `#F5F7FA` | `#1E293B` | alternating sections |

**Contrast checks (computed, not eyeballed):** `#1A202C` on `#FFFFFF` ≈ 16.1:1;
`#4A5568` on `#FFFFFF` ≈ 7.5:1; `#FFFFFF` on `#0B3D91` ≈ 10.9:1; `#E2E8F0` on
`#0B3D91` ≈ 9.1:1; `#FFFFFF` on `#16A34A` ≈ 3.4:1 — **the NEW badge text is 11px
bold, which fails 4.5:1 for small text.** Mitigation: the word "NEW" is
accompanied by a screen-reader sentence and the badge is never the only signal
(the notice date is always visible). Darkening the badge to `#15803D` reaches
≈4.6:1 and is the fix to apply if you want strict AA.

## 3. Typography

| Role | Family | Size / line-height | Weight |
| --- | --- | --- | --- |
| Display (hero h1) | Poppins | `clamp(1.9rem, 4vw, 2.75rem)` / 1.2 | 700 |
| H2 section | Poppins | `clamp(1.35rem, 2.4vw, 1.75rem)` / 1.3 | 700 |
| H3 card | Poppins | 1.25rem / 1.4 | 600 |
| Body | Poppins | 1rem / 1.7 | 400 |
| Lead | Poppins | 1.125rem / 1.65 | 400 |
| Meta / small | Poppins | 0.875rem / 1.5 | 400 |
| Eyebrow | Poppins | 0.8rem, uppercase, letter-spacing 0.08em | 700 |
| Bangla (`:lang(bn)`) | **Hind Siliguri** | same sizes, line-height 1.8–1.85 | 400/600 |
| Code | system monospace | 0.9em | 400 |

Fonts loaded from Google Fonts (open licence, CDN). `font-display: swap`
(default in the served CSS). No paid or self-hosted premium fonts.

## 4. Section heights (desktop)

| Section | Min height | Padding |
| --- | --- | --- |
| Sticky header | 72 px | 6 px block |
| Hero | 480 px | 64 px block |
| Standard section | auto | 64 px block (`40` <768, `32` <576) |
| CTA band | auto | 56 px block |
| Footer | auto | 48 px top / 24 px bottom |

## 5. Components

| Component | Spec |
| --- | --- |
| Header | sticky, `--primary` bg, 72px, brand + nav + theme toggle + CTA button |
| Nav toggler | Bootstrap `navbar-toggler`, `filter: invert(1)` on the icon for the dark header |
| Theme toggle | outline button, `aria-pressed`, visible label "Theme" |
| Hero | gradient `135°` from `#0B3D91` to `#1D4ED8`; 7/5 column split; hero image 720×540 |
| Notice item | 56×56 date badge (`--primary`, radius 8px) + title link + meta line |
| NEW badge | pill, radius 999px, uppercase 0.7rem bold |
| Course card | 1px `--line` border, radius 12px, shadow `0 1px 3px rgba(16,35,63,.08)`, hover lift 3px |
| Teacher card | as course card, circular portrait with `p-3 pb-0` padding trick |
| Admission form | 24px padding card, labels above inputs, 0.6rem padding inputs, 8px radius |
| Status pill | pending `#FEF3C7/#92400E`, approved `#DCFCE7/#166534`, rejected `#FEE2E2/#991B1B` |
| Footer | `--primary-dark` bg, 3 columns (brand / links / contact), legal line underneath |
| Focus ring | `3px solid var(--accent)`, offset 2px, on every focusable element |

## 6. Imagery

| Asset | Size | Where |
| --- | --- | --- |
| Hero image | 1440×810 (displayed 720×540) | front page hero (Custom Header) |
| Course card image | 640×400 | course archive + front page (`shikkha-card`) |
| Teacher portrait | 400×400, circular crop | teacher grid |
| Site logo | 180×48 | header (Custom Logo) |
| `screenshot.png` | 1200×900 | Appearance → Themes |

**I cannot create these images.** The demo WXR uses no featured images at all —
cards simply render without a thumbnail, which the templates handle
(`has_post_thumbnail()` guards). Add your own photos; `day-39/content-plan.md`
lists the filenames and the alt text to use.

## 7. Motion and interaction

| Interaction | Behaviour |
| --- | --- |
| Card hover | `translateY(-3px)` + shadow, 180 ms ease — disabled under `prefers-reduced-motion` |
| Dark mode | sets `data-theme` on `<html>` **before first paint**; stored in `localStorage['shikkha.theme']`; falls back to site default, then OS preference |
| Sticky header | adds `.is-scrolled` after 8 px of scroll (passive listener) |
| Nav collapse | Bootstrap 5 `collapse`; ARIA managed by Bootstrap |
| Focus | never removed; `:focus-visible` only |

## 8. Copy rules

- English first, Bangla for the hero sub-line and any Bangla-only notices: wrap
  Bangla in `lang="bn"` so the correct font stack and pronunciation apply.
- Every user-facing string passes through `__()` / `esc_html__()` with the
  `shikkha` or `shikkha-core` text domain — the `.pot` files list 123 theme and
  116 plugin strings.
- Dummy data rules: phone `01XXXXXXXXX`, email `@example.com`, every teacher and
  institution name carries "(demo)".

## 9. What this spec deliberately does not include

- No stock photography or icons from paid sets (licensing).
- No page-builder layout (no Visual Composer / Elementor markup is shipped; the
  course *taught* page builders but nothing from them is redistributed here).
- No dark-mode colour for `--success`/`--danger`: the pills keep their light
  backgrounds, which still pass contrast on the dark surface.
