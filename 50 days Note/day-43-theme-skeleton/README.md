# Day 43 — Theme skeleton: `style.css`, `functions.php`, enqueueing

**Topic:** The minimum viable classic theme — the five files WordPress needs, and the setup code that every later day builds on.
**Course unit:** WordPress module (course outline days 38–50) · day 6 of 13.
**Reuses:** day 31 (the static template this theme renders), day 29 (CDN + SRI habits), day 26 (design tokens).

---

## What I built

`theme/` — a working, activatable classic theme called **Shikkha Skeleton**:

| File | Contents |
| --- | --- |
| `style.css` | Theme header (name, version, text domain, license) + the design-spec tokens as CSS custom properties |
| `functions.php` | `after_setup_theme` (supports, menus, image sizes, textdomain), `wp_enqueue_scripts` (Bootstrap CDN + own CSS/JS), `wp_head` hooks (meta, preconnect), a `body_class` helper, and a hard-coded-dependency check |
| `index.php` | A *minimal but valid* loop — enough to activate the theme and see posts |
| `README.md` | These notes |

## Key concepts

- **`style.css`'s header comment is not decoration — it is the theme's identity.** Without `Theme Name`, the theme does not appear in Appearance → Themes at all.
- **`functions.php` is a library, not a template:** it loads on *every* request (front and admin), so it holds hooks and setup, never markup.
- **`after_setup_theme` is the right hook for `add_theme_support()`** — `init` is too late for some supports and `wp_loaded` is definitely too late.
- **`add_theme_support( 'title-tag' )`** lets WordPress print `<title>`; hardcoding one in `header.php` triggers a "you're doing it wrong" notice and breaks SEO plugins.
- **Enqueue, never hardcode `<link>`:** `wp_enqueue_style()` / `wp_enqueue_script()` handle order, dependencies, versioning and duplicate prevention. Hardcoded tags in `header.php` break plugin interoperability.
- **`filemtime()` as the version argument** is free cache-busting: every edit changes the URL, no manual `?v=2`.
- **Scripts go in the footer (`true` as the last arg)** unless they must run before content renders; and `wp_enqueue_script` order matters for jQuery-dependent code.
- **`load_theme_textdomain()` + the text domain in every string** is what makes the theme translatable — `projects/01` ships `.pot`, `bn_BD.po` and `bn_BD.mo` to prove it.
- **`add_image_size()` must run before uploads** to avoid regenerating; the name then appears in `the_post_thumbnail( 'shikkha-card' )`.
- **Register menus in setup, print them in templates:** `register_nav_menus()` here, `wp_nav_menu()` on day 46.
- **The `body_class()` filter is how you target pages without touching markup** — a `body_class` helper here saves conditional CSS later (day 45 uses it for the dark-mode class handoff).
- **SRI on CDN assets carried over from day 29:** the same Bootstrap 5.3.3 hashes are reused, computed by download, not guessed.

## Files

`theme/style.css`, `theme/functions.php`, `theme/index.php`, `README.md`.

## How to run

```bash
ln -s "$PWD/theme" /path/to/wordpress/wp-content/themes/shikkha-skeleton
# Appearance → Themes → activate "Shikkha Skeleton"
# the front page should list your posts with no PHP notices in debug.log
```

## Practice ideas

1. Delete `index.php` and reload: WordPress refuses to activate the theme (and says why). Put it back.
2. Change `filemtime()` to a static `'1.0'` version, edit the CSS, and watch the browser serve the cached old file.
3. Add `add_theme_support( 'align-wide' )` and check what the block editor now offers.
4. Add a second image size and use it in `index.php`; compare file sizes.
