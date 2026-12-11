# Project 06 — Kajkhoj (theme `kajkhoj-starter` + plugin `kajkhoj`)

> **Scenario — demo, no real employer.** A job board for Chattogram: fourteen
> fictional vacancies across six categories and four locations, a filter bar whose
> state lives in the URL, a front-end "post a job" form that lands in a moderation
> queue, applications to a job stored as a private queue, closing dates that take
> a job off the board by themselves, and `JobPosting` structured data.
>
> Every company, salary, reference number and email address in this folder is
> invented. The employer domain is `.example` on purpose.

---

## 1. What this is

| Part | Slug | Contains |
| --- | --- | --- |
| Theme | `kajkhoj-starter` | 12 templates, 3 template parts, a sticky header, 2 widget areas, 2 menus, `editor.css`, one 17-line script, a `.pot` |
| Plugin | `kajkhoj` | job CPT + **category / location / type** taxonomies, a **private application CPT**, 9 meta fields, **GET-based filtering**, 4 shortcodes, **front-end submission with a moderation queue**, a daily expiry sweep, `JobPosting` JSON-LD, `uninstall.php`, a `.pot` |
| Distinguishing idea from projects 02–05 | — | **two anonymous write paths and a workflow between them.** A visitor can create a job (pending) and an application (pending); a moderator turns either into a published job or a shortlist. Everything is a normal post with a normal status, so WordPress's own list tables, capability checks and nonces do the work. |

```
projects/06-job-board/
├── README.md
├── demo-content/kajkhoj-demo.xml   ← WXR: 14 terms, 15 jobs, 3 applications, 4 pages, 2 notes
├── theme/kajkhoj-starter/          ← 17 PHP files, 1 stylesheet + editor styles, 1 script, .pot
├── plugin/kajkhoj/                 ← 11 PHP files, .pot
└── tests/matrix6.py                ← the 111-assertion harness
```

How this differs from project 05, which was also a CPT + meta + GET filters
project: 05 had no write path at all — a viewing request was a private post and
that was the end of it. Here **two** untrusted write paths exist, both rate
limited, both honeypotted, both landing in a queue that has states, and both
moderated on one screen. The state lives in `post_status` plus one meta key, not
in a custom table (project 02) and not in a UNIQUE-index slot table (project 04).

## 2. The three moving parts

```
visitor                      plugin                        admin
────────                     ──────────────────────        ──────────────────
/jobs/?category=it&…   ──►   pre_get_posts + meta/tax ──►  the board, 10/page
[post-a-job]                 nonce + honeypot +
                             rate limit (3/hour/IP)   ──►  pending job ──► Moderation ▸ Approve ▸ publish
job page ▸ apply             nonce + honeypot         ──►  pending application ▸ Shortlist / Reject ▸ private
                                                              │
closing date ──────────────► wp-cron kajkhoj_daily_expire ──► post_status = kajkhoj_expired
```

Three rules hold it together:

1. **The closing date is the promise, not the cron.** A job whose deadline has
   passed disappears from the board on the next request even if the daily sweep
   has not run yet; the sweep only flips the status so the admin list agrees with
   the board. Its URL keeps working and says "closed", because a link someone
   saved should explain itself rather than 404.
