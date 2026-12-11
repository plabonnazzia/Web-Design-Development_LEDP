# Day 41 — Shortcodes + your first custom post type

**Topic:** Extending WordPress without touching core — a shortcode plugin that renders sanitised markup, and a custom post type with its own taxonomy.
**Course unit:** WordPress module (course outline days 38–50) · day 4 of 13.
**Reuses:** day 36 (validation/escaping habits → they become `esc_*` here), day 39 (why "event" is not a blog post).

---

## What I built

A real, activatable plugin — `demo-kit` — with two files of logic:

| File | Contents |
| --- | --- |
| `plugin/demo-kit/demo-kit.php` | Plugin header, `ABSPATH` guard, include wiring, activation hook that registers the CPT then flushes rewrite rules |
| `plugin/demo-kit/includes/cpt.php` | `demo_event` custom post type + `demo_event_type` taxonomy, `show_in_rest` for the block editor |
| `plugin/demo-kit/includes/shortcodes.php` | `[demo_button]` and `[demo_notice]` shortcodes using `shortcode_atts()` + `esc_*` |

**Shortcode reference**

```
[demo_button url="https://example.com" label="Apply now" style="primary" target="_blank"]
[demo_notice type="warning"]Admission deadline is 15 January (demo).[/demo_notice]
```

## Key concepts

- **A shortcode is a function returning a *string* of HTML,** registered with `add_shortcode( 'tag', 'callback' )`. It is not a macro that gets "executed in place" — `do_shortcode()` runs inside `the_content()`.
- **`shortcode_atts()` is the contract:** it merges user attributes onto defaults, so an unknown attribute can't leak into the markup and a missing one never causes "Undefined array key".
- **Escape every attribute, allow-list every tag:** `esc_url()` for URLs, `esc_attr()` for attribute values, `esc_html()` for text, `wp_kses_post()` for enclosed content. A shortcode that echoes `$atts['label']` raw is an XSS hole on any site that lets a lower role publish.
- **Custom post types belong in a plugin, not a theme:** deactivate the theme and the content survives; that is the whole point. `projects/01` puts `shikkha_course`, `shikkha_teacher`, `shikkha_notice` in `shikkha-core` for exactly this reason.
- **`register_post_type()` runs on `init`,** never at file load — the rewrite system isn't ready earlier.
- **Rewrite rules must be flushed once after registering a CPT:** on activation (`flush_rewrite_rules()`) or by re-saving Permalinks. Flushing on every request is a well-known performance bug.
- **`'show_in_rest' => true`** is what makes the CPT work in the block editor and the REST API; without it you get the classic editor and a confusing admin experience.
- **Labels are UI, not decoration:** `labels` arrays (singular/plural, "Add New", "Search") decide what editors read all day. `'name'` must be plural, `'singular_name'` singular.
- **`capability_type` and `map_meta_cap`** decide who can create/edit. Defaults to `post` capabilities (`edit_posts`), which is fine for demo but wrong for, say, a payment record.
- **Taxonomies are for *classification*, meta is for *facts*:** "Workshop / Seminar" is a taxonomy; "starts at 10:00" is post meta. Mixing them creates unqueryable data.

## Files

`plugin/demo-kit/demo-kit.php`, `plugin/demo-kit/includes/cpt.php`,
`plugin/demo-kit/includes/shortcodes.php`, `README.md`.

## How to run

```bash
# copy (or symlink) the plugin into a WordPress install
cp -r plugin/demo-kit /path/to/wordpress/wp-content/plugins/
# then: wp-admin → Plugins → "Demo Kit" → Activate
# and re-save Settings → Permalinks once if /events/ 404s
```

Then create an *Events* entry, add a shortcode to a page, and view it as a
logged-out user (the true XSS test).

## Practice ideas

1. Add an `[demo_events count="3"]` shortcode that runs `WP_Query` and returns the latest events — escape the title with `esc_html( get_the_title() )`.
2. Give `demo_event` a `demo_event_date` meta field and sort the archive by it (`pre_get_posts`).
3. Break it on purpose: echo `$atts['label']` without escaping, publish a page containing `<script>` in the attribute, and observe what the browser does.
4. Add `'supports' => [ 'title', 'editor', 'thumbnail', 'excerpt' ]` and explain what each adds to the editor.
