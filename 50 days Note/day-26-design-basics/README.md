# Day 26 — Design basics + design-spec.md (coaching-center site)

**Topic:** Reading a design before coding it — canvas, grid, palette, type scale, spacing rhythm, and writing the design spec that days 27–31 will build.
**Course unit:** PSD-to-HTML module (course outline days 26–31) · day 1 of 6.
**Reuses:** day 07 (typography/contrast), day 10 (grid thinking), day 12 (section rhythm).

---

## What I built

- **`design-spec.md`** — the complete design specification for a fictional Bangla/English coaching-center website ("Shikkha Coaching", demo only): canvas size, 12-column grid math, color palette with contrast notes, font stacks (Hind Siliguri + Poppins), section-by-section heights, spacing scale, breakpoints, and the asset export list.
- **`index.html` + `style.css`** — a *living style guide*: the palette as swatches with hex + contrast notes, type specimens in English **and** Bangla, the spacing scale, and the grid visualization. This is how you verify a spec looks right before slicing.

## Key concepts

- **Spec first, code second:** a design spec is the contract between design and build — every later day references *these* numbers instead of inventing new ones.
- **Canvas & grid math:** a 1440px design canvas with a 1140px content container, 12 columns × 65px + 30px gutters (the same math Bootstrap's grid uses — day 13 knowledge applied).
- **Palette roles, not just colors:** each color has a *job* (primary = headings/nav, accent = CTAs only, success = "new" badges, neutrals = surfaces/text) — role-based palettes stay consistent across pages.
- **Contrast is a design constraint:** every text/background pair in the spec meets WCAG AA (4.5:1 normal text) — check while designing, don't patch later.
- **Two scripts, two fonts:** Bangla runs in **Hind Siliguri**, English in **Poppins**, with `system-ui` fallbacks; declare `lang` attributes so the right font stack applies.
- **Section heights are ranges, not magic numbers:** e.g. hero `480–560px` desktop, `auto + 48px padding` mobile — specs must describe intent so responsive behaviour is defined.
- **Spacing scale (8px base):** 4 / 8 / 16 / 24 / 32 / 48 / 64 / 96 — using one scale everywhere is what makes a page look professionally designed.
- **Asset export list prevents "where's the logo?" moments:** every image, icon and illustration is named with size/format before development starts (our demo swaps PSD exports for picsum/SVG per the licensing rules).

## Files

| File | Purpose |
| --- | --- |
| `design-spec.md` | Full spec: canvas, grid, palette, fonts, sections, assets |
| `index.html` | Living style guide rendering the spec |
| `style.css` | Styles for the style guide (spec values as CSS variables) |
| `README.md` | These notes |

## How to run

Double-click `index.html`. Compare every swatch/specimen against
`design-spec.md` — they must match 1:1 (that's the point of the exercise).

## Practice ideas

1. Change the accent color in **both** files and check the CTA buttons still pass contrast.
2. Add a `dark` palette section to the spec (preview of the themes' dark mode).
3. Write the same spec for the Day 12 landing page retroactively.
4. Calculate the exact column width for a 1280px container with 24px gutters.
