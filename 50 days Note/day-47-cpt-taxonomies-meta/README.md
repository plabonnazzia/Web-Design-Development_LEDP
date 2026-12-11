# Day 47 — Custom post types, taxonomies and meta boxes

**Topic:** Modelling a coaching centre as content: `course`, `teacher`, `notice` CPTs, a course-category taxonomy, and meta boxes with correct nonce/capability handling.
**Course unit:** WordPress module (course outline days 38–50) · day 10 of 13.
**Reuses:** day 41 (first CPT), day 36 (CRUD + validation habits → meta boxes), day 39 (content plan).

> **Placement note (important, and honest):** the code in `theme-files/inc/` is
> written *inside the theme* because that is the order the course teaches it. In a
> real project these three files belong in a **plugin** — which is exactly what
> `projects/01-coaching-center/plugin/shikkha-core/` does. Day 47 ends with the
> migration checklist, and the project implements it.

---

## What I built

| File | Contents |
| --- | --- |
| `theme-files/inc/cpt.php` | Three CPTs: `shikkha_course`, `shikkha_teacher`, `shikkha_notice` — full label arrays, `has_archive`, `rewrite`, `show_in_rest`, per-type supports |
| `theme-files/inc/taxonomies.php` | `shikkha_course_category` (hierarchical, for course levels) + `shikkha_notice_tag` (flat) |
| `theme-files/inc/meta-boxes.php` | Course meta box (fee, duration, mode select), teacher box (designation, sort order), notice box (pinned checkbox + display date) with `wp_nonce_field`, `current_user_can`, `sanitize_*` and `update_post_meta` |
| `README.md` | These notes + the theme→plugin migration checklist |

## Key concepts

- **Model first, code second.** A course has a fee, a duration and a mode; a teacher has a designation; a notice has a date and can be pinned. If you cannot state those fields in a sentence, the CPT is not ready.
- **`register_post_type()` on `init`, `flush_rewrite_rules()` on activation only.** Flushing per request is the single most common CPT performance bug.
- **Labels are the product.** `'name' => 'Events'` vs `'singular_name' => 'Event'` decides the whole admin UI. A wrong label pair shows "Add New Event" for a *teacher*.
- **`'show_in_rest' => true`** = block editor + REST + eventual full-site editing compatibility. Leaving it out silently gives you the classic editor.
- **`'capability_type' => 'post'` is fine for content, wrong for money.** A payment record should use custom capabilities so `current_user_can()` can gate it.
- **Taxonomy vs meta, decided once:** *classification* (level: Beginner/Intermediate) → taxonomy; *facts* (fee: 15000) → meta. Taxonomies are queryable and get archives; meta needs `meta_query` and does not.
- **A meta box is a form inside the editor**, so it needs the full form checklist: nonce field, `current_user_can( 'edit_post', $post_id )`, ignore `DOING_AUTOSAVE`, sanitise each value, and store with `update_post_meta()`.
- **Never trust `$_POST` in `save_post`:** check the nonce with `wp_verify_nonce()`, check the capability, and validate types (`absint`, allow-lists for selects).
- **Meta keys that start with `_` are hidden from the default Custom Fields box** — a convention, not a security feature. Our keys use the `_shikkha_` prefix to avoid collisions.
- **`save_post_{post_type}` beats a global `save_post` hook**: it runs only for the type you mean and needs no `get_post_type()` dance.
- **Deleting the theme must not delete content.** That is the whole reason the project moves these registrations into `shikkha-core`.
- **Registering a CPT does not create an archive page you can link to** unless `has_archive` is true — and the permalink must be flushed once after the change.

## Files

`theme-files/inc/cpt.php`, `theme-files/inc/taxonomies.php`,
`theme-files/inc/meta-boxes.php`, `README.md`.

## How to run

```bash
cp -r theme-files/. /path/to/wordpress/wp-content/themes/shikkha-day44/
# add to functions.php:
#   require_once get_template_directory() . '/inc/cpt.php';
#   require_once get_template_directory() . '/inc/taxonomies.php';
#   require_once get_template_directory() . '/inc/meta-boxes.php';
# Settings → Permalinks → Save (flush the new /courses/ /teachers/ /notices/ routes)
```

## Theme → plugin migration checklist (done for real in project 01)

1. Move `inc/cpt.php`, `inc/taxonomies.php`, `inc/meta-boxes.php` into the plugin.
2. Replace `get_template_directory()` includes with `plugin_dir_path()`.
3. Add an activation hook: register types → `flush_rewrite_rules()`.
4. Move admin list columns (`manage_{cpt}_posts_columns`) with them.
5. Keep only *presentation* in the theme: templates, CSS, and the `get_post_meta()` reads.
6. Test: deactivate the theme (switch to Twenty Twenty-Five) — the courses must still exist in the dashboard.
7. Test: deactivate the plugin — the site must not fatal; it should degrade to no course archive.

## Practice ideas

1. Add a `shikkha_batch` CPT with a `_shikkha_starts_on` date meta field and sort the archive by it.
2. Convert the "mode" field from a select into the whitelist-based validation you wrote on day 36, and compare the ergonomics.
3. Add `manage_shikkha_course_posts_columns` to show the fee in the admin list.
4. Deliberately remove the nonce check and then explain what a CSRF attack on `save_post` would look like.
