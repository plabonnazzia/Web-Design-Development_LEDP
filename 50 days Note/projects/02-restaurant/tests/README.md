# Project 02 test harness

`matrix2.py` — **41 assertions**: the menu (A), the reservation form (B), the
admin screen (C), the dish meta box (D), source checks (E).

```bash
WP_USER=admin WP_PASS='your-local-password' python3 matrix2.py
```

Needs WordPress with `swad-core` and the Swad theme active and
`../demo-content/swad-demo.xml` imported (12 dishes, 4 sections, 3 diet tags,
`/book-a-table/` carrying `[swad_reservation]`).

## Helpers

| Helper | Used for |
| --- | --- |
| `_check2.php` | `?code=SWD-XXXXXX` returns that reservation; with no query it returns row counts, `capacity` and `max_party` |
| `_purge2.php` | deletes reservations with `@test.example` |

The harness purges **before** it runs as well as after: an aborted run must not
leave twelve covers in the slot the capacity test needs.

## What it actually checks

Twelve dishes on `/menu/` in four sections; a section archive and a diet archive
that contain only their own dishes; an unavailable dish still listed, marked
`is-sold-out`, and saying "Sold out" on its own page; a booking that redirects
with a `SWD-` code and lands in the table as `pending` with the party size and
date intact; the honeypot answering "sent" while storing nothing; a bad nonce,
thirteen covers, a past date, a junk email and a 03:17 booking each refused; the
**capacity rule** — 12 covers accepted, the second 12 on the same slot refused
with `capacity`; the admin confirming through a nonced link; a bad nonce getting
403 and changing nothing; the screen closed to visitors; the dish meta box
rendering with the stored price.

## Not tested

Visual rendering, the date picker's client-side `min`, email, MySQL, the plugin
being deactivated mid-session, `uninstall.php` execution, and load.
