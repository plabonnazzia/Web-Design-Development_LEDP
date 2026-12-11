# Day 39 — Posts, pages, media, menus, widgets

**Topic:** Populating a site with content the *right* way — so the theme you build on day 43 has something real to render.
**Course unit:** WordPress module (course outline days 38–50) · day 2 of 13.
**Reuses:** day 31 (the static template's content), day 38 (the install).

---

## What I built

`content-plan.md` — the complete demo content plan for the coaching-centre site,
written before typing anything into the dashboard:

- **Pages:** Home (static front page), About, Courses, Teachers, Notices, Contact — each with its purpose, the block layout it needs, and which theme template will render it.
- **Posts:** one "News" post explaining why notices are a CPT instead of posts (usable as a demo post for the blog index).
- **Media:** what images the theme expects, filenames, alt text, sizes — mapped to the day-28 asset export list.
- **Menus:** the primary menu tree, footer menu, and the "Admission" CTA as a menu item with a custom link.
- **Widgets:** the footer/sidebar widget areas the theme will register, and which demo widgets go in them.

## Key concepts

- **Pages vs posts is an editorial decision, not a technical one:** pages are timeless (About, Contact); posts are chronological and appear in feeds/archives. A "notice" is neither — it is a dated, pinned, non-blog item, which is exactly why project 01 makes it a **custom post type**.
- **Static front page requires two settings:** *Settings → Reading → "A static page"* plus assigning Home. Only then does `front-page.php` get used instead of `index.php`.
- **Media is content, not decoration:** every image needs real alt text decided at upload time; the theme should never invent it (`the_post_thumbnail()` with the alt from the media library).
- **Menus are data:** a menu lives in `wp_posts`/`wp_postmeta` and is assigned to a *theme location* registered in `functions.php` (`register_nav_menus`). A theme location with no menu falls back to `wp_page_menu()` — which is why day 46 checks `has_nav_menu()`.
- **Widget areas must degrade:** if the user adds no widgets, `is_active_sidebar()` must be false and the layout must not leave an empty column.
- **Featured images need theme support:** `add_theme_support( 'post-thumbnails' )` and `add_image_size()` decide what sizes exist *before* you upload, otherwise WordPress regenerates thumbnails later (slow, and sometimes lossy).
- **Demo content should be plausible but obviously fake:** `01XXXXXXXXX` phones, `demo@example.com` emails, "Demo" in teacher names — my standing rule for this repo.
- **Content planning prevents template churn:** knowing "notices have a date and a pinned flag" on day 39 is why the notice template is simple on day 45.

## Files

`content-plan.md`, `README.md`.

## How to run

Follow `content-plan.md` in a WordPress install: create the pages in order, set
the front page, build the menu, then upload the media with the listed alt text.
Nothing here needs code — this day is the dashboard.

## Practice ideas

1. Create three notices as **posts** with a "Notice" category, then explain two things that break (pinning, and the blog index getting polluted).
2. Add a menu item with a `tel:` link and check how it renders on mobile.
3. Upload one image at 3000px wide and see which sizes WordPress generates; then add `add_image_size( 'shikkha-card', 640, 400, true )` and regenerate thumbnails.
4. Write the alt text for the hero image in Bangla and confirm the theme displays it (day 45 onwards).
