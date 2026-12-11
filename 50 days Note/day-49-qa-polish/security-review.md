# Security review — project 01 code

A file-by-file audit of the coaching-centre theme and plugin, written as
questions rather than reassurance. **Findings are honest:** one item is marked as
a known, accepted limitation, and several are marked "not tested" because no MySQL
server was available here.

---

## 1. Custom table (`shikkha-core/includes/db.php`)

| Question | Answer |
| --- | --- |
| Is the table name fixed? | Yes — `$wpdb->prefix . 'shikkha_admissions'`, built from `$wpdb->prefix`, not from input. |
| Are values bound? | `$wpdb->insert( $table, $data, $formats )` with explicit formats (`%s`, `%d`). No string concatenation of user data. |
| Can a visitor inject a column name? | No — the `$data` array keys are literals in our own code, never `$_POST` keys. **This matters:** `$wpdb->insert` with `$_POST` as the data array would allow arbitrary columns. |
| Does the schema use `dbDelta`? | Yes, on activation only, guarded by a version option so it does not run on every request. |
| Is there a nonce on writes? | Yes — the shortcode form uses `wp_nonce_field( 'shikkha_admission' )` and the handler calls `check_admin_referer()`. |

## 2. Read queries (`includes/shortcodes.php`, `includes/admin.php`)

| Question | Answer |
| --- | --- |
| Are lookups prepared? | `$wpdb->prepare( "SELECT … WHERE phone = %s AND reference = %s", $phone, $ref )` — placeholders for both. |
| Could `LIMIT` be injected? | The limit is cast with `absint()` before interpolation, because `LIMIT` cannot be a `%s` placeholder. |
| Do we leak other people's data? | The result checker requires **both** phone and reference — a reference alone is not enough. This is a demo-grade control, not a real authentication scheme. |
| Is the reference guessable? | `wp_generate_password( 8, false, false )` — 8 alphanumerics. **Accepted limitation:** without rate limiting, a determined attacker could brute-force it. A real deployment needs a per-IP throttle or a login. |

## 3. Output escaping (theme templates)

| Context | Function used | Where |
| --- | --- | --- |
| Text nodes | `esc_html()`, `esc_html_e()` | all templates |
| Attributes | `esc_attr()` | `class`, `id`, `value`, `aria-*` |
| URLs | `esc_url()`, `esc_url_raw()` | links, `og:image`, canonical |
| Post content | `the_content()` (WordPress-sanitised) | single/page |
| Editor HTML in settings | `wp_kses_post()` | footer note |
| Inline JS values | `wp_json_encode()` | admin page config |
| Translation strings | `esc_html__()`, `esc_attr_e()` | everywhere |

**Grep result:** every `echo $` in the theme is either wrapped in an `esc_*`
function, is a `the_*` template tag (which prints sanitised content), or is a
literal from our own array. No raw `echo $_GET` / `$_POST` / `$post->` output.

## 4. Nonces and capabilities

| Action | Nonce | Capability |
| --- | --- | --- |
| Submit admission (public) | `shikkha_admission` | n/a — public by design; nonce + validation |
| Check result (public) | `shikkha_result` | n/a — read-only, requires phone + reference |
| Admin: mark admission approved/rejected | `shikkha_admission_action` | `manage_options` |
| Admin: delete submission | `shikkha_admission_action` | `manage_options` |
| Meta box saves | per-box nonce | `edit_post` |
| Notice "pinned" toggle | `shikkha_notice_meta` | `edit_post` |

Every handler starts with `check_admin_referer()` (or `wp_verify_nonce()`) and a
`current_user_can()` check where a capability exists. The admin list page itself
is registered with `add_menu_page( …, 'manage_options', … )`, so the menu and the
`?page=` URL are both gated.

## 5. File access and constants

| Check | Result |
| --- | --- |
| `ABSPATH` guard at the top of every PHP file | ✅ all 13 theme/plugin PHP files |
| `uninstall.php` or `register_uninstall_hook` | ✅ plugin removes its options; **keeps** the custom table (documented: deleting a client's submissions on uninstall is a data-loss bug, not a cleanup) |
| No `eval`, `extract`, `create_function`, `unserialize` | ✅ grep clean |
| No remote code loading (`file_get_contents` on user data, `include $_GET`) | ✅ grep clean |
| Direct file browsing of `wp-content/plugins/shikkha-core/includes/*.php` | ⚠️ blocked by the `ABSPATH` guard (returns a blank page / 403 depending on host) |

## 6. Known limitations (stated, not hidden)

1. **No rate limiting** on the public admission/result forms — a real site needs a throttle or a captcha.
2. **No email verification** of admission submissions — the demo stores what was typed.
3. **No audit log** of admin status changes.
4. **SQL never executed** in my environment (no MySQL server): the queries are prepared and reviewed, but not runtime-proven. Import `database.sql` to verify.
5. **No HTTPS assumption baked in** — set `'secure' => true` on the session cookie when served over TLS.

## 7. What a reviewer should still try

- Log in as **Subscriber** and request `/wp-admin/admin.php?page=shikkha-admissions` directly.
- Submit the admission form with `<script>alert(1)</script>` in the name, then view it in the admin list.
- POST the status-change form with a nonce from a different session.
- Send a `_shikkha_reference` that belongs to another person's phone number.
- Disable the plugin and confirm the theme degrades instead of fataling.
