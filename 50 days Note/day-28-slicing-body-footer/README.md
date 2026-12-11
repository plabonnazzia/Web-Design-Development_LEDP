# Day 28 — Slicing plan: body and footer + asset export list

**Topic:** Planning the remaining regions — notice strip, courses, teachers, admission CTA, footer — and locking the full asset export list.
**Course unit:** PSD-to-HTML module (course outline days 26–31) · day 3 of 6.
**Reuses:** day 26 (`design-spec.md` §4–§6), day 27 (slicing-plan format), day 16 (component inventory).

---

## What I built

- **`slicing-plan-body-footer.md`** — slice 2 & 3 plans: region inventory with column spans, DOM sketches (including the notice list with date badges and the "New" flag logic), Bootstrap class mapping, breakpoint tables, states and acceptance criteria.
- **`asset-export-list.md`** — the complete, final asset table for the whole template: every image/icon with size, format, source (picsum seed / inline SVG) and where it lands — this replaces the "export from PSD" step that a licensed workflow would do (the course taught PSD exports; we exclude actual .psd files and copyrighted exports for licensing reasons, per repo rules).

## Key concepts

- **Body slices are *component* slices:** notice item, course card, teacher card, CTA band — build the component once, then plan how the *list* of them behaves (3-up grid, stacking, data source).
- **Notice board needs a data rule, not just markup:** "New" badge = item date within last 7 days (the WordPress plugin later implements exactly this rule in PHP — plan it now, reuse the logic in project 01).
- **The footer is a landmark:** `<footer>` with 3 columns (brand/about · quick links · contact) collapsing to stacked blocks below `md`; dummy contact data only.
- **Asset export list is a contract:** name → dimensions → format → destination → demo substitute. Changing a seed URL later should require updating exactly one row.
- **Icons without copyrighted sets:** emoji or hand-written inline SVG (spec asset #6) — no Font Awesome Pro, no ThemeForest packs.
- **Alternating section surfaces** (`--surface` / `--surface-alt`) come straight from the palette roles — the plan says *which* section gets which, so builders don't alternate by taste.
- **CTA band = full-bleed inside a container rhythm:** background spans viewport, content stays in the 1140 container — classic Bootstrap `bg-primary py-5` + inner `container`.
- **Acceptance criteria include content rules:** e.g. "exactly 3 notices show the NEW badge for demo dates within 7 days".

## Files

| File | Purpose |
| --- | --- |
| `slicing-plan-body-footer.md` | Slices 2–3: body regions + footer |
| `asset-export-list.md` | Full asset table (spec §6, expanded per-slice) |
| `README.md` | These notes |

## How to run

Read alongside `../day-26-design-basics/design-spec.md`; both files are
plain Markdown (the repo preview renders them).

## Practice ideas

1. Write slice 4 ("polish & responsive QA") following the same template.
2. Add an `og-image` row for each inner page (courses/notices/contact).
3. Mark which assets are above-the-fold (hero) vs lazy-loaded (below fold).
4. Turn the acceptance criteria into a manual test sheet you can re-run.
