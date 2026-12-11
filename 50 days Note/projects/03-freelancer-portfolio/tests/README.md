# Project 03 test harness

`matrix3.py` — **38 assertions**: the work grid (A), the enquiry form (B), the
inbox (C), source checks (D).

```bash
WP_USER=admin WP_PASS='your-local-password' python3 matrix3.py
```

Needs WordPress with `folio-core` and the Folio theme active and
`../demo-content/folio-demo.xml` imported (6 projects, 4 skills, `/contact/`
carrying `[folio_contact]`).

## Helpers

| Helper | Used for |
| --- | --- |
| `_check3.php` | `?email=...` returns the newest enquiry from that address; with no query it returns row counts and the "enquiries closed" flag |
| `_purge3.php` | deletes enquiries with `@test.example` |

## What it actually checks

Six project cards on `/work/`; `?skill=wordpress` narrowing to the three
WordPress projects; the filter chips being real links with `aria-current` on the
active one; an invented skill not fatal; a project page showing client, role,
year and the live URL; the enquiry form carrying a nonce and a honeypot; a valid
enquiry storing with an `FL-` reference and status `new`; no name / junk email /
two-character message each refused; the honeypot looking successful and storing
nothing; the inbox listing it, the row opening a detail view with the reference
and the message, the `replied` action redirecting with a notice and changing the
status; a bad nonce not deleting anything; the dashboard widget; the inbox closed
to visitors.

## Not tested

Visual rendering, the budget dropdown's effect on anything downstream (it is
stored, not routed), email, MySQL, `uninstall.php` execution, load.
