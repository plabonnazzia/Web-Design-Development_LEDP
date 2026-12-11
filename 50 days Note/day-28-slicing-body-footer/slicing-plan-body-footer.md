# Slicing plan — Body + Footer (slices 2 & 3)

> Source: `../day-26-design-basics/design-spec.md` · Demo scenario, no real client.
> Preceded by `../day-27-slicing-header-hero/slicing-plan-header-hero.md`.

---

## Slice 2 — Body regions

### 1. Region inventory

| # | Region | Grid (desktop) | Spec §4 surface | Build day |
| --- | --- | --- | --- | --- |
| B1 | Notice strip (list + sidebar) | 8 + 4 | `--surface` | Day 30 |
| B2 | Course grid (3 cards/row) | 3×4 | `--surface-alt` | Day 30 |
| B3 | Teacher grid (4 cards/row) | 4×3 | `--surface` | Day 30 |
| B4 | Admission CTA band | 12 (full-bleed) | `--primary` bg | Day 30 |
| B5 | Contact teaser (optional) | 6 + 6 | `--surface-alt` | Day 31 |

### 2. DOM sketches

**B1 — notice board (list + sidebar):**

```html
<section id="notices" aria-labelledby="notices-h">
  <h2 id="notices-h">Notice board</h2>
  <div class="row g-4">
    <div class="col-lg-8">
      <ul class="notice-list">
        <li class="notice-item">
          <time class="notice-date" datetime="2026-12-08"><b>08</b> Dec</time>
          <div>
            <span class="badge-new">NEW</span>      <!-- only if date ≥ today-7d -->
            <a href="#">Exam schedule for batch 12</a>
            <p class="meta">Posted 08 Dec 2026 (demo)</p>
          </div>
        </li>
        …
      </ul>
    </div>
    <aside class="col-lg-4" aria-label="Quick information">
      <!-- quick facts widget: timings, phone (dummy), address (dummy) -->
    </aside>
  </div>
</section>
```

**B2 — course card component (repeat ×3–6):**

```html
<article class="card h-100">
  <img … width="640" height="400" alt="…">
  <div class="card-body">
    <h3 class="h5">Web Design Professional</h3>
    <p class="meta">50 days · BDT 015000 (demo fee)</p>
    <a class="btn btn-outline-primary" href="#">Details</a>
  </div>
</article>
```

**B4 — CTA band (full-bleed bg, contained content):**

```html
<section id="admission" class="cta-band text-white text-center">
  <div class="container py-5">
    <h2>Admission open (demo)</h2>
    <p>…</p>
    <a class="btn btn-warning btn-lg" href="#contact">Apply now</a>
  </div>
</section>
```

### 3. Breakpoint behaviour (body)

| Width | Notices | Courses | Teachers | CTA |
| --- | --- | --- | --- | --- |
| ≥992px | 8+4 split | 3/row | 4/row | side-by-side text+btn |
| 768–991px | stacked | 2/row | 2/row | stacked |
| <768px | stacked, date badge inline | 1/row | 1/row | buttons full-width (`d-grid`) |

### 4. States & rules

- Notice hover: background `--surface-alt`; focus ring per spec §7.
- **NEW badge rule:** `item.date >= (today − 7 days)` — implemented in JS for the static template, in PHP for `shikkha-core` (project 01). Same rule, two environments.
- Cards: hover translateY(-4px) + shadow (component recipe §5).
- All dummy fees/dates/phones visibly marked as demo.

### 5. Acceptance criteria (tick — day 30/31)

1. Notice list shows date badges; NEW badge appears only on items within 7 days of *the viewer's current date* for demo dates, or is absent — rule documented in code comments.
2. Card grids collapse 3→2→1 and 4→2→1 at the planned breakpoints.
3. CTA band background spans full viewport width; text stays inside 1140 container.
4. `aside` is labelled with `aria-label`; heading order unbroken (h1 → h2 → h3).
5. Zero horizontal scroll at 320px; all images have `width`/`height` + `alt`.

---

## Slice 3 — Footer

### 1. Region inventory

| # | Region | Content (dummy) | Columns |
| --- | --- | --- | --- |
| F1 | Brand column | logo-light, one-line description, © line | 4 |
| F2 | Quick links | same 5 nav links as header | 4 |
| F3 | Contact column | address (demo), phone `01XXXXXXXXX`, email `@example.com` | 4 |

### 2. DOM sketch

```html
<footer class="site-footer" aria-label="Site footer">
  <div class="container">
    <div class="row g-4">
      <div class="col-md-4">…brand…</div>
      <div class="col-md-4"><nav aria-label="Footer">…links…</nav></div>
      <div class="col-md-4">…contact…</div>
    </div>
    <p class="copyright">© 2026 Shikkha Coaching (demo) — built in the course.</p>
  </div>
</footer>
```

### 3. States & breakpoints

- ≥768px: 3 columns; <768px: stacked, centered-left text.
- Links: white 80% → full white on hover/focus; focus ring `#F59E0B` (visible on dark bg).
- Footer bg `--primary-dark #082C6B`, text `#E2E8F0` (contrast ≥ 7:1 ✓).

### 4. Acceptance criteria (tick — day 31)

1. `<footer>` is a top-level landmark; links keyboard-reachable.
2. Copyright line contains the demo disclaimer.
3. No real personal data anywhere in the three columns.
4. Footer does not shift layout when images load (no footer-only assets missing).
