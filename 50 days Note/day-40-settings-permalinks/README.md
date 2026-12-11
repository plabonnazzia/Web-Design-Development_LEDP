# Day 40 — Themes, plugins, settings, permalinks

**Topic:** The configuration layer that quietly decides whether a site behaves — reading settings, permalinks, media sizes, debug switches, and the plugin/theme boundary.
**Course unit:** WordPress module (course outline days 38–50) · day 3 of 13.
**Reuses:** day 38 (install + `wp-config.php`), day 26 (design decisions that become settings).

---

## What I built

| File | Purpose |
| --- | --- |
| `settings-notes.md` | Every setting that matters in this course, what it changes, and the exact value used for the demo site |
| `wp-config-extras.php` | A copy-paste block of the `wp-config.php` constants worth knowing, each commented with *why* (debug, revisions, memory, auto-updates, file edits) |
| `README.md` | These notes |

## Key concepts

- **Permalinks are a stored rewrite rule set, not just a URL format.** Choosing "Post name" writes `permalink_structure` to `wp_options` and flushes `rewrite_rules` — which is why a custom post type registered *after* the flush 404s until you re-save permalinks (or call `flush_rewrite_rules()` on activation, which `shikkha-core` does).
- **`%postname%` beats `?p=123` for everything except debugging:** readable, stable, and shared links look human. The cost is that changing the structure later breaks inbound URLs unless you add redirects.
- **`WP_DEBUG` is 4 switches in a trench coat:** `WP_DEBUG` (show notices), `WP_DEBUG_LOG` (write to `wp-content/debug.log`), `WP_DEBUG_DISPLAY` (print or not), `SCRIPT_DEBUG` (unminified core JS/CSS). The useful combination for development is log-yes, display-no.
- **`DISALLOW_FILE_EDIT`** removes the dashboard's plugin/theme code editor — a single line that removes a whole class of "attacker edits PHP from wp-admin" incidents.
- **`WP_POST_REVISIONS`** — every save stores a full revision row; on a 500-post site that is gigabytes. Cap it (`3`) or disable it per post type.
- **Auto-updates:** `WP_AUTO_UPDATE_CORE` (`minor` is the sane default), and themes/plugins update themselves unless filtered. Decide deliberately, then write it down.
- **Theme vs plugin boundary:** presentation → theme; data types, shortcodes that must survive a theme change, and anything a client might switch off → plugin. This is the rule `projects/01` follows: CPTs, custom table and shortcodes live in `shikkha-core`, and the theme still works (degraded) if the plugin is deactivated.
- **Child theme or not:** you modify a third-party theme via a child theme (day 42); you build your own theme from scratch when you control it. Mixing the two produces the classic "my CSS is ignored" bug.
- **Write the settings down.** A `settings-notes.md` in the repo means the next person (or future you) can rebuild the demo site in 20 minutes instead of an afternoon.

## Files

`settings-notes.md`, `wp-config-extras.php`, `README.md`.

## How to run

Open `wp-config-extras.php`, copy the constants you need into your real
`wp-config.php` **above** the `/* That's all, stop editing! */` line, then work
through `settings-notes.md` in the dashboard.

## Practice ideas

1. Set `WP_DEBUG_LOG` + `WP_DEBUG_DISPLAY` as recommended, then trigger a notice (call `get_post( 'abc' )`) and read `wp-content/debug.log`.
2. Change permalinks to "Day and name", visit an old URL that now 404s, then switch back — explain what did and didn't survive.
3. Deactivate `shikkha-core` in a demo install and note exactly what the theme loses (that list is the theme's plugin-dependency contract).
4. Add `define( 'DISALLOW_FILE_EDIT', true );` and confirm *Appearance → Theme File Editor* disappears.
