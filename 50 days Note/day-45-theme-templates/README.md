# Day 45 — `front-page`, `single`, `page`, `archive`, `search`, `404`

**Topic:** Splitting the fallback into the full template set, so every URL type gets a purposeful page instead of "whatever `index.php` does".
**Course unit:** WordPress module (course outline days 38–50) · day 8 of 13.
**Reuses:** day 44 (header/footer/loop), day 42 (the hierarchy that picks these files), day 31 (the static design they reproduce).

---

## What I built

New files that drop into the day-44 theme folder (same names, same structure —
`theme-files/` below mirrors the theme root):

| File | URL(s) it serves | Design source |
| --- | --- | --- |
| `front-page.php` | site root | day 31 hero + notice board + CTA |
| `single.php` | a post, a CPT item | article layout + `<time>` + comments |
| `page.php` | static pages | day 31 content column + sidebar |
| `archive.php` | categories, tags, CPT archives, date, author | card grid + `the_posts_pagination()` |
| `search.php` | `/?s=…` | result count + cards + "nothing found" |
| `searchform.php` | the search form used by all templates | labelled input, real `<button>` |
| `404.php` | any missing URL | helpful links + search (never a dead end) |
| `sidebar.php` | included by page/single/index | widget area with `is_active_sidebar()` guard |
| `functions-additions.php` | **copy into `functions.php`** | CPT-aware excerpt length, `pre_get_posts` ordering for notices, comments-off on pages |

## Key concepts

- **`front-page.php` wins for the root URL even when the front page shows posts** — and it is *also* used when a static page is assigned. Almost every "my homepage template is ignored" question is this file or the Reading setting.
- **`single.php` serves custom post types too** (`shikkha_course`, `shikkha_notice`) unless you add `single-{cpt}.php`. Share markup through `get_template_part( 'template-parts/content', get_post_type() )`.
- **`page.php` should not assume a sidebar exists.** Check `is_active_sidebar()` and change the column width, or the page looks broken on a fresh install with no widgets.
- **Archives need a title that tells you where you are:** `the_archive_title()` + `the_archive_description()` handle categories, tags, authors, dates *and* CPT labels — with `get_the_archive_title()` prefix filters when you want to strip "Category:".
- **`the_posts_pagination()` requires the main query.** Build a custom `WP_Query` and you must pass `'paged' => get_query_var( 'paged' )` and still call `wp_reset_postdata()`.
- **`searchform.php` must use `get_search_form()`'s conventions:** `name="s"`, `value="<?php echo get_search_query(); ?>"`, and a `<label>` — a placeholder is not a label.
- **`404.php` is a navigation page, not an error page:** search + the main menu + a link home. Status code stays 404 (don't "fix" it by redirecting to the homepage — that is an SEO anti-pattern).
- **`comments_template()` on `single.php` only when `comments_open()` or the post has comments** — otherwise you render an empty form on a site that disables comments.
- **`pre_get_posts` beats a custom query for ordering:** changing `posts_per_page`/`orderby` before the main query runs keeps pagination and template hierarchy intact. `is_admin()` guard is mandatory, or the dashboard list breaks.
- **Escape late, always:** `esc_html()`, `esc_attr()`, `esc_url()`, `wp_kses_post()`. The theme is the last place before output — this is the boundary where mistakes become XSS.

## Files

`theme-files/front-page.php`, `theme-files/single.php`, `theme-files/page.php`,
`theme-files/archive.php`, `theme-files/search.php`, `theme-files/searchform.php`,
`theme-files/404.php`, `theme-files/sidebar.php`, `theme-files/functions-additions.php`, `README.md`.

## How to run

```bash
cp -r theme-files/. /path/to/wordpress/wp-content/themes/shikkha-day44/
# append functions-additions.php content to that theme's functions.php
# then visit: / , a post, a page, /category/news/, /?s=course, /nope/
```

## Practice ideas

1. Add `archive-shikkha_course.php` that reuses `archive.php`'s markup but lays cards out 3-up — then compare with day 41's CPT archive.
2. Add `single-shikkha_notice.php` showing the date badge and the 7-day "NEW" rule.
3. Replace `the_archive_title()` with a custom heading and explain what `get_the_archive_title_prefix` would have done.
4. Trigger a real PHP notice (echo an undefined variable) and confirm it goes to `debug.log`, not the page.
