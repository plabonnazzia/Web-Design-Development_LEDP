# Day 50 — Release: final README, packaging, tagging v1.0.0

**Topic:** Turning a working site into a shippable artifact — documentation, version numbers, packaging and the tag that makes it a release.
**Course unit:** WordPress module (course outline days 38–50) · day 13 of 13 (module project).
**Reuses:** every previous day. Nothing new is built today; things are finished.

---

## What I built

| File | Purpose |
| --- | --- |
| `release-checklist.md` | The 40-item go/no-go list: content, security, accessibility, packaging, git, docs — with the exact commands |
| `version-strategy.md` | How versions are numbered across the theme, plugin and repo, and what SemVer actually promises here |
| `README.md` | These notes |

## Key concepts

- **A release is a decision, not a date.** The checklist exists so the decision has evidence behind it.
- **Three version numbers, three scopes:** theme (`shikkha`), plugin (`shikkha-core`), repo tag (`v1.0.0`). They may differ; the release notes must say which combination is tested.
- **`Version:` in the plugin header and the theme `style.css` is what WordPress shows** — the constant in PHP is for your own cache-busting. Keep both in sync or browsers serve stale assets after an update.
- **SemVer, applied honestly:** `MAJOR` = a change that breaks someone's saved settings or template overrides; `MINOR` = new features, backwards compatible; `PATCH` = fixes only. For a WordPress theme, changing a template filename that a child theme overrides is a **breaking** change.
- **Packaging excludes development files:** no `.git`, no `node_modules`, no `dist/`, no editor configs. The zip contains one folder named after the slug — `shikkha/` and `shikkha-core/` — because that folder name becomes the install path.
- **`uninstall.php` behaviour is a release decision:** remove options, keep content. Write it down so a client's data is never a casualty of a "cleanup".
- **The README is part of the product:** what it is, how to install, what is demo data, what is not tested, licence. If it is not in the README, it does not exist for the person evaluating your work.
- **Tag, don't just commit:** `git tag -a v1.0.0 -m "…"` records the exact tree that was tested. The `release.yml` workflow (phase 8) builds zips from tags.
- **Demo content stays demo.** Before publishing: grep for real names, real phone numbers, real client logos. In this repo: `01XXXXXXXXX`, `@example.com`, "Demo" everywhere.

## Files

`release-checklist.md`, `version-strategy.md`, `README.md`.

## How to run

Follow `release-checklist.md` from top to bottom. Only when every item is ticked:

```bash
git tag -a v1.0.0 -m "Coaching-centre theme + plugin, first releasable version"
git show v1.0.0 --stat | head -30      # confirm the tag points at what you tested
# the user pushes; this repo never pushes on its own
```

## Practice ideas

1. Bump the plugin to `1.0.1` with a one-line bug fix, and write the changelog entry that justifies `PATCH` instead of `MINOR`.
2. Build the zips by hand and diff their file lists against the repo — find the three files that should have been excluded.
3. Write the "known issues" section of a release note for this project, honestly (it has at least two).
4. Add `readme.txt` in WordPress.org format to `shikkha-core` and see which sections the plugin directory expects.
