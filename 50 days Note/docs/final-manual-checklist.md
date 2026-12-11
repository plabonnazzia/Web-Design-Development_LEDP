# Final manual checklist

Everything below needs a browser, a second machine or a real mail server, and
none of those existed in the environment that built this repository. The
automated half is done: 457 HTTP assertions across the seven projects, php -l on
278 files, phpcs WordPress-Extra clean, html-validate on 30 day pages, 44
structural checks (including text domain vs folder vs .pot), and the 14 zips in `dist/` installed through WordPress's own
upgrader into a throwaway copy, activated, and rendered.

Tick these off in order; each one takes minutes, and each one is a thing a green
test run cannot tell you.

## 0. What is already done on this side of the wire

The fourteen zips in `dist/` were installed with `Theme_Upgrader` / `Plugin_Upgrader`
(the code behind "Upload Theme" and "Upload Plugin") into a second WordPress copy,
activated one project at a time, and every project's front page and its own post
type archives answered **200 with exactly one `<h1>` and no PHP notice** — 7
front pages, 9 archives, 0 fatals. That is what the upgrader proves: the archives
are valid, the headers are read, the folder names are right, the plugin activates
without a fatal. It does not prove anything about *looking* at them.

## 1. Install the zips the way a client would (20 min)

1. Fresh WordPress on a host you control, nothing else installed.
2. Appearance -> Themes -> Add New -> Upload Theme -> `shikkha.zip` -> Install
   -> Activate. Repeat for the other six themes only if you are testing them
   separately; each project's theme expects its own plugin.
3. Plugins -> Add New -> Upload Plugin -> `shikkha-core.zip` -> Install ->
   Activate. Watch for "headers already sent" or a permission complaint - both
   mean the zip is fine but the host is not.
4. Tools -> Import -> WordPress -> the project's `demo-content/*.xml`.
5. Settings -> Reading -> set the front page (the importer never does).
6. Settings -> Permalinks -> Save, twice. If the project archives 404 after the
   first save, the rewrite rules needed a second flush.
7. Delete `_check*.php` / `_purge*.php` from the server if you copied them up.
   They are test scaffolding and they are not in the zips.

## 2. Look at it (30 min)

For each of the seven projects, at 360, 768 and 1440 px:

- [ ] the hero does not clip, and the H1 is the biggest thing on the page
- [ ] the menu toggle opens, closes, and traps nothing (Tab reaches every link)
- [ ] focus rings are visible on links, buttons and form fields
- [ ] the forms' error states are readable, not red-on-red
- [ ] no horizontal scrollbar at 360 px
- [ ] images keep their aspect ratio and are not pixelated

Capture the screenshots listed in `screenshots/README.md` while you are there,
and fill in the Lighthouse tables in that file with real numbers.

## 3. Try to break one (30 min)

- [ ] submit each public form with JavaScript off - all four must still work
- [ ] submit a form twice quickly (double click) - do you get two rows?
- [ ] project 02: book 12 covers, then 12 more on the same slot - refused with
      a capacity message, not a PHP warning
- [ ] project 04: two browser windows, same slot, at the same time - one wins
      with a readable message (this is the UNIQUE index; it is the one test that
      genuinely needs two real clients)
- [ ] project 06: post three jobs from one IP in an hour - the fourth is refused
- [ ] project 07: run a quote on a tour with no calendar for that month

## 4. Mail and cron (15 min)

- [ ] install a mail-logging plugin, submit every form that claims to notify,
      and check the message arrives, has a sane subject and a working reply-to
- [ ] with WP-Cron disabled, run `wp cron event run --due-now` twice - project
      06's expiry sweep and nothing else should fire
- [ ] check the emails do not leak a raw `&amp;` or a `
` into the subject

## 5. MySQL, properly (30 min)

Everything was tested on SQLite through the official drop-in. On real MySQL:

- [ ] project 07's month filter and its text-column sort (see that README)
- [ ] project 04's UNIQUE index actually rejects the second insert
- [ ] every `dbDelta` run twice in a row leaves no duplicate index

## 6. The two things that are not tested at all

- [ ] `docker compose up -d --build` then `docker compose run --rm cli setup`
      and `seed 07` - the compose file has never been executed
- [ ] `https://playground.wordpress.net/?blueprint-url=...` with a published
      blueprint - the blueprints have never been executed either

If either fails, the manual route in `docs/how-to-run.md` is the one that has
been used, and fixing the compose file is a better use of an hour than
defending it.
