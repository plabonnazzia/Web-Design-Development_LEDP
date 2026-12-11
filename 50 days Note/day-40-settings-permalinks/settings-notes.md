# Settings that matter — demo site "Shikkha Coaching" (fictional)

A reference sheet so the demo site can be rebuilt from the repo without guessing.
Values in **bold** are what this course sets; anything else is the WordPress default.

## General (Settings → General)

| Setting | Value | Why |
| --- | --- | --- |
| Site title | **Shikkha Coaching (demo)** | shows in `<title>` and the header brand |
| Tagline | **Demo coaching centre in Chattogram** | used by templates when no hero copy is set |
| WordPress address / Site address | `http://localhost:8080` | must match how you browse, or redirects loop |
| Administration email | **demo@example.com** | dummy — never a real address in a demo repo |
| Timezone | **Asia/Dhaka** | the 7-day "NEW" notice rule depends on it |
| Date format | **j M Y** (`08 Dec 2026`) | matches the design spec's date badges |
| Week starts on | Monday | consistent with the class schedule display |

## Reading (Settings → Reading)

| Setting | Value | Why |
| --- | --- | --- |
| Homepage displays | **A static page** → `home` | enables `front-page.php` |
| Blog pages show at most | **6** | keeps `index.php` honest with pagination |
| Search engine visibility | **Discourage** (dev only) | uncheck before "release" (day 50) |
| Feed items | 10 | default is fine |

## Writing (Settings → Writing)

| Setting | Value | Why |
| --- | --- | --- |
| Default post category | **News** | keeps the blog tidy |
| Default post format | Standard | the theme registers no fancy formats |

## Discussion (Settings → Discussion)

| Setting | Value | Why |
| --- | --- | --- |
| Allow comments on new posts | **off** | the coaching site does not host comments |
| Comment author must have approved comment | on | moot while comments are off, but harmless |
| Comment moderation | all comments held | defence in depth if comments are re-enabled |

## Media (Settings → Media)

| Setting | Value | Why |
| --- | --- | --- |
| Thumbnail | **400 × 400 (crop)** | teacher portraits |
| Medium | **640 × 400 (crop)** | course cards — matches `add_image_size( 'shikkha-card' )` |
| Large | 1200 × 630 | notice fallback / og:image size |
| Organise uploads by month | on | default, keeps `uploads/` navigable |

## Permalinks (Settings → Permalinks)

| Setting | Value |
| --- | --- |
| Common settings | **Post name** → `/%postname%/` |

Consequence to remember: custom post types need `'has_archive' => true` **and** a
rewrite flush. `shikkha-core` flushes on activation (`flush_rewrite_rules()`), and
"re-save Permalinks" is the manual fix when something 404s after a code change.

Optional structure if the demo needs dates in archives: `/%year%/%monthnum%/%postname%/`.

## Themes

| Theme | Role |
| --- | --- |
| Twenty Twenty-Five (bundled) | untouched fallback / reference |
| **shikkha** | the theme built in `projects/01-coaching-center` |

No premium themes, no bundled page builders. The course *taught* premium themes
and Visual Composer-style builders, but nothing from them is included here —
licensing forbids redistribution.

## Plugins

| Plugin | Status | Note |
| --- | --- | --- |
| **shikkha-core** | active | our own: CPTs, custom table, shortcodes, admin list |
| Hello Dolly | deactivated | bundled sample; deactivate on day 38 |
| Akismet | not installed | requires an API key, irrelevant to a demo |
| anything "premium" | **not used** | see licensing note above |

## Users

| User | Role | Purpose |
| --- | --- | --- |
| `admin` (demo password) | Administrator | setup only |
| `editor-demo` | Editor | proves `current_user_can()` checks |
| `subscriber-demo` | Subscriber | proves the admin page is capability-gated |

Never ship a demo with only an Administrator account — capability bugs stay
invisible, and every test passes for the wrong reason.

## Debug constants (see `wp-config-extras.php`)

Development: `WP_DEBUG=true`, `WP_DEBUG_LOG=true`, `WP_DEBUG_DISPLAY=false`,
`SCRIPT_DEBUG=true`.
Production: all debug off, `DISALLOW_FILE_EDIT=true`, core auto-updates `minor`.
