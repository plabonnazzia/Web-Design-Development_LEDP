# Demo content plan — Shikkha Coaching (fictional)

Written **before** touching the dashboard. Everything is dummy data: phones are
`01XXXXXXXXX`, emails are `@example.com`, teachers and fees are invented.

## 1. Pages

| Page | Slug | Template (day 45+) | Block layout | Purpose |
| --- | --- | --- | --- | --- |
| Home | `home` | `front-page.php` | Hero pattern → Notice board shortcode → Courses query → Teachers → CTA | static front page |
| About | `about` | `page.php` | Heading → 2-col text/`core/image` → stats | who we are |
| Courses | `courses` | `archive-shikkha_course.php` (CPT archive) | automatic loop | course catalogue |
| Teachers | `teachers` | `page.php` + shortcode | `[shikkha_teachers]` grid | staff list |
| Notices | `notices` | `archive-shikkha_notice.php` | automatic loop | full notice archive |
| Contact | `contact` | `page.php` | Heading → contact form block | enquiries |

Settings checklist after creating them:

- [ ] *Settings → Reading → Your homepage displays* = **A static page** → Homepage: `home`
- [ ] *Settings → Reading → Blog pages show at most* = 6
- [ ] *Settings → Discussion* — comments off on pages (the course does not use them)
- [ ] *Settings → Writing → Default post category* = "News"

## 2. Posts (the blog, deliberately tiny)

| Title | Category | Why it exists |
| --- | --- | --- |
| "Why our notices are not blog posts" | News | demo post for `index.php` + `single.php`; explains the CPT decision |

Two more demo posts with lorem-free placeholder text are enough to make the blog
index look real; the WXR in `projects/01-coaching-center/demo-content/` ships three.

## 3. Media

| File name | Used by | Size (px) | Alt text (English) | Alt text (Bangla) |
| --- | --- | --- | --- | --- |
| `hero-classroom.jpg` | hero pattern | 1440×810 | "Students in a computer lab (demo photo)" | "কম্পিউটার ল্যাবে শিক্ষার্থীরা (ডেমো ছবি)" |
| `course-web-design.jpg` | course card | 640×400 | "Web design course (demo illustration)" | "ওয়েব ডিজাইন কোর্স (ডেমো)" |
| `course-graphic.jpg` | course card | 640×400 | "Graphic design course (demo illustration)" | "গ্রাফিক ডিজাইন কোর্স (ডেমো)" |
| `course-wordpress.jpg` | course card | 640×400 | "WordPress course (demo illustration)" | "ওয়ার্ডপ্রেস কোর্স (ডেমো)" |
| `teacher-1.jpg` … `teacher-3.jpg` | teacher cards | 400×400 | "Portrait placeholder for demo teacher N" | — (portraits: name in `alt`, no biography) |
| `notice-generic.jpg` | notice fallback | 1200×630 | "Notice board (demo)" | "নোটিশ বোর্ড (ডেমো)" |

Because I cannot create real photographs, the demo WXR points featured images at
**picsum.photos** URLs and each README says so. Upload your own photos later and
the theme needs no changes — only the media library does.

Theme image sizes registered on day 43:

```php
add_image_size( 'shikkha-card', 640, 400, true );   // course/teacher cards
add_image_size( 'shikkha-hero', 1440, 810, true );  // front-page hero
```

## 4. Menus

**Primary** (theme location `primary`):

```
Home → Courses → Teachers → Notices → About → Contact        + "Admission" (custom link, CTA style)
```

**Footer** (theme location `footer`): `About · Courses · Notices · Contact`

**Legal** (theme location `legal`): `Privacy Policy · Terms (demo)`

Rules I follow when building menus:

- Never hardcode links into templates — day 46 shows the `wp_nav_menu()` call with a fallback.
- The "Admission" item is a **custom link** to `#admission` or `/contact/`; labelling it as a button happens in CSS via a body/nav class, not by inventing a menu-item type.
- Menus are re-ordered in the dashboard, so the template must not assume a fixed count.

## 5. Widget areas the theme registers

| Location | Slug | Demo widgets |
| --- | --- | --- |
| Sidebar | `sidebar-1` | Search, Recent notices (list), Text: "Admission open (demo)" |
| Footer 1 | `footer-1` | Text: short about + dummy address |
| Footer 2 | `footer-2` | Pages list |
| Footer 3 | `footer-3` | Text: contact details (`01XXXXXXXXX`) |

Every area must survive being **empty** (`is_active_sidebar()`), because the demo
WXR does not create widgets — the user adds them, and an empty footer column must
not break the grid.

## 6. What the WXR does *not* include

- No users beyond the admin you create at install time (importing users is a security footgun).
- No widgets (WordPress WXR cannot port widget settings reliably).
- No theme options — the theme ships sane defaults, and the Customizer (day 46) overrides them.
- No real personal data. Ever.
