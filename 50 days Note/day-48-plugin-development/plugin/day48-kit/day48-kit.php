<?php
/**
 * Plugin Name:       Day 48 Kit — settings, shortcode, safe form
 * Plugin URI:        https://github.com/plabonnazzia/Web-design-Course
 * Description:       Teaching plugin: a Settings API screen, a public enquiry shortcode, and an admin_post handler that validates, nonce-checks and stores submissions as private CPT entries.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Course student (demo)
 * License:           MIT
 * Text Domain:       day48-kit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DAY48_KIT_VERSION', '1.0.0' );
define( 'DAY48_KIT_FILE', __FILE__ );
define( 'DAY48_KIT_PATH', plugin_dir_path( __FILE__ ) );
define( 'DAY48_KIT_OPTION', 'day48_settings' );

require_once DAY48_KIT_PATH . 'includes/settings.php';
require_once DAY48_KIT_PATH . 'includes/form.php';
require_once DAY48_KIT_PATH . 'includes/notices.php';

/**
 * Default settings, written once on activation (never overwriting a saved value).
 */
function day48_kit_activate(): void {
	$defaults = array(
		'recipient_email' => get_option( 'admin_email' ),
		'show_phone'      => 1,
	);

	$existing = get_option( DAY48_KIT_OPTION, array() );
	update_option( DAY48_KIT_OPTION, array_merge( $defaults, is_array( $existing ) ? $existing : array() ) );

	// Register the CPT, then flush once so /?day48_enquiry=… rewrites settle
	day48_kit_register_enquiry_cpt();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'day48_kit_activate' );

/**
 * On deactivation: flush rewrites only. Never delete stored enquiries —
 * that would destroy data the site owner expects to keep.
 */
function day48_kit_deactivate(): void {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'day48_kit_deactivate' );

/**
 * Remove the plugin's own option on uninstall.
 * Content (enquiry posts) is deliberately preserved.
 */
function day48_kit_uninstall(): void {
	delete_option( DAY48_KIT_OPTION );
}
register_uninstall_hook( __FILE__, 'day48_kit_uninstall' );

/**
 * Load translations.
 */
function day48_kit_textdomain(): void {
	load_plugin_textdomain( 'day48-kit', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'day48_kit_textdomain' );
