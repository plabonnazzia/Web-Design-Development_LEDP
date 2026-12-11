# Project 04 test harness

Two `requests`-based scripts that talk to a running WordPress over HTTP. They are
the scripts that produced the results table in `../README.md`; they are shipped so
the numbers can be re-checked, not as a polished test suite.

```bash
python3 matrix4.py    # 35 assertions: slots, booking, race, validation, lookup, admin, theme
python3 matrix4b.py   # 12 assertions: JSON slot feed, admin filters, no_show, delete, logout
```

The script expects the site at `http://127.0.0.1:8899` and reads the admin
credentials **from the environment** — nothing is hard-coded here:

```bash
WP_USER=admin WP_PASS='your-local-password' python3 matrix4.py
```

Without `WP_PASS` the admin-section assertions are skipped. The run also needs
three tiny helper endpoints dropped into the WordPress root for the run only:

| Helper | What it does |
| --- | --- |
| `_reset4.php` | `DELETE FROM wp_sheba_appointments` — starts every run from an empty table |
| `_ids4.php` | title → doctor ID map, so the scripts stop hard-coding `id=34` |
| `_row4.php?ref=SHB-…` | one appointment row as JSON, to check `status` and `slot_key` after an admin action |

Those three files are deliberately **not** part of the theme or plugin: they are
test scaffolding that reads the database directly, and they must never sit on a
real site. Delete them after a run.
