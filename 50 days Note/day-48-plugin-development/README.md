# Day 48 — Plugin development: hooks, Settings API, shortcode, form handler

**Topic:** A complete small plugin — the four things every real plugin needs: an entry point, a settings screen, front-end output, and a safe way to accept a form submission.
**Course unit:** WordPress module (course outline days 38–50) · day 11 of 13.
**Reuses:** day 41 (plugin skeleton + shortcodes), day 34 (validation/CSRF → nonces), day 36 (writes → `$wpdb`), day 47 (where plugin code belongs).

---

## What I built

`plugin/day48-kit/` — an activatable plugin that does one useful thing well:

| File | Responsibility |
| --- | --- |
| `day48-kit.php` | Plugin header, `ABSPATH` guard, constants, includes, activation defaults |
| `includes/settings.php` | **Settings API**: one option array, `register_setting()` with a sanitiser, `add_settings_section()`, two fields, a menu page under Settings |
| `includes/form.php` | Shortcode `[day48_enquiry]` rendering a form + the `admin_post_*` handler that validates, nonce-checks and stores the submission as a private CPT entry |
| `includes/notices.php` | Admin notices for settings save and submission results (`add_settings_error` + `admin_notices`) |
| `README.md` | These notes |

**What it demonstrates, end to end:** settings → shortcode → form → nonce → validation → storage → admin feedback.

## Key concepts

- **Actions vs filters, decided by return value:** an action *does* something (`add_action`), a filter *returns* something (`add_filter`). Returning a value from an action does nothing, and forgetting to return from a filter breaks the chain — the two most common hook bugs.
- **`admin_post_{action}` vs `admin_post_nopriv_{action}`:** the logged-in handler and the anonymous handler. A public form needs **both**, or logged-out visitors get a blank page.
- **The form pipeline is fixed:** `method="post"` → hidden `action` → `wp_nonce_field()` → handler → `check_admin_referer()` → validate → store → `wp_safe_redirect()` + `exit`. Skipping `exit` after a redirect is how you get "headers already sent" and duplicated submissions.
- **Settings API over manual `$_POST`:** `register_setting( $group, $option, [ 'sanitize_callback' => … ] )` means WordPress sanitises, checks the nonce (via `settings_fields()`), and handles the redirect + `?settings-updated=true` flash for you.
- **One option array beats twenty options:** `get_option( 'day48_settings', [] )` is one autoloaded row; twenty separate options are twenty rows read on every request.
- **`settings_fields()` prints the nonce *and* the action fields** — hand-rolling them is where security bugs enter settings screens.
- **Store submissions as a CPT, not a custom table, unless you need transactions.** Here, `day48_enquiry` is private (`public => false`, `exclude_from_search => true`) so enquiries never appear on the front end.
- **Capability checks are not optional on the handler:** `current_user_can( 'manage_options' )` for settings; for a public form, capability is irrelevant — the nonce + validation are the defence.
- **`wp_safe_redirect()` + `exit`** for all post-submit navigation, with the result in a query arg or a transient so the destination page can show a message.
- **Escaping at the boundary:** `esc_html()`/`esc_attr()`/`esc_url()` on output, `sanitize_text_field()`/`sanitize_textarea_field()`/`sanitize_email()` on input, `wp_kses_post()` when authors may use HTML.
- **Uninstall hygiene:** `register_uninstall_hook()` (or `uninstall.php`) should remove options the plugin created — but *not* user content. Deleting enquiries on uninstall loses data the client expects to keep.

## Files

`plugin/day48-kit/day48-kit.php`, `plugin/day48-kit/includes/settings.php`,
`plugin/day48-kit/includes/form.php`, `plugin/day48-kit/includes/notices.php`, `README.md`.

## How to run

```bash
cp -r plugin/day48-kit /path/to/wordpress/wp-content/plugins/
# Activate → Settings → "Day 48 demo" → set the recipient + toggle
# Create a page containing:  [day48_enquiry]
# Submit it while logged out (tests admin_post_nopriv) and while logged in
# Read submissions under the "Enquiries" admin menu
```

## Practice ideas

1. Add a second setting (a `<select>` of which fields to require) and sanitise it with an allow-list.
2. Store submissions in a custom table instead of a CPT and compare: which code is shorter, which is more portable, which survives a theme change (both do) and a plugin update (neither automatically).
3. Add a honeypot + a per-IP transient throttle; explain why a transient is a reasonable rate limiter on shared hosting.
4. Remove `check_admin_referer()` and then describe the exact CSRF attack the form becomes vulnerable to.
