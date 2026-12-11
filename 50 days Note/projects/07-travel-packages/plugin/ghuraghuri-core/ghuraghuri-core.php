<?php
/**
 * Plugin Name:       Ghuraghuri Core
 * Plugin URI:        https://github.com/plabonnazzia/wordpress-web-design-50-days/tree/main/projects/07-travel-packages
 * Description:       Tour packages, departure dates with seats, a server-side quote engine, a booking queue and a cached public REST endpoint. The travel logic lives here so the theme stays swappable.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Author:            plabonnazzia
 * Author URI:        https://github.com/plabonnazzia
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ghuraghuri-core
 * Domain Path:       /languages
 *
 * @package Ghuraghuri_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GHURAGHURI_VERSION', '1.0.0' );
define( 'GHURAGHURI_FILE', __FILE__ );
define( 'GHURAGHURI_DIR', plugin_dir_path( __FILE__ ) );
define( 'GHURAGHURI_URL', plugin_dir_url( __FILE__ ) );

require_once GHURAGHURI_DIR . 'includes/cpt.php';
require_once GHURAGHURI_DIR . 'includes/meta.php';
require_once GHURAGHURI_DIR . 'includes/price.php';
require_once GHURAGHURI_DIR . 'includes/query.php';
require_once GHURAGHURI_DIR . 'includes/rest.php';
require_once GHURAGHURI_DIR . 'includes/booking.php';
require_once GHURAGHURI_DIR . 'includes/admin.php';
require_once GHURAGHURI_DIR . 'includes/shortcodes.php';
require_once GHURAGHURI_DIR . 'includes/schema.php';

/** Text domain. */
function ghuraghuri_load_textdomain(): void {
	load_plugin_textdomain( 'ghuraghuri-core', false, dirname( plugin_basename( GHURAGHURI_FILE ) ) . '/languages' );
}
add_action( 'init', 'ghuraghuri_load_textdomain' );

/** Activation: terms, then rewrite rules. Order matters. */
function ghuraghuri_activate(): void {
	ghuraghuri_register_post_types();
	ghuraghuri_register_taxonomies();
	ghuraghuri_seed_terms();

	update_option( 'ghuraghuri_version', GHURAGHURI_VERSION );
	flush_rewrite_rules();

	do_action( 'ghuraghuri_after_activation' );
}
register_activation_hook( __FILE__, 'ghuraghuri_activate' );

/** Deactivation: unregister first, flush second. */
function ghuraghuri_deactivate(): void {
	unregister_post_type( 'ghuraghuri_package' );
	unregister_post_type( 'ghuraghuri_booking' );
	unregister_taxonomy( 'ghuraghuri_region' );
	unregister_taxonomy( 'ghuraghuri_style' );

	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'ghuraghuri_deactivate' );

/** The theme asks this instead of trusting the plugin to be there. */
function ghuraghuri_is_active(): bool {
	return post_type_exists( 'ghuraghuri_package' );
}

/** Upgrade path: someone drops a newer folder over an older one. */
function ghuraghuri_check_version(): void {
	if ( get_option( 'ghuraghuri_version' ) === GHURAGHURI_VERSION ) {
		return;
	}

	ghuraghuri_activate();
}
add_action( 'admin_init', 'ghuraghuri_check_version' );
