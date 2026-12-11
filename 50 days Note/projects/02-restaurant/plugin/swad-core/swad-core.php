<?php
/**
 * Plugin Name:       Swad Core
 * Plugin URI:        https://github.com/plabonnazzia/Web-design-Course
 * Description:       Menu, opening hours and table reservations for the Swad restaurant theme. All data and business rules live here so the theme can be replaced without losing a single booking.
 * Version:           1.0.1
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            plabonnazzia
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       swad-core
 * Domain Path:       /languages
 *
 * @package SwadCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SWAD_CORE_VERSION', '1.0.1' );
define( 'SWAD_CORE_FILE', __FILE__ );
define( 'SWAD_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'SWAD_CORE_URL', plugin_dir_url( __FILE__ ) );

/**
 * Every include, in dependency order.
 *
 * db.php comes first: hours.php and shortcodes.php both call into it, and
 * admin.php reads the table name it defines.
 */
require_once SWAD_CORE_DIR . 'includes/db.php';
require_once SWAD_CORE_DIR . 'includes/hours.php';
require_once SWAD_CORE_DIR . 'includes/cpt.php';
require_once SWAD_CORE_DIR . 'includes/taxonomies.php';
require_once SWAD_CORE_DIR . 'includes/meta-boxes.php';
require_once SWAD_CORE_DIR . 'includes/shortcodes.php';
require_once SWAD_CORE_DIR . 'includes/admin.php';

/**
 * Activate: create the reservations table, seed the hours option, register the
 * CPT/taxonomy once so their rewrite rules exist, then flush.
 *
 * A CPT registered only on `init` has no rewrite rules at activation time, so
 * /menu/ 404s until the next permalink save. Flushing here after touching the
 * registrars is the fix — and it is the step almost every tutorial forgets.
 */
function swad_core_activate(): void {
	swad_core_install_table();
	swad_core_install_defaults();

	// The registrars are attached to init; call them directly for this request.
	swad_core_register_cpt();
	swad_core_register_taxonomies();

	flush_rewrite_rules();

	// Let anything that seeds data run once, in a defined order (sections first).
	do_action( 'swad_core_after_activation' );

	if ( ! get_option( 'swad_core_version' ) ) {
		add_option( 'swad_core_version', SWAD_CORE_VERSION, '', false );
	} else {
		update_option( 'swad_core_version', SWAD_CORE_VERSION, false );
	}
}
register_activation_hook( __FILE__, 'swad_core_activate' );

/**
 * Deactivate: only remove rewrite rules. Data stays — see uninstall.php.
 */
function swad_core_deactivate(): void {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'swad_core_deactivate' );

/**
 * Translations. Same pattern as the theme: the .mo ships inside the plugin.
 */
function swad_core_load_textdomain(): void {
	load_plugin_textdomain( 'swad-core', false, dirname( plugin_basename( SWAD_CORE_FILE ) ) . '/languages' );
}
add_action( 'init', 'swad_core_load_textdomain' );

/**
 * Upgrade path: someone may update the plugin files without re-activating, so
 * the table check has to also run on a version change.
 */
function swad_core_maybe_upgrade(): void {
	$installed = get_option( 'swad_core_version' );

	if ( SWAD_CORE_VERSION === $installed ) {
		return;
	}

	// 1.0.1: booking_time changed from TIME to VARCHAR(5) because a TIME column
	// stores '19:30:00' and the capacity SUM compares against '19:30'.
	if ( $installed && version_compare( $installed, '1.0.1', '<' ) ) {
		global $wpdb;

		$table = $wpdb->prefix . 'swad_reservations';

		if ( preg_match( '/^[A-Za-z0-9_]+$/', $table ) ) {
			// SUBSTR exists in both MySQL and SQLite; this is the one statement
			// that can normalise existing rows without knowing the engine.
			$wpdb->query( "UPDATE {$table} SET booking_time = SUBSTR( booking_time, 1, 5 )" ); // phpcs:ignore WordPress.DB
		}
	}

	swad_core_install_table();

	if ( ! $installed ) {
		swad_core_install_defaults();
	}

	update_option( 'swad_core_version', SWAD_CORE_VERSION, false );
}
add_action( 'admin_init', 'swad_core_maybe_upgrade' );

/**
 * Declare compatibility with HPOS-era WooCommerce? No — this plugin knows
 * nothing about WooCommerce. Declared here instead: nothing to declare.
 * (Kept as a comment because deleting a "false" declaration looks like an
 * accident to the next reader.)
 */
