<?php
/**
 * Plugin Name:       Basha Core
 * Plugin URI:        https://github.com/plabonnazzia/wordpress-web-design-50-days
 * Description:       Property listings, area/type taxonomies, server-side filtering and viewing requests for the Basha theme. Demo plugin for a course project — every listing is fictional.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Author:            plabonnazzia
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       basha-core
 * Domain Path:       /languages
 *
 * @package Basha_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BASHA_CORE_VERSION', '1.0.0' );
define( 'BASHA_CORE_FILE', __FILE__ );
define( 'BASHA_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'BASHA_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once BASHA_CORE_DIR . 'includes/cpt.php';
require_once BASHA_CORE_DIR . 'includes/meta.php';
require_once BASHA_CORE_DIR . 'includes/query.php';
require_once BASHA_CORE_DIR . 'includes/shortcodes.php';
require_once BASHA_CORE_DIR . 'includes/viewings.php';
require_once BASHA_CORE_DIR . 'includes/admin.php';

/** Is the plugin loaded and ready? Templates check this before calling helpers. */
function basha_core_is_active(): bool {
	return post_type_exists( 'basha_property' );
}

/** Activation: register, seed, flush — in that order, or the rules are wrong. */
function basha_core_activate(): void {
	basha_core_register_property_cpt();
	basha_core_register_taxonomies();
	basha_core_register_viewing_cpt();
	basha_core_seed_terms();
	flush_rewrite_rules();

	do_action( 'basha_core_after_activation' );
}
register_activation_hook( __FILE__, 'basha_core_activate' );

/** Deactivation: rules only, and unregister first so /properties/ really goes. */
function basha_core_deactivate(): void {
	unregister_post_type( 'basha_property' );
	unregister_post_type( 'basha_viewing' );
	unregister_taxonomy( 'basha_area' );
	unregister_taxonomy( 'basha_type' );
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'basha_core_deactivate' );

/** Textdomain. */
function basha_core_load_textdomain(): void {
	load_plugin_textdomain( 'basha-core', false, dirname( plugin_basename( BASHA_CORE_FILE ) ) . '/languages' );
}
add_action( 'init', 'basha_core_load_textdomain' );

/**
 * A tiny version guard so a half-upgraded site fails loudly instead of silently.
 */
function basha_core_check_version(): void {
	if ( get_option( 'basha_core_version' ) === BASHA_CORE_VERSION ) {
		return;
	}

	update_option( 'basha_core_version', BASHA_CORE_VERSION );

	if ( function_exists( 'basha_core_register_property_cpt' ) ) {
		basha_core_register_property_cpt();
		basha_core_register_taxonomies();
		basha_core_register_viewing_cpt();
		flush_rewrite_rules();
	}
}
add_action( 'admin_init', 'basha_core_check_version' );
