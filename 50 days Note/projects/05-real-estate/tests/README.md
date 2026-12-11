# Project 05 test harness

`matrix5.py` is the script that produced the results table in `../README.md`:
51 assertions across filtering, viewing requests, the calculator and the theme.

```bash
python3 matrix5.py     # expects WordPress on http://127.0.0.1:8899
```

Credentials come **from the environment**, never from this file:

```bash
WP_USER=admin WP_PASS='your-local-password' python3 matrix5.py
```

Without `WP_PASS` the admin-section assertions are skipped. The run also needs
four helper endpoints in the WordPress root, used only for the run and deleted
afterwards:

| Helper | Purpose |
| --- | --- |
| `_purge5.php` | deletes every `basha_viewing` post so each run starts clean |
| `_viewings5.php` | the stored viewing requests (name, phone, date, slot, handled flag) as JSON |
| `_reg5.php` | which patterns, areas and types are registered |
| `_countprops5.php` | property/term counts plus a three-property sample, used when checking the WXR import |

They read the database directly and must not exist on a real site.
