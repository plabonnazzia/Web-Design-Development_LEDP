<?php
/**
 * Plugin Name:       Demo Kit (course day 41)
 * Plugin URI:        https://github.com/plabonnazzia/Web-design-Course
 * Description:       Teaching plugin: registers an "Events" custom post type with a taxonomy, plus two safe shortcodes ([demo_button], [demo_notice]).
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Course student (demo)
 * License:           MIT
 * License URI:       https://opensource.org/licenses/MIT
 * Text Domain:       demo-kit
 * Domain Path:       /languages
 *
 * Demo/teaching code only. No premium or third-party code is included.
 */

// Block direct file access (every plugin file starts with this)
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DEMO_KIT_VERSION', '1.0.0' );
define( 'DEMO_KIT_PATH', plugin_dir_path( __FILE__ ) );

require_once DEMO_KIT_PATH . 'includes/cpt.php';
require_once DEMO_KIT_PATH . 'includes/shortcodes.php';

/**
 * Load translations.
 */
function demo_kit_load_textdomain(): void {
	load_plugin_textdomain( 'demo-kit', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'demo_kit_load_textdomain' );

/**
 * Activation: register the CPT first, THEN flush rewrite rules once.
 *
 * Flushing on every page load is a classic performance bug; doing it here means
 * /events/ works immediately after activation without visiting Settings → Permalinks.
 */
function demo_kit_activate(): void {
	demo_kit_register_event_cpt();
	demo_kit_register_event_taxonomy();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'demo_kit_activate' );

/**
 * Deactivation: clean the rewrite rules so /events/ stops reserving a URL.
 */
function demo_kit_deactivate(): void {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'demo_kit_deactivate' );
