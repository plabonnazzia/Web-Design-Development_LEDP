# Day 27 — Slicing plan: header and hero

**Topic:** Turning the design spec into an ordered build plan for the first screen — what markup, what classes, what assets, at what breakpoints.
**Course unit:** PSD-to-HTML module (course outline days 26–31) · day 2 of 6.
**Reuses:** day 26 (`design-spec.md` values), day 13 (Bootstrap grid), day 15 (navbar pattern).

---

## What I built

- **`slicing-plan-header-hero.md`** — the slice-by-slice plan for the top of the page: region inventory, DOM sketch, Bootstrap class mapping, asset decisions, breakpoint behaviour (desktop/tablet/phone), accessibility checklist, and acceptance criteria you can tick off while building.
- **`wireframe.svg`** — an inline SVG wireframe of the header + hero regions with column annotations (no image files, no copyrighted design — drawn from our own spec).

## Key concepts

- **Slicing = decomposing a design into ordered, testable pieces:** header → hero → … ; each slice lists *markup, classes, assets, states* before any code is written.
- **Plan the DOM, not just the pixels:** decide element semantics first (`header`, `nav`, `h1`, `a`) — visual order follows markup order for screen readers and keyboard users.
- **Map spec tokens to framework classes:** `--primary` navbar → `navbar bg-body-tertiary` (or custom class), CTA button → `btn btn-warning` matching `#F59E0B` — the spec stays the source of truth.
- **Asset substitution is part of the plan:** spec asset #3 (hero illustration) → `picsum.photos/seed/...` in the demo, because no copyrighted export is allowed in this repo.
- **Breakpoints are planned per region:** header collapses at `lg` (992px), hero stacks at `md` (768px) — decided *before* building, not discovered while debugging.
- **States live in the plan too:** link hover, button focus, sticky header on scroll, mobile menu open/closed — a slice isn't done until its states exist.
- **Acceptance criteria make "done" objective:** e.g. "h1 visible at 320px without horizontal scroll", "all nav items reachable with Tab" — no vibes-based finishing.
- **Estimate order matters:** build top-to-bottom but commit in vertical slices; the header's sticky behaviour affects hero anchor offsets (`scroll-margin-top`).

## Files

| File | Purpose |
| --- | --- |
| `slicing-plan-header-hero.md` | Full slice plan for header + hero |
| `wireframe.svg` | Annotated wireframe (SVG, drawn from the spec) |
| `README.md` | These notes |

## How to run

Open `wireframe.svg` directly in the browser (or read it inside the README
preview), side by side with `../day-26-design-basics/design-spec.md`.

## Practice ideas

1. Write the same plan for the notice-board strip (the next slice, day 30).
2. Add a "search icon button" state to the plan (hover/focus/pressed).
3. Estimate lines of markup per region — compare with the day-29 build.
4. Translate the acceptance criteria into a 5-item manual test checklist.
