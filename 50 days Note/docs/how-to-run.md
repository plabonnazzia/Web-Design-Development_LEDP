# How to run any of this

Three levels, in increasing order of effort:

1. **Just look at the day pages** — no server, no WordPress. Open any
   `day-NN-…/index.html` in a browser.
2. **Run the seven projects on a real WordPress** — Docker (nothing installed on
   your machine) or an existing install (fastest if you already have one).
3. **Reproduce the test numbers** — `scripts/verify.sh --runtime` and the
   per-project harnesses.

---

## 1. The day pages

Every day folder that has a page is standalone: open `index.html` directly, or
serve the folder so relative paths behave exactly as they will online:

```bash
python3 tools/build-pages.py --out _site     # builds an index + copies the pages
python3 -m http.server 8080 --directory _site
```

Days 27–28 are planning documents, 32–37 are PHP exercises that need a server
with PHP, and 38–50 are WordPress notes; their READMEs say what to run. The build
script labels them so nobody clicks a card expecting a page and gets a 404.

## 2. Running a project on WordPress

### With Docker (nothing to install, but see the warning)

```bash
docker compose up -d --build          # WordPress 6.7 + MySQL 8
docker compose run --rm cli setup     # install WP, link the 14 theme/plugin folders
docker compose run --rm cli seed 07   # activate project 07 and import its demo content
open http://localhost:8080/wp-admin   # admin / demo1234
```

`cli setup` symlinks every theme and plugin from this repository into
`wp-content`, so editing a file here changes the running site immediately.

> **Not runtime-tested.** There is no Docker in the environment where this
> repository was written; the compose file and `scripts/docker-entrypoint.sh` are
> reviewed, not executed. If the first `up` misbehaves, the manual route below is
> the one that has actually been used.

### On a WordPress you already have

1. Copy `projects/NN-…/theme/<slug>` into `wp-content/themes/` and
   `projects/NN-…/plugin/<slug>` into `wp-content/plugins/` (a symlink works).
2. Activate the plugin, then the theme. Plugins seed their own terms and tables
   on activation.
3. **Settings → Permalinks → Save** (the CPT archives need their rewrite rules).
4. **Tools → Import → WordPress** → the project's `demo-content/*.xml`. Tick
   "download and import file attachments" only if you also want the images.
5. Set the front page: the importer does not carry `page_on_front`. Create or
   pick `home` and set it under **Settings → Reading**. (The Docker `seed`
   command and each project's setup helper do this for you.)
6. Optional: **Appearance → Customize** for the phone, address and opening hours
   — every default is a placeholder (`01XXXXXXXXX`, `hello@example.com`).

### From a zip, the way a client would

```bash
python3 tools/build-dist.py            # 14 zips into dist/
```

Then Appearance → Themes → Add New → Upload Theme → `shikkha.zip`, and Plugins →
Add New → Upload Plugin → `shikkha-core.zip`. Finish with **Settings →
Permalinks → Save** in a *fresh* page load: the rewrite rules are only correct
once the plugin's post types are registered, which is why activating and
flushing in the same request is not enough. (That is a real trap, not a
technicality — it cost an hour during packaging.)

All 14 zips were installed this way into a throwaway WordPress before release;
see `docs/final-manual-checklist.md` for what that did and did not prove.

### In the browser, with no server at all

`blueprints/*.json` are WordPress Playground blueprints: they install the zip,
import the demo content and set the front page. They need the repository to be
published first, because the URLs point at `raw.githubusercontent.com`, and the
zips only exist after a release has run:

```bash
# pass your own GitHub user and the repository name, e.g.
python3 tools/make-blueprints.py --owner plabonnazzia --repo wordpress-web-design-50-days
```

Then load `https://playground.wordpress.net/?blueprint-url=` followed by the raw URL
of the JSON in `blueprints/` (the script prints it).
**Not runtime-tested** — no browser in the environment that built this.

## 3. Reproducing the test numbers

```bash
# static: day folders, blueprints, structure, WXR, .pot, JSON, YAML
bash scripts/verify.sh

# add the linters when they are installed
composer install && npm install
bash scripts/verify.sh --require-tools

# runtime: the project matrices (needs a live WordPress + imported demo content)
WP_BASE=http://127.0.0.1:8899 WP_USER=admin WP_PASS='…' \
  bash scripts/verify.sh --runtime --project 07
```

Each project's `tests/README.md` says which helper files must be copied into the
WordPress root, and what its harness deliberately does not cover.

The numbers as of the last commit:

| Project | Harness | Assertions |
| --- | --- | --- |
| 01 Shikkha | `tests/matrix1.py` | 36 |
| 02 Swad | `tests/matrix2.py` | 41 |
| 03 Folio | `tests/matrix3.py` | 38 |
| 04 Sheba | `tests/matrix4.py` + `matrix4b.py` | 35 + 12 |
| 05 Basha | `tests/matrix5.py` | 51 |
| 06 Kajkhoj | `tests/matrix6.py` | 111 |
| 07 Ghuraghuri | `tests/matrix7.py` | 133 |

## What none of this proves

* **No visual claim.** There is no GUI browser in the environment where this was
  built, so layout, breakpoints, focus states, contrast and the jQuery
  interactions are unverified. `screenshots/README.md` is a capture list, not a
  gallery.
* **MySQL is untested.** Everything ran on SQLite through the official drop-in.
  The two places most likely to differ are noted in project 07's README.
* **No email, no payments, no cron delivery**, no concurrency, no load test.
* **`uninstall.php` never ran.** Only its guard is checked.
