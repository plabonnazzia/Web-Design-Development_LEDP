# QA checklist — run before release

**Every result column is empty on purpose.** I have no browser in this sandbox, so
I cannot honestly fill in Lighthouse scores, screenshots or "looks good". Run it
yourself and write the numbers down. A checklist with invented results is worse
than no checklist.

Legend for your own use: ✅ pass · ❌ fail · — not applicable · 🚧 accepted risk (say why)

---

## 1. Accessibility

| # | Check | How | Result |
| --- | --- | --- | --- |
| 1.1 | Every interactive element reachable by Tab | keyboard only, no mouse | |
| 1.2 | Focus is always visible | Tab and watch the ring | |
| 1.3 | Skip link is the first tab stop and works | Tab once, press Enter | |
| 1.4 | One `<h1>` per page, headings in order | view source / browser outline | |
| 1.5 | Landmarks: header, nav, main, footer | screen reader or DOM inspect | |
| 1.6 | Every image has `alt`; decorative ones have `alt=""` | grep `img` tags | |
| 1.7 | Every form field has a `<label for>` (not placeholder-only) | tab through the form | |
| 1.8 | Error messages are announced, not just coloured | submit an invalid form with a screen reader | |
| 1.9 | Body text contrast ≥ 4.5:1, large text ≥ 3:1 | contrast checker | |
| 1.10 | Links are distinguishable without colour alone | view in greyscale | |
| 1.11 | No keyboard trap (menu, modal, dark-mode toggle) | Tab and Shift+Tab round the page | |
| 1.12 | `prefers-reduced-motion` respected | OS setting → reload | |
| 1.13 | Language attributes correct (`lang="en"`, Bangla text wrapped in `lang="bn"`) | view source | |
| 1.14 | Page still usable at 200% zoom | browser zoom | |
| 1.15 | Search form labelled | inspect `searchform.php` output | |

## 2. Responsive

| # | Viewport / condition | Check | Result |
| --- | --- | --- | --- |
| 2.1 | 320px | no horizontal scroll, text not clipped | |
| 2.2 | 360px | nav toggler works, tap targets ≥ 44px | |
| 2.3 | 414px | course cards single column | |
| 2.4 | 768px | 2-up grids, footer stacks | |
| 2.5 | 1024px | sidebar visible, no overlap | |
| 2.6 | 1280px | container 1140px, gutters even | |
| 2.7 | 1440px | hero/section heights per design spec | |
| 2.8 | Landscape phone | no fixed heights cutting content | |
| 2.9 | Long words / long site title | nothing overflows its container | |
| 2.10 | Bangla text rendering | Hind Siliguri loads, line-height comfortable | |
| 2.11 | Print preview | nav hidden, content readable, links not cut | |
| 2.12 | Images | never stretched, `width`/`height` set | |

## 3. Security

| # | Check | Where | Result |
| --- | --- | --- | --- |
| 3.1 | Every DB query user-supplied values use `prepare()` | plugin | |
| 3.2 | Every form has a nonce, verified server-side | theme + plugin | |
| 3.3 | Every privileged action checks `current_user_can()` | admin screens | |
| 3.4 | Every echo of dynamic data is escaped for its context | templates | |
| 3.5 | No `eval`, no `extract()`, no `unserialize()` on user input | grep | |
| 3.6 | No credentials in code; `wp-config.php` not in git | repo | |
| 3.7 | Uploads restricted to expected mime types | settings | |
| 3.8 | Login errors do not reveal whether a username exists | login form | |
| 3.9 | Admin pages unreachable when logged out (`?page=` direct URL) | browser, logged out | |
| 3.10 | Subscriber/Editor roles cannot reach admin-only screens | second user account | |
| 3.11 | `DISALLOW_FILE_EDIT` decision recorded | `wp-config.php` | |
| 3.12 | No debug output on the front end (`WP_DEBUG_DISPLAY` off) | view source | |

## 4. Performance

| # | Check | How | Result |
| --- | --- | --- | --- |
| 4.1 | Query count on the front page | Query Monitor plugin, or `SAVEQUERIES` | |
| 4.2 | Enqueued CSS/JS size (compressed) | DevTools Network, filtered | |
| 4.3 | Images have `width`/`height` (no CLS) | DevTools Lighthouse CLS | |
| 4.4 | Below-the-fold images lazy | inspect `loading` attribute | |
| 4.5 | No `no_found_rows` forgotten on non-paginated queries | grep `WP_Query` | |
| 4.6 | Autoloaded options < 800 KB | `SELECT SUM(LENGTH(option_value)) FROM wp_options WHERE autoload='yes'` | |
| 4.7 | No jQuery loaded on pages that do not use it | view source | |
| 4.8 | Transients used for expensive repeated queries | code review | |

### Lighthouse — left empty deliberately

Run it in Chrome on **your** install (DevTools → Lighthouse → Performance,
Accessibility, Best Practices, SEO; mobile; "Clear storage"):

| Page | Performance | Accessibility | Best Practices | SEO |
| --- | --- | --- | --- | --- |
| Front page | | | | |
| Course archive | | | | |
| Single notice | | | | |
| Contact page | | | | |
| 404 | | | | |

> I cannot produce these numbers: there is no browser in my environment, and a
> Lighthouse score depends on your host, your images and your network. Copy your
> real figures into this table — an empty cell is honest, an invented one is not.

## 5. Content & editorial

| # | Check | Result |
| --- | --- | --- |
| 5.1 | All demo data obviously fake (`01XXXXXXXXX`, `@example.com`, "Demo") | |
| 5.2 | No real client names, logos, testimonials or metrics anywhere | |
| 5.3 | Dates and the 7-day NEW badge behave correctly for today's date | |
| 5.4 | No lorem ipsum left in demo content | |
| 5.5 | Spelling consistent (`course` vs `Course` in headings) | |
| 5.6 | 404 page reachable and helpful | |
| 5.7 | Empty states: no posts, no widgets, empty archive, empty search | |
