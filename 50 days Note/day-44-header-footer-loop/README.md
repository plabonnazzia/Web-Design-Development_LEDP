# Day 44 — `header.php`, `footer.php` and the loop

**Topic:** Splitting the skeleton into reusable parts and writing the Loop properly — the single most important `while` in WordPress.
**Course unit:** WordPress module (course outline days 38–50) · day 7 of 13.
**Reuses:** day 43 (skeleton), day 29/31 (header/footer design), day 22 (the sticky-header scroll logic returns as theme JS).

---

## What I built

`theme/` — the skeleton, now structured like a real theme:

| File | Contents |
| --- | --- |
| `header.php` | Doctype, `language_attributes()`, `wp_head()`, skip link, sticky Bootstrap navbar with `wp_nav_menu()` + mobile toggler, `wp_body_open()` |
| `footer.php` | Footer columns from widget areas (with `is_active_sidebar()` guards), footer menu, copyright, `wp_footer()` |
| `index.php` | The Loop via `template-parts/content.php`, plus `get_template_part( 'template-parts/content', 'none' )` |
| `template-parts/content.php` | One post card: thumbnail, title, date `<time>`, excerpt, "Read more" with screen-reader text |
| `template-parts/content-none.php` | The empty state (no posts / no search results) |
| `assets/js/theme.js` | Dark-mode toggle with **no flash of wrong theme** (inline pre-paint script) + sticky-header shadow |
| `functions.php` | Day 43 setup + widget areas + the dark-mode inline script injection |
| `style.css` | Tokens + header/footer/card styles |
| `README.md` | These notes |

## Key concepts

- **`get_header()` / `get_footer()` are includes with a hook in the middle** — `get_header( 'shop' )` loads `header-shop.php`. Everything between them is the template's own content.
- **`wp_head()` and `wp_footer()` are mandatory.** Without them plugins and core cannot inject anything — enqueued CSS/JS silently disappears, and half the plugin ecosystem breaks. Missing `wp_footer()` is the most common "why is my plugin doing nothing" cause.
- **`wp_body_open()` right after `<body>`** exists so plugins can inject immediately after the opening tag (analytics, consent banners). Themes are expected to call it.
- **The Loop is a cursor, not a foreach:** `have_posts()` advances an internal pointer; `the_post()` sets up globals (`$post`, `$authordata`). Calling `the_post()` without `have_posts()`, or nesting loops without `wp_reset_postdata()`, are the two classic Loop bugs.
- **Never query twice what you can query once:** if you need a custom query inside a Loop, use `new WP_Query()` + `wp_reset_postdata()`, or `get_posts()`. Reusing the main query keeps pagination working.
- **`the_post_thumbnail()` with a registered size** (`shikkha-card`) keeps HTML small and lets WordPress serve responsive `srcset`.
- **Decorative images get `aria-hidden="true"` + `tabindex="-1"` on their link**, real content images keep their alt text. An empty `alt=""` is honest for pure decoration; a *missing* alt is not.
- **"Read more" needs screen-reader context:** `Read more<span class="screen-reader-text"> about {title}</span>` — otherwise a screen reader lists ten identical links.
- **`template-parts/` name the *fragment*, not the page:** `get_template_part( 'template-parts/content', get_post_type() )` loads `content-course.php` when the post type is `course` — that is how the CPT archive styles itself without duplicating markup.
- **Dark mode without flash:** the saved choice must be applied by an inline script *before* first paint; a footer script guarantees a white flash. `prefers-color-scheme` is the default when nothing is stored.
- **`<time datetime="…">` with `get_the_date( DATE_W3C )`** gives machines an ISO date and humans a readable one — the same discipline as day 30's badges.

## Files

`theme/header.php`, `theme/footer.php`, `theme/index.php`, `theme/template-parts/content.php`,
`theme/template-parts/content-none.php`, `theme/assets/js/theme.js`, `theme/functions.php`,
`theme/style.css`, `README.md`.

## How to run

```bash
ln -s "$PWD/theme" /path/to/wordpress/wp-content/themes/shikkha-day44
# activate, then: view a post, an archive, a search with no results
# check wp-content/debug.log is empty with WP_DEBUG on
```

## Practice ideas

1. Remove `wp_footer()` and observe which enqueued scripts vanish from the page source.
2. Add `content-{post_type}.php` for a custom post type and see it picked automatically.
3. Break the Loop by adding a second `while ( have_posts() )` without `wp_reset_postdata()` and explain what repeats.
4. Set `prefers-color-scheme: dark` in your OS and confirm the site follows it before any click.
