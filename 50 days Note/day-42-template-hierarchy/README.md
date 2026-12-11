# Day 42 — Template hierarchy + child themes

**Topic:** Which file WordPress picks for a given URL, and how to change a third-party theme without editing it.
**Course unit:** WordPress module (course outline days 38–50) · day 5 of 13.
**Reuses:** day-40 (theme vs plugin boundary), day-26/27 (design before code), day-41 (CPT slugs feed the hierarchy).

---

## What I built

| File | Purpose |
| --- | --- |
| `template-hierarchy.md` | The lookup order for every common URL, as tables — plus the CPT rules that surprise people |
| `child-theme/style.css` | A real child-theme `style.css` (the `Template:` line is the whole mechanism) |
| `child-theme/functions.php` | Correct parent-style enqueueing (the #1 child-theme mistake, avoided) |
| `README.md` | These notes |

Parent theme used for the demo: **Twenty Twenty-Five** (bundled, GPL, safe to name).

## Key concepts

- **The hierarchy is a fallback chain, not a router.** WordPress walks a list of candidate filenames and uses the first that exists, ending at `index.php`. Every theme therefore *must* ship `index.php`, and nothing else is strictly required.
- **Specificity increases left-ward:** `single-post-42.php` → `single-post.php` → `single.php` → `singular.php` → `index.php`. You only create the specific ones you need.
- **Custom post types plug in by slug:** a CPT `shikkha_course` uses `archive-shikkha_course.php`, `single-shikkha_course.php`, and `taxonomy-shikkha_course_category.php`. Registering the CPT with `has_archive => true` is what makes the archive template reachable at all.
- **`front-page.php` beats everything for the site root** — and it is used whether the front page shows posts or a static page. `home.php` is for the *blog index* when a static front page is set. Getting these two confused is the classic "my homepage ignores my template" bug.
- **`page-{slug}.php` and `page-{id}.php` are one-offs;** the moment a second page needs the same layout, use a page template (`Template Name:` header) instead.
- **A child theme is one header line:** `Template: twentytwentyfive` in `style.css`. No copying, no parent files edited, updates stay safe.
- **Child themes do not inherit `functions.php`; they stack it.** The parent's `functions.php` still runs, then the child's. That's why you must *enqueue* the parent stylesheet rather than `@import` it (see `functions.php`).
- **Template files override by filename**, so a child can replace `header.php` entirely, or add a template the parent never had.
- **`get_template_directory()` vs `get_stylesheet_directory()`:** parent vs child. Using the wrong one is how child-theme assets 404.
- **Debug aid worth memorising:** with `WP_DEBUG` on, `get_page_template()` / the `template_include` filter tell you exactly which file won; many devs add a one-line hook to print it in the admin bar.

## Files

`template-hierarchy.md`, `child-theme/style.css`, `child-theme/functions.php`, `README.md`.

## How to run

```bash
cp -r child-theme /path/to/wordpress/wp-content/themes/twenty-twenty-five-demo-child
# wp-admin → Appearance → Themes → Activate "Twenty Twenty-Five Demo Child"
# then add your own header.php / front-page.php overrides inside the child folder
```

## Practice ideas

1. Create `single-post-1.php` in the child theme with an obvious marker, then view the newest post and the front page — explain which URL shows it.
2. Add a `page-template-wide.php` with `Template Name: Wide (demo)` and pick it in the page editor.
3. Print the resolved template on every request (temporarily, on a local install) with `add_filter( 'template_include', fn( $t ) => error_log( $t ) )`.
4. Switch to the parent theme with your child deactivated and confirm your overrides disappear — the point of the exercise.
