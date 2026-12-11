# Day 46 — Menus, widgets and the Customizer

**Topic:** Making the theme configurable by the site owner instead of the developer — navigation locations, widget areas, and theme options with sanitised input.
**Course unit:** WordPress module (course outline days 38–50) · day 9 of 13.
**Reuses:** day 44 (header/footer print the menus), day 39 (content plan: which widget areas and which demo widgets), day 45 (`sidebar.php`).

---

## What I built

| File | Contents |
| --- | --- |
| `theme-files/inc/customizer.php` | Five Customizer settings (hero title, hero text, CTA label, CTA URL, footer note) — each with its own **sanitize callback** and `postMessage`-free live preview via `transport => 'refresh'` |
| `theme-files/sidebar.php` | `sidebar.php` extended with a "no widgets yet" hint for admins only |
| `theme-files/functions-additions.php` | `register_nav_menus()` recap, a third widget area (`footer-3`), and the Customizer include |
| `README.md` | These notes |

The demo reuses the three menu locations from day 39's plan: `primary`, `footer`, `legal`.

## Key concepts

- **A theme registers menu *locations*; the owner fills them.** `register_nav_menus()` in `after_setup_theme`, `wp_nav_menu( array( 'theme_location' => 'primary' ) )` in the template. Never hardcode a menu's items.
- **`has_nav_menu()` before printing**, plus a `fallback_cb` that produces something navigable. `wp_nav_menu()`'s default fallback dumps every page — readable, but not designed.
- **`wp_nav_menu` accepts `'depth'`** — `depth => 1` for the footer prevents a 30-item dropdown in a 200px column.
- **`widgets_init` is where sidebars are born:** `register_sidebar()` with unique `id`s. The `before_widget`/`before_title` markup you choose here *becomes* your CSS contract — changing it later breaks every site that saved widgets.
- **Empty widget areas are normal:** guard with `is_active_sidebar()` and adjust the layout (day 45's `col-lg-8` vs `col-12`), never render an empty `<aside>`.
- **The Customizer's contract has three parts:** `setting` (storage via `get_theme_mod()`), `control` (the UI), `sanitize_callback` (the guard). A setting without a sanitiser is a way for an editor to inject markup into your `<head>`.
- **Pick the sanitiser to match the data:** `sanitize_text_field()` for one-line text, `sanitize_textarea_field()` for multi-line, `esc_url_raw()` for URLs, `absint()` for IDs, `sanitize_hex_color()` for colours, `wp_kses_post()` for limited HTML. Never `sanitize_text_field()` on something that must keep HTML — and never the reverse.
- **`transport => 'postMessage'`** gives instant preview but requires JS to repaint; `'refresh'` reloads the preview iframe. Teaching choice: `refresh`, because it always works.
- **Always provide a default in `get_theme_mod( $key, $default )`** — a fresh install has no mods, and a hero with an empty `<h1>` is a real accessibility bug.
- **Theme options are *presentation*, custom post types are *content*.** Hero copy is a Customizer setting; courses are a CPT. Putting content in `theme_mod` makes it invisible to the content tools (search, export, REST).
- **Selective refresh / `customize_preview_init` are the next step** — noted in the code but not implemented here to keep the lesson legible.

## Files

`theme-files/inc/customizer.php`, `theme-files/sidebar.php`,
`theme-files/functions-additions.php`, `README.md`.

## How to run

```bash
cp -r theme-files/. /path/to/wordpress/wp-content/themes/shikkha-day44/
# append functions-additions.php to functions.php
# Appearance → Menus → create menus for primary/footer/legal
# Appearance → Widgets → add widgets to Sidebar + Footer columns
# Appearance → Customize → "Shikkha options" → change the hero title
```

## Practice ideas

1. Add a `shikkha_hero_image` setting with `WP_Customize_Image_Control` and use it instead of `get_header_image()`.
2. Remove one `sanitize_callback` and observe what an editor can store (then put it back).
3. Add a colour setting with `sanitize_hex_color()` and print it as an inline custom property.
4. Register a fourth widget area and make the footer a 4-column grid that collapses to 2 on tablet — verify with a freshly installed site that has *no* widgets.
