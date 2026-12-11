<?php
/**
 * Plugin Name:       Sheba Core
 * Plugin URI:        https://github.com/plabonnazzia/Web-design-Course
 * Description:       Doctors, departments and appointment slots for the Sheba clinic theme. Slot generation, conflict detection and the booking record all live here.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            plabonnazzia
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sheba-core
 * Domain Path:       /languages
 *
 * @package ShebaCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SHEBA_CORE_VERSION', '1.0.0' );
define( 'SHEBA_CORE_FILE', __FILE__ );
define( 'SHEBA_CORE_DIR', plugin_dir_path( __FILE__ ) );

require_once SHEBA_CORE_DIR . 'includes/db.php';
require_once SHEBA_CORE_DIR . 'includes/cpt.php';
require_once SHEBA_CORE_DIR . 'includes/shortcodes.php';
require_once SHEBA_CORE_DIR . 'includes/admin.php';

/** Activation: table, defaults, registrars, rewrite rules. */
function sheba_core_activate(): void {
	sheba_core_install_table();

	sheba_core_register_doctor_cpt();
	sheba_core_register_taxonomies();
	flush_rewrite_rules();

	do_action( 'sheba_core_after_activation' );

	update_option( 'sheba_core_version', SHEBA_CORE_VERSION, false );
}
register_activation_hook( __FILE__, 'sheba_core_activate' );

/**
 * Deactivation: drop the rewrite rules, keep every byte of data.
 *
 * The post types are unregistered before the flush on purpose. A plain
 * flush_rewrite_rules() here would re-save /doctors/ because the CPT is still
 * registered during this request — the rules would then survive with the plugin
 * off and /doctors/ would quietly render the front page instead of a 404.
 */
function sheba_core_deactivate(): void {
	unregister_post_type( 'sheba_doctor' );
	unregister_taxonomy( 'sheba_department' );
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'sheba_core_deactivate' );

/** Translations. */
function sheba_core_load_textdomain(): void {
	load_plugin_textdomain( 'sheba-core', false, dirname( plugin_basename( SHEBA_CORE_FILE ) ) . '/languages' );
}
add_action( 'init', 'sheba_core_load_textdomain' );

/** Upgrade without re-activation. */
function sheba_core_maybe_upgrade(): void {
	if ( SHEBA_CORE_VERSION === get_option( 'sheba_core_version' ) ) {
		return;
	}

	sheba_core_install_table();
	update_option( 'sheba_core_version', SHEBA_CORE_VERSION, false );
}
add_action( 'admin_init', 'sheba_core_maybe_upgrade' );

/** Availability probe the theme can use without knowing about the table. */
function sheba_core_is_active(): bool {
	return true;
}
