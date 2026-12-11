# Version strategy

Three artifacts, three version numbers. They are related but not identical, and
pretending otherwise is how "the site updated but the CSS didn't" happens.

| Artifact | Version lives in | Currently |
| --- | --- | --- |
| Theme `shikkha` | `style.css` header (`Version:`) | `1.0.0` |
| Plugin `shikkha-core` | main PHP file header (`Version:`) **and** the `SHIKKHA_CORE_VERSION` constant | `1.0.0` |
| Repo release | git annotated tag | `v1.0.0` |

The repo tag names the *combination* that was tested. If theme `1.2.0` and plugin
`1.1.0` were shipped together, that is what `v1.2.0` of the repo means — say so in
the release notes rather than guessing from the tag.

---

## SemVer, applied to a WordPress theme

`MAJOR.MINOR.PATCH`

| Change | Bump | Why |
| --- | --- | --- |
| Rename `single-shikkha_notice.php` or remove a template a child theme might override | **MAJOR** | someone's child theme silently stops applying |
| Change a meta key (`_shikkha_fee` → `_shikkha_course_fee`) | **MAJOR** | existing data becomes invisible; needs a migration |
| Remove a Customizer setting | **MAJOR** | saved values become orphans |
| Add a new template, a new Customizer setting, a new shortcode | MINOR | additive; existing sites unaffected |
| Change CSS colours only | MINOR | visible but non-breaking (arguably PATCH; pick one and be consistent) |
| Fix a PHP notice, a broken escaping call, a typo | PATCH | no interface change |
| Security fix | PATCH | **and** a prompt release; do not bundle it with features |

### What SemVer does *not* promise here

WordPress has no dependency resolver for themes. A user can install a theme and a
plugin independently, so the *real* compatibility contract is the plugin's
graceful degradation (the theme must not fatal when `shikkha-core` is off). That
is why the theme checks with `shortcode_exists()` / `post_type_exists()` instead of
assuming the plugin.

## Where the version number is actually used

1. **WordPress updates API** reads the theme/plugin header `Version:` to decide whether an update exists.
2. **`wp_enqueue_style/script` version argument** (we use `filemtime()`) — this is what busts browser caches. A bumped header version with an unchanged `filemtime()` still busts nothing.
3. **Our own constant** — used for `dbDelta` migration guards (`if ( version_compare( SHIKKHA_CORE_VERSION, $stored, '>' ) )`).

Point 2 is the one people forget: caching is about the *asset URL*, not the theme
version.

## Changelog format (Keep a Changelog, trimmed)

```markdown
## [1.0.0] - 2026-12-10
### Added
- Theme `shikkha` with front-page, single, page, archive, search, 404 templates.
- Plugin `shikkha-core`: course/teacher/notice CPTs, admissions table, three shortcodes.
### Changed
- — (first release)
### Fixed
- —
### Known issues
- SQL reviewed but not executed against MySQL in the author's environment.
- Lighthouse figures not measured (no browser available).
```

## Release cadence for this portfolio repo

- Phases are **commits**, not releases. Only phase 9 produces installable zips.
- One tag (`v1.0.0`) marks the course completion. Later improvements to a single
  project get their own tags (`shikkha-v1.1.0`) once the repo has more than one
  shippable project.
- Never re-tag a released version. If the zip was wrong, release `1.0.1`.
