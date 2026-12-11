# Performance notes — measured vs reasoned

Split honestly in two: what I could measure with PHP CLI and `curl` in this
sandbox, and what needs a browser or a live MySQL server (i.e. everything a
Lighthouse report shows).

## A. Measured here

| Measurement | Method | Result |
| --- | --- | --- |
| PHP syntax across the project | `php -l` on every file | 0 errors |
| Local asset count per template | counted `wp_enqueue_*` calls | 2 CDN files (Bootstrap CSS + JS) + 2 Google Fonts requests + 1 theme CSS + 1 theme JS |
| Image dimensions declared in HTML | reviewed templates | `width`/`height` present on hero and card images (CLS-safe) |
| Lazy loading | reviewed templates | `loading="lazy"` on card/thumbnail images, `eager` on the hero |
| Non-paginated queries | grep for `WP_Query` | each one sets `no_found_rows => true` except where pagination is displayed |
| Autoloaded options created by the plugin | code review | 1 small option (`shikkha_core_version`); the custom table is *not* an option |
| HTML bytes of the rendered front page | `curl -w '%{size_download}'` against a local WordPress install | see phase-4 verification notes |

## B. Not measurable here (be honest, then plan)

| Metric | Why not | How you should measure it |
| --- | --- | --- |
| LCP / CLS / INP | needs a real browser | Lighthouse or WebPageTest on **your** host |
| Time to first byte | needs a real PHP-FPM/Apache stack | `curl -w '%{time_starttransfer}'` on the live site |
| Query count per page | needs a running database | Query Monitor plugin |
| Image weight | depends on the uploads you add | DevTools → Network, sort by size |
| Cache hit behaviour | no object cache here | enable Redis/Memcached and compare |

## C. The cheap wins already applied

1. **Bootstrap via CDN with SRI** — one compressed file, cached across sites; no
   bundler, no node_modules in the repo.
2. **`no_found_rows`** on the front-page course query (it does not paginate) —
   removes a `SELECT FOUND_ROWS()` on every page load.
3. **`no_found_rows` + `posts_per_page` via `pre_get_posts`** rather than a second
   query — the notice archive reuses the main query.
4. **`filemtime()` versions** on theme CSS/JS — no stale-cache debugging, and no
   false cache-busting on every request.
5. **One small autoloaded option** instead of many.
6. **Fonts preconnected** (`wp_resource_hints`) so the Google Fonts TLS handshake
   overlaps with HTML parsing.
7. **`loading="lazy"` + explicit dimensions** on below-the-fold images.
8. **`wp_enqueue_script( ..., true )`** — footer scripts do not block first paint.
9. **No jQuery dependency in our own JS** (vanilla), so the theme does not force
   jQuery onto pages that do not need it.
10. **`.pot`/`.mo` instead of runtime string scanning** — translation lookup is a
    hash lookup, not a regex pass.

## D. The traps this project deliberately avoids

| Trap | Why it hurts | What we do |
| --- | --- | --- |
| Flushing rewrite rules on every request | rebuilds a large option row constantly | flush on activation only |
| `@import` in `style.css` | serial CSS waterfall | `wp_enqueue_style` with a dependency |
| A custom query replacing the main loop | double the queries | `pre_get_posts` on the main query |
| Autoloading large serialised arrays | every request pays for them | one tiny option; content lives in CPTs |
| Unbounded `posts_per_page => -1` | memory + slow queries | explicit limits everywhere |
| Base64-inlining every icon as CSS | bloats the stylesheet | inline SVG in markup where needed |
| A caching plugin "fixing" a slow theme | hides the real problem | measure first, cache last |

## E. What would I do next, in order

1. Install Query Monitor and count queries on the front page (target: < 30).
2. Convert the Google Fonts request to `font-display: swap` locally hosted files if the CDN is slow in Bangladesh.
3. Add an object-cache layer for the notice board query if the count grows.
4. Only then consider a page-cache plugin.
