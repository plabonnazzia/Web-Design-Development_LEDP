<?php
/**
 * wp-config.php extras — copy the constants you want into your real wp-config.php,
 * ABOVE the "That's all, stop editing!" line.
 *
 * This file is reference material, not loaded by WordPress.
 * Every block states WHY you would flip it.
 */

/* ------------------------------------------------------------------
 * 1. Debugging (development only — never on a live site)
 * ------------------------------------------------------------------
 * Display off + log on is the combination you actually want: notices go to
 * wp-content/debug.log instead of into the page a visitor is reading.
 */
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);        // writes wp-content/debug.log
define('WP_DEBUG_DISPLAY', false);   // keep errors out of the HTML
@ini_set('display_errors', '0');
define('SCRIPT_DEBUG', true);        // load unminified core JS/CSS while developing

/* ------------------------------------------------------------------
 * 2. Editing guard-rail
 * ------------------------------------------------------------------
 * Removes Appearance → Theme File Editor and Plugins → Plugin File Editor.
 * One line that eliminates "someone edited PHP in the dashboard" incidents.
 * On this course's dev installs it stays false so the editors are explorable.
 */
define('DISALLOW_FILE_EDIT', false);

/* ------------------------------------------------------------------
 * 3. Revisions — the quiet database inflator
 * ------------------------------------------------------------------
 * Every save creates a revision row. Cap it; 0 disables (not recommended for
 * client sites: no undo history).
 */
define('WP_POST_REVISIONS', 3);

/* ------------------------------------------------------------------
 * 4. Updates
 * ------------------------------------------------------------------
 * 'minor' = security/point releases only; major updates stay manual.
 * Set to true only if you have tested your theme/plugin against the next major.
 */
define('WP_AUTO_UPDATE_CORE', 'minor');
define('AUTOMATIC_UPDATER_DISABLED', false);

/* ------------------------------------------------------------------
 * 5. Housekeeping
 * ------------------------------------------------------------------
 * Empty the trash faster than the 30-day default; limit memory if the host
 * is stingy (the value is a ceiling, not a reservation).
 */
define('EMPTY_TRASH_DAYS', 14);
define('WP_MEMORY_LIMIT', '192M');
define('WP_MAX_MEMORY_LIMIT', '256M');   // admin/import operations

/* ------------------------------------------------------------------
 * 6. Local development conveniences
 * ------------------------------------------------------------------
 * While moving a database between machines, force the site URL instead of
 * editing wp_options by hand. Comment out again before deploying.
 */
// define('WP_HOME', 'http://localhost:8080');
// define('WP_SITEURL', 'http://localhost:8080');

/* ------------------------------------------------------------------
 * 7. Cron
 * ------------------------------------------------------------------
 * DISABLE_WP_CRON=true when the host runs `wp cron event run --due-now` from a
 * real system cron. Leaving it true without a system cron means scheduled
 * posts never publish.
 */
define('DISABLE_WP_CRON', false);

/* ------------------------------------------------------------------
 * 8. Content security for demos
 * ------------------------------------------------------------------
 * A demo site should not be indexable before release (day 50 flips this).
 * The equivalent dashboard switch is Settings → Reading → Discourage.
 */
// define('WP_ENVIRONMENT_TYPE', 'local');   // 'local' | 'development' | 'staging' | 'production'
