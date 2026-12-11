# Release checklist — v1.0.0

Run in order. Record the result; do not skip a line because "it worked last time".

## 1. Content

- [ ] No lorem ipsum anywhere (`grep -ri "lorem" .`)
- [ ] All demo data obviously fake: `01XXXXXXXXX`, `@example.com`, "Demo" in names
- [ ] No real client names, logos, testimonials, photos or metrics
- [ ] Every page has a title and a meta description (or the theme provides one)
- [ ] 404 page reachable and useful; empty states reviewed (no posts / no widgets / empty search)
- [ ] Dates correct, 7-day "NEW" badge behaves for today

## 2. Security

- [ ] `wp-config.php` **not** in git; no credentials in any tracked file
- [ ] `WP_DEBUG` off for the release build (`WP_DEBUG_DISPLAY` definitely off)
- [ ] Every form has a verified nonce; every privileged action checks a capability
- [ ] Every query with user data uses `$wpdb->prepare()` (grep for `$wpdb->query(`)
- [ ] Every echoed dynamic value escaped for context
- [ ] Admin screens unreachable while logged out
- [ ] Tested with a Subscriber account, not only Administrator
- [ ] `DISALLOW_FILE_EDIT` decision made and recorded

## 3. Accessibility & responsive

- [ ] Day 49 `qa-checklist.md` sections 1 and 2 completed, results recorded
- [ ] Keyboard-only pass on front page, archive, single, contact, 404
- [ ] Contrast checked on the light **and** dark palette
- [ ] Tested at 320px and at 200% zoom

## 4. Packaging

- [ ] Theme folder name = slug = text domain: `shikkha`
- [ ] Plugin folder name = slug = text domain: `shikkha-core`
- [ ] `Version:` bumped in `style.css` (theme) and the plugin header, and matches the PHP constant
- [ ] `screenshot.png` present in the theme (1200×900) — or its absence is documented
- [ ] `languages/` contains `.pot` **and** the compiled `.mo` for `bn_BD`
- [ ] Zip contains exactly one top-level folder; no `.git`, `node_modules`, `dist`, editor configs
- [ ] `uninstall.php` keeps user content and removes only plugin options
- [ ] Install the zip on a **clean** WordPress: activate, import demo content, click through

## 5. Git & documentation

- [ ] `git status` clean; every day has its own commit
- [ ] README states: what this is, how to install, what is demo data, what was not tested, licence
- [ ] `PROGRESS.md` has no unchecked items before release
- [ ] Licence file present (MIT for the repo; themes/plugins state theirs in their headers)
- [ ] Changelog entry written for v1.0.0
- [ ] `git tag -a v1.0.0 -m "…"` created locally — **the user pushes**, not this repo

## 6. Known issues to state publicly

- [ ] SQL in days 35–37 and the plugin was **review-verified, not runtime-executed** in the author's environment (no MySQL server available)
- [ ] Lighthouse numbers are absent from the docs on purpose — run them on your own install
- [ ] Screenshots may be missing; `screenshots/README.md` lists the exact filenames expected
- [ ] Premium themes / page builders taught in the course are excluded for licensing reasons

## 7. After the tag

```bash
# local only — the author pushes
git push origin main
git push origin v1.0.0
```

Then: download the release zip, install it once more on a clean site, and confirm
the version string in Appearance → Themes matches the tag.
