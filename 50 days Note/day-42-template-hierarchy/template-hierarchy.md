# Template hierarchy — which file wins

WordPress looks for these files in the **child theme first**, then the parent, in
the order shown. The first file that exists is used; `index.php` is the guaranteed
final fallback, which is why it is the only required template.

## Site root / front page

| Situation | Lookup order |
| --- | --- |
| Static front page assigned | `front-page.php` → `page-{slug}.php` → `page-{id}.php` → `page.php` → `singular.php` → `index.php` |
| Front page shows latest posts | `front-page.php` → `home.php` → `index.php` |

⚠️ `front-page.php` wins **even when the front page is set to show posts**. If a
theme ships it, `home.php` is effectively dead for the root URL.

## Blog index (Posts page)

`home.php` → `index.php`

## Single content

| URL | Lookup order |
| --- | --- |
| `/hello-world/` (post) | `single-post-{slug}.php` → `single-post.php` → `single.php` → `singular.php` → `index.php` |
| `/about/` (page) | `page-{slug}.php` → `page-{id}.php` → `page.php` → `singular.php` → `index.php` |
| `/courses/intro-web/` (CPT `shikkha_course`) | `single-shikkha_course-{slug}.php` → `single-shikkha_course.php` → `single.php` → `singular.php` → `index.php` |
| Attachment page | `{mime-type}.php` (`image.php`, `video.php`…) → `attachment.php` → `single-attachment-{slug}.php` → `single.php` → `index.php` |

## Archives

| URL | Lookup order |
| --- | --- |
| `/courses/` (CPT archive) | `archive-shikkha_course.php` → `archive.php` → `index.php` |
| `/category/news/` | `category-news.php` → `category-{id}.php` → `category.php` → `archive.php` → `index.php` |
| `/tag/demo/` | `tag-demo.php` → `tag-{id}.php` → `tag.php` → `archive.php` → `index.php` |
| `/event-type/workshop/` (custom taxonomy) | `taxonomy-demo_event_type-workshop.php` → `taxonomy-demo_event_type.php` → `taxonomy.php` → `archive.php` → `index.php` |
| `/2026/` (date) | `date.php` → `archive.php` → `index.php` |
| `/author/admin/` | `author-admin.php` → `author-{id}.php` → `author.php` → `archive.php` → `index.php` |

⚠️ A CPT archive only exists if the CPT is registered with `'has_archive' => true`.
No archive means `archive-{cpt}.php` is never reached.

## Search / 404 / comments

| URL | Lookup order |
| --- | --- |
| `/?s=admission` | `search.php` → `index.php` (form markup: `searchform.php` → core default) |
| any 404 | `404.php` → `index.php` |
| comment form | `comments.php` → core default |
| embed | `embed.php` + content templates |

## Reusable parts (not URL-driven)

| Part | Lookup |
| --- | --- |
| header | `header.php` (via `get_header()`) → core fallback |
| footer | `footer.php` (via `get_footer()`) |
| sidebar | `sidebar-{name}.php` → `sidebar.php` |
| template parts | `template-parts/content-{slug}.php` (whatever you call with `get_template_part()`) |

`get_template_part( 'template-parts/content', 'none' )` loads
`template-parts/content-none.php`. The two arguments are *joined with a hyphen* —
a very common 404-of-the-mind.

## The five-file minimum of a classic theme

```
style.css        ← required: theme header + (optionally) styles
index.php        ← required: final fallback template
functions.php    ← convention: setup, enqueues, hooks
screenshot.png   ← 1200×900, shown in Appearance → Themes
header.php / footer.php  ← optional but nearly universal (get_header/get_footer)
```

Everything else — `front-page.php`, `archive-*.php`, `searchform.php` — is
progressive enhancement of that base. This is exactly the order `projects/01`'s
`shikkha` theme is built in (days 43 → 45).