2. **Nothing anonymous is trusted.** Both write paths use a nonce, a honeypot
   field that only a script would fill, and a per-IP transient counter. A
   honeypot hit gets a success page and stores nothing (so an attacker learns
   nothing), and does not spend a rate-limit slot (so real users are not punished
   for a bot's traffic).
3. **Structured data is built from what exists.** `JobPosting` omits
   `baseSalary` when salary is empty and omits `validThrough` when there is no
   date; it is never printed for an expired job. Invented schema is worse than no
   schema.

## 3. Install

Requires WordPress 6.5+ and PHP 8.0+ (tested on WP 7.2 / PHP 8.3, SQLite).

```bash
cp -r theme/kajkhoj-starter /path/to/wp/wp-content/themes/
cp -r plugin/kajkhoj       /path/to/wp/wp-content/plugins/
```

1. **Appearance → Themes →** activate **Kajkhoj Starter**. It renders without the
   plugin and says so in a notice; there are just no jobs.
2. **Plugins → Kajkhoj →** activate. Seeds 6 categories, 4 locations, 4
   employment types, registers the post types and the `kajkhoj_expired` status,
   schedules `kajkhoj_daily_expire`, flushes `/jobs/`.
3. **Settings → Permalinks →** Save.
4. Create four pages: `home` (`[kajkhoj_filters title="Filter the board"]` +
   `[kajkhoj_jobs count="6"]`), `post-a-job` (`[kajkhoj_post_job]`), `about`,
   `notes` (empty; set as the posts page). Set `home` as the front page in
   **Settings → Reading**.
5. **Tools → Import → WordPress →** `demo-content/kajkhoj-demo.xml`, then set the
   front page again (the importer does not carry `page_on_front`).

Shortcodes: `[kajkhoj_jobs count="10" category="" location="" type="" columns="1"]`,
`[kajkhoj_filters title=""]`, `[kajkhoj_post_job]`, `[kajkhoj_apply]` (already on
the single job template).

Closing dates in the WXR are fixed dates. The board hides a job once its closing
date has passed, so an import after March 2027 gives you an empty board until you
edit the `_kajkhoj_deadline` fields — that is the feature working, not a bug.

## 4. What was actually tested

`tests/matrix6.py`, **111/111 assertions passing**, run three times: twice in a
row against the same database, and once after deleting every post and page in the
site and re-importing `demo-content/kajkhoj-demo.xml` through the real
WordPress importer (0 failures, 24 items, 14 terms). Runtime: WordPress 7.2,
PHP 8.3, SQLite, `php -S`, all requests over HTTP.

### 4.1 Board and filters (`/jobs/`, 29 assertions)

| Check | Result |
| --- | --- |
| Archive page 1 = 10 cards, page 2 = 3, count line says "13 jobs open" | PASS |
| A job 6 days past its deadline is absent from both pages | PASS |
| …but its own URL returns 200 and shows the closed badge | PASS |
| A `pending` job is invisible to visitors | PASS |
| `?category=it` = 6, `&location=chattogram` = 3, `?location=remote` = 2, `?type=internship` = 1 | PASS |
| `?min_salary=50000` = 2, `?category=it&min_salary=30000` = 4 | PASS |
| A job with **no** salary is not dragged in by a salary filter | PASS |
| `?q=nurse` = 1, an injected `<script>` in `q` comes back escaped | PASS |
| Unknown category / unknown sort key are dropped, not fatal | PASS |
| `sort=closing` puts today's deadline first; `sort=salary` puts ৳95,000 first | PASS |
| Taxonomy archives `/job-category/it/` = 6, `/location/remote/` = 2, `/employment/internship/` = 1 | PASS |
| The filter dropdowns keep what was chosen; a Clear link appears | PASS |
| No PHP notices or warnings in the output | PASS |

### 4.2 Front-end submission (`/post-a-job/`, 22 assertions)

Valid submission → 302 with `?kajkhoj_submitted=1`, stored as `pending`, with a
`KJ-XXXX` reference and `_kajkhoj_submitted_from = front-end`. It does **not**
appear on the board before review. Refused with `kajkhoj_errors=fields`: empty
title, a closing date in the past, a closing date 200 days out, `not-an-email`,
a 9-character description, an invented category. Refused with
`kajkhoj_errors=nonce`: a bad nonce. `min > max` is **swapped**, not rejected,
and the stored range is checked afterwards (25000..30000). The 4th submission in
an hour from the same IP gets `kajkhoj_errors=limit`. A filled honeypot gets a
success redirect and stores nothing.

### 4.3 Applications (14 assertions)

Apply from a job page → `?kajkhoj_applied=sent`, a `pending`
`kajkhoj_application` with name, email, phone, CV link and state `new`.
Refused: a 9-character message, a junk email, a 2-digit phone, a
`javascript:` CV link, a bad nonce. A closed job has no form, says why, and
refuses a direct POST with `kajkhoj_app_errors=closed`. The honeypot stores
nothing.

### 4.4 Moderation (15 assertions)

Admin login, then `edit.php?post_type=kajkhoj_job&page=kajkhoj-moderation`: it
loads, lists the pending job, lists the two new applications, does **not** list
the shortlisted one, and shows the next scheduled expiry run. Approve is a
nonced GET that redirects with `kajkhoj_done=approved` and really publishes the
job; afterwards the "waiting for review" table is empty. A moderation URL with a
bad nonce changes nothing. The Applications list has State and Contact columns,
the Jobs list has Salary and Closes.

### 4.5 Expiry and structured data (16 assertions)

Moving a job's deadline to yesterday and calling the sweep flips its status to
`kajkhoj_expired`; the board drops it on the next request, the URL still returns
200 with the closed badge, and the daily cron is scheduled. A live job prints
exactly one valid `JobPosting` block with `validThrough`, BDT `baseSalary` with
both min and max, `employmentType: FULL_TIME` and the hiring organisation; a job
with no salary omits `baseSalary`; an expired job prints no JSON-LD at all; the
archive prints none.

### 4.6 Theme and source checks (15 assertions)

Home renders with the six newest jobs and the filter bar; exactly one `<h1>` per
page; the skip link comes before the header; the nav toggle declares
`aria-expanded`; the sidebar widget renders on a single post; a 404 returns 404;
site search works; the stylesheet is enqueued; `uninstall.php` is guarded by
`WP_UNINSTALL_PLUGIN`; no superglobal is echoed raw; no `var_dump`/`print_r`/
`error_log` anywhere.

### 4.7 Not tested — the honest part

* **Nothing visual.** No screenshot file exists in this folder because there is
  no GUI browser here. Layout, responsive behaviour below 760px, the mobile menu
  opening, focus rings, colour contrast and print styles are **not verified**.
* **WP-Cron never fired.** The sweep was called directly; the scheduling is
  proven (`wp_next_scheduled` returns a timestamp), the firing is not.
* **Real email.** Nothing in this project sends mail; the `.example` addresses
  are decoration.
* **`uninstall.php` never ran.** Only its guard is checked.
* **MySQL.** Everything ran on SQLite through the official drop-in. The
  `meta_query` pieces (`NOT EXISTS`, `NUMERIC`, `DATE`) are the ones most likely
  to behave differently on MySQL. Untested.
* **Load.** A handful of sequential requests, no concurrency, no rate-limit test
  from two different IPs.
* **The import was into a site whose content had just been deleted**, not into a
  pristine install.

## 5. Bugs this testing found (and fixed)

1. **A fatality hiding in plain sight.** `includes/submit.php` called
   `prec_html_e( 'Applications to (email)' … )`. `php -l` passes — it is a
   function call, not a syntax error — and the page would have died the moment
   that branch rendered. Found by grepping `_e(` before running anything. It is
   now `esc_html_e`.
2. **Expired jobs stayed on the board.** The query had no deadline clause: the
   archive reported "14 jobs open" and listed a job that had closed six days
   earlier, because its status was still `publish` — the cron had not run yet.
   Fixed with a clause that keeps a job only if its deadline is today or later,
   **plus `NOT EXISTS`** for jobs with no deadline at all. That clause is an
   `OR`, which then broke the `pre_get_posts` merge (it would have nested an
   `OR` inside an implicit `AND` and lost the taxonomy filter), so the merge now
   rebuilds the set with an explicit `relation => AND` and adds clause by clause.
3. **A malicious CV link was silently accepted.**
   `esc_url_raw('javascript:alert(1)')` returns `''`, so a validator that tests
   the *sanitised* string sees "no link given" and lets the application through.
   Validation now tests the **raw** value for an `http(s)` scheme and sanitises
   afterwards. Same rule as project 05's `is_email()` lesson: validate raw,
   then clean.
4. **Six of the first 111 failures were the harness's fault, not the plugin's.**
   The purge script cleared transients named `kajkhoj_rate_*`, but the real key
   is `kajkhoj_rl_<md5(ip)>` — so the rate limit was never reset and every later
   submission looked limited. And the sidebar assertion ran against the home
   page, which uses `page.php` and has no sidebar by design. Both fixed in the
   harness; the plugin was right.

## 6. Decisions worth defending

* **Applications are a CPT, not a table.** Project 02 used custom tables and
  project 04 a UNIQUE-index slot table; repeating either would have taught
  nothing. A private CPT gives search, capability checks, list tables and
  pagination for free, and `post_status` already is a state machine.
* **No CV upload.** Uploads mean `wp_handle_upload`, MIME sniffing, storage
  quotas, a retention policy and a privacy notice. A demo should not pretend to
  have those; applicants paste a link, and the README says so.
* **Rate limiting by transient, not by table.** Three submissions per hour per
  IP, keyed by `md5(ip)` and filterable through
  `kajkhoj_submit_limit_per_hour`. It is trivially bypassable by an attacker
  with many IPs — it is a speed bump against a bored visitor, not a security
  control, and it is documented as such.
* **`kajkhoj_expired` is a real post status, not a meta flag.** It keeps expired
  jobs out of every default loop, keeps them editable in the admin, and lets the
  public single page keep answering.
* **The theme is a starter.** Almost all the logic is in the plugin so that
  switching themes does not lose jobs, and switching the plugin off does not
  white-screen the site.

## 7. Licence

GPL-2.0-or-later, same as WordPress. Text and demo data are course material.
