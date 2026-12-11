<?php
/**
 * Plugin Name:       Folio Core
 * Plugin URI:        https://github.com/plabonnazzia/Web-design-Course
 * Description:       Portfolio projects, skills, client enquiries and the settings that control them for the Folio theme.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            plabonnazzia
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       folio-core
 * Domain Path:       /languages
 *
 * @package FolioCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FOLIO_CORE_VERSION', '1.0.0' );
define( 'FOLIO_CORE_FILE', __FILE__ );
define( 'FOLIO_CORE_DIR', plugin_dir_path( __FILE__ ) );

require_once FOLIO_CORE_DIR . 'includes/db.php';
require_once FOLIO_CORE_DIR . 'includes/cpt.php';
require_once FOLIO_CORE_DIR . 'includes/taxonomies.php';
require_once FOLIO_CORE_DIR . 'includes/meta-boxes.php';
require_once FOLIO_CORE_DIR . 'includes/settings.php';
require_once FOLIO_CORE_DIR . 'includes/shortcodes.php';
require_once FOLIO_CORE_DIR . 'includes/admin.php';
require_once FOLIO_CORE_DIR . 'includes/dashboard.php';

/**
 * Activation.
 *
 * Note the order: defaults BEFORE the table, because the enquiry table's
 * message-length default is read from the options when validating.
 */
function folio_core_activate(): void {
	folio_core_install_defaults();
	folio_core_install_table();

	folio_core_register_cpt();
	folio_core_register_taxonomies();
	flush_rewrite_rules();

	// Seed the default skill terms once, after the taxonomy exists.
	do_action( 'folio_core_after_activation' );

	update_option( 'folio_core_version', FOLIO_CORE_VERSION, false );
}
register_activation_hook( __FILE__, 'folio_core_activate' );

/**
 * Deactivation leaves data alone; uninstall.php explains what it removes.
 */
function folio_core_deactivate(): void {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'folio_core_deactivate' );

/** Translations. */
function folio_core_load_textdomain(): void {
	load_plugin_textdomain( 'folio-core', false, dirname( plugin_basename( FOLIO_CORE_FILE ) ) . '/languages' );
}
add_action( 'init', 'folio_core_load_textdomain' );

/**
 * Upgrade without re-activation.
 */
function folio_core_maybe_upgrade(): void {
	if ( FOLIO_CORE_VERSION === get_option( 'folio_core_version' ) ) {
		return;
	}

	folio_core_install_defaults();
	folio_core_install_table();
	update_option( 'folio_core_version', FOLIO_CORE_VERSION, false );
}
add_action( 'admin_init', 'folio_core_maybe_upgrade' );

/**
 * Small helper the theme uses to decide whether the plugin is available.
 * A function_exists() check on this name is more readable than one on
 * folio_core_table() at every call site.
 */
function folio_core_is_active(): bool {
	return true;
}
