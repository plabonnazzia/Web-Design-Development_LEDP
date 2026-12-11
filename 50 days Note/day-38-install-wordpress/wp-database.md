# The WordPress database — the 12 default tables

A fresh install creates these tables (prefix `wp_` shown; a real project should
change it — see day 38's README).

| Table | Holds | You will query it? |
| --- | --- | --- |
| `wp_posts` | **Everything** content-ish: posts, pages, revisions, menus, attachments, *and custom post types* | constantly, via `WP_Query` — rarely raw SQL |
| `wp_postmeta` | Key/value pairs attached to a post (custom fields, meta boxes) | yes, via `get_post_meta()` |
| `wp_users` | Login, email, hashed password, registration date | rarely |
| `wp_usermeta` | Roles + capabilities (`wp_capabilities`, `wp_user_level`) and profile prefs | via `current_user_can()` |
| `wp_terms` | Taxonomy term names + slugs | via `get_terms()` |
| `wp_term_taxonomy` | Which taxonomy a term belongs to + the term count | via `wp_set_object_terms()` |
| `wp_term_relationships` | The many-to-many link: object ↔ term | never directly |
| `wp_comments` | Comments, pingbacks, and the comment meta anchor | via `WP_Comment_Query` |
| `wp_commentmeta` | Extra comment data | rarely |
| `wp_options` | Site-wide settings, active plugins/theme, transients, cron queue | yes — `get_option()` |
| `wp_postmeta` (indexes) | — | — |
| `wp_links` | Legacy blogroll — still created, effectively unused | never |

Plus any **custom tables** a plugin creates. `shikkha-core` (projects/01) adds
`wp_shikkha_admissions` because that data is transactional, not content — see
`wp-database.md` in project 01 for the reasoning.

## The rows that decide whether a site works

```sql
-- What theme and plugins are active?
SELECT option_name, option_value FROM wp_options
 WHERE option_name IN ('template','stylesheet','active_plugins','siteurl','home');

-- Where does the site think it lives? (wrong = redirect loops after a move)
SELECT option_name, option_value FROM wp_options WHERE option_name IN ('siteurl','home');

-- Which custom post types exist?
SELECT DISTINCT post_type, COUNT(*) FROM wp_posts GROUP BY post_type;
```

## Why `wp_options` is the hinge

`get_option()` is cached per request and autoloaded for `autoload='yes'` rows.
That means one `SELECT` at boot can serve dozens of `get_option()` calls. It also
means **a single fat option row can slow every page** — a 5 MB serialized option
is a real performance bug, and it is why the Settings API (day 48) stores small
scalars, and why transients exist for expensive results.

## `wp_posts` is a content warehouse, not "blog posts"

| `post_type` | Purpose |
| --- | --- |
| `post` | blog entries — in this course, the **notice board** uses a custom type instead |
| `page` | static pages (Home, About, Contact) |
| `attachment` | a media library item |
| `nav_menu_item` | one entry in a menu |
| `revision` | an edit snapshot (can be disabled by config) |
| `wp_block` | a reusable block / synced pattern |
| `wp_template`, `wp_template_part` | block-theme templates (not used by classic themes like `shikkha`) |
| `shikkha_course`, `shikkha_teacher`, `shikkha_notice` | **our** custom post types (projects/01) |

## Backups, properly

A WordPress backup is **two** things: the database dump *and* `wp-content/uploads`.
Files alone restore code; you also need the data. Our custom table is inside the
database, so a normal `mysqldump` covers it — no separate backup step.
