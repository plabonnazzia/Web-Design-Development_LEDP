# Asset export list — "Shikkha Coaching" template (full)

> Replaces `design-spec.md` §6 with per-slice detail.
> **Licensing:** this repo ships no .psd files, no copyrighted bitmaps, no
> premium icon sets. Every "export" below is a *documented substitute*
> (picsum.photos placeholder or inline SVG we draw ourselves). The course
> taught PSD export workflows; they are excluded here for licensing, as
> required by the repo rules.

## Legend

| Column | Meaning |
| --- | --- |
| ID | Stable name used in code |
| Seed / source | Exact URL or asset file to create |
| Size | Intrinsic width×height (always set as HTML attributes) |
| Used in | Slice / day where it lands |
| Lazy? | `loading="lazy"` below the fold |

## Images (placeholders)

| ID | Source | Size | Format | Used in | Lazy? |
| --- | --- | --- | --- | --- | --- |
| `hero-illustration` | `https://picsum.photos/seed/shikkha-hero/720/540` | 720×540 | JPG | Slice 1 · hero (day 29/31) | no (above fold) |
| `course-webdesign` | `https://picsum.photos/seed/course-1/640/400` | 640×400 | JPG | Slice 2 · course card 1 | yes |
| `course-graphic` | `https://picsum.photos/seed/course-2/640/400` | 640×400 | JPG | Slice 2 · course card 2 | yes |
| `course-wordpress` | `https://picsum.photos/seed/course-3/640/400` | 640×400 | JPG | Slice 2 · course card 3 | yes |
| `teacher-1` … `teacher-4` | `https://picsum.photos/seed/teacher-N/400/400` | 400×400 | JPG | Slice 2 · teacher cards | yes |
| `og-image` | `https://picsum.photos/seed/shikkha-og/1200/630` | 1200×630 | JPG | `<meta property="og:image">` (day 31) | n/a |

## Icons & marks (drawn by us — SVG or emoji)

| ID | Source | Size | Used in |
| --- | --- | --- | --- |
| `logo-mark` | inline `<svg>` open-book path (written in day-29 markup) | 32×32 | header brand |
| `logo-light` | same SVG with `fill="currentColor"` | 32×32 | footer |
| `favicon` | inline SVG data-URI, same mark | 32×32 | `<link rel="icon">` |
| `icon-clock` / `icon-users` / `icon-cert` | emoji ⏰ 👥 🎓 used as list markers | — | features strip |
| `ui-icons` (check, arrow, phone) | inline SVG or Unicode (✓ → ← ☎) | 16–20px | buttons, contact |

## Fonts (Google Fonts — free licence, webfont URLs)

| ID | Request | Used in |
| --- | --- | --- |
| `font-en` | `Poppins:400,600,700` | all Latin text |
| `font-bn` | `Hind Siliguri:400,600` | all `lang="bn"` blocks |

## What is deliberately NOT in this repo (licensing)

- The original `.psd` comp files (cannot be created here; spec documents them instead).
- Any ThemeForest/WPBakery/Visual Composer assets (premium — mentioned in docs only, excluded per rules).
- Stock photography, commercial icon packs, client logos.

## Checklist before calling a slice "asset-complete"

- [ ] Every `<img>` has `width`, `height`, meaningful `alt` (or `alt=""` if decorative).
- [ ] Every asset ID above appears in code exactly as named.
- [ ] All URLs resolve (run the link check in `scripts/verify.sh`, phase 8).
- [ ] Nothing loads from a paid/unknown origin.
