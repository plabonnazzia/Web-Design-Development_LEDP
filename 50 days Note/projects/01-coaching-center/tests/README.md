# Project 01 test harness

`matrix1.py` — **36 assertions**, five sections: the public pages (A), the
admission form (B), the lookup page (C), the admin queue (D), source checks (E).

```bash
WP_USER=admin WP_PASS='your-local-password' python3 matrix1.py
```

Needs WordPress with `shikkha-core` and the Shikkha theme active and
`../demo-content/demo-content.xml` imported; the demo content puts
`[shikkha_admission]` and `[shikkha_result]` on `/admission/`.

## Helpers

Admissions live in a custom table, so they cannot be read over HTTP. These two
files go in the WordPress root and must not exist on a real site:

| Helper | Used for |
| --- | --- |
| `_check1.php` | `?ref=SHK-XXXXXX` returns that admission as JSON; with no query it returns the row count and the per-status counts |
| `_purge1.php` | deletes rows whose email ends `@test.example` |

## What it actually checks

A valid submission redirects with a `SHK-` reference, the row is `pending`, the
course *title* was copied into the row, "not sure yet" stores an empty title, a
bad nonce / junk email / five-digit phone / empty name are each refused with
their own reason, a second submission gets a **new** reference (the plugin does
not dedupe — see the README's decision list), the lookup shows the applicant and
says "not found" for a wrong reference, the admin can approve a row, a bad nonce
returns 403 and changes nothing, an invented status is refused, and the screen is
closed to visitors.

## Not tested

Anything visual or interactive (no browser here), email, MySQL, `uninstall.php`
execution, load, and the translated `bn_BD` catalogue that ships with this
project — the `.mo` file exists but nothing in this harness switches locale.
