# Day 49 — Polish: accessibility, responsive QA, security, performance

**Topic:** The pass that separates "it works" from "it is finished" — four checklists run against the whole site before release.
**Course unit:** WordPress module (course outline days 38–50) · day 12 of 13.
**Reuses:** day 30 (contrast + badge semantics), day 31 (responsive QA), day 34/36/37 (security habits), day 44–48 (the code being audited).

---

## What I built

| File | Purpose |
| --- | --- |
| `qa-checklist.md` | The four checklists as runnable items, with **empty** result columns for you to fill — I will not invent scores |
| `security-review.md` | A file-by-file review of the project code: what each escape/sanitise/nonce protects, and what is deliberately *not* handled |
| `performance-notes.md` | What was measured vs what could only be reasoned about, plus the cheap wins and the traps |

This day is deliberately **not** new features. Nothing gets added on day 49.

## Key concepts

- **Accessibility is a checklist, not a vibe:** keyboard reachability, visible focus, landmark structure, form labels, alt text, heading order, colour contrast, no motion traps. Each is binary and testable.
- **Contrast is arithmetic:** 4.5:1 for body text, 3:1 for large text and UI borders. The design-spec palette was chosen against these numbers on day 26 — verify, don't assume.
- **Responsive QA means specific viewports:** 320 / 360 / 414 / 768 / 1024 / 1280 / 1440, plus 200% browser zoom, plus a real "large text" OS setting. "It looks fine on my laptop" is not a test.
- **Security review is a habit of asking "what does this line protect against?"** for every `esc_`, `sanitize_`, `wp_verify_nonce`, `current_user_can`, `$wpdb->prepare`. Code with none of those five is a finding.
- **`$wpdb` is raw SQL:** every variable must be a placeholder in `prepare()`. `%s`, `%d`, `%f` are types, not formatting. Table names cannot be placeholders — whitelist them.
- **Escaping is contextual:** `esc_html()` in text nodes, `esc_attr()` in attributes, `esc_url()` in `href`/`src`, `esc_js()`/`wp_json_encode()` in inline JS, `wp_kses_post()` where HTML is expected. One function does not cover all five.
- **Performance work starts with measurement, not caching plugins.** What you can measure here: query count, enqueued asset bytes, image dimensions, render-blocking CSS. What you cannot measure without a browser: LCP/CLS/INP. Say which is which.
- **The cheap wins are boring:** `loading="lazy"` below the fold, `width`/`height` on images (prevents CLS), no jQuery on pages that don't need it, `no_found_rows` on non-paginated queries, transients for expensive queries, and not autoloading huge options.
- **A checklist you don't record is a checklist you didn't run.** Empty columns are honest; filled-in numbers you didn't measure are fiction.

## Files

`qa-checklist.md`, `security-review.md`, `performance-notes.md`, `README.md`.

## How to run

Work through `qa-checklist.md` on a real install, one section at a time, and record
the result as you go. Then re-read `security-review.md` next to the actual files.

## Practice ideas

1. Run the contrast checks on the dark palette with a real tool and record the numbers.
2. Tab through the whole site with no mouse and list every place the focus ring disappears.
3. Turn off images: does the page still make sense? (That is what alt text is for.)
4. Add one `$wpdb->prepare()` violation on purpose in a scratch copy, then find it with a grep for `$wpdb->query` without `prepare`.
