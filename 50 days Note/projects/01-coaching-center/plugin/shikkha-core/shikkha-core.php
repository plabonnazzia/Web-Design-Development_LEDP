<?php
/**
 * Plugin Name:       Shikkha Core
 * Plugin URI:        https://github.com/plabonnazzia/Web-design-Course
 * Description:       Content types (courses, teachers, notices), the admissions table, and the admission / result / notice-board shortcodes for the Shikkha coaching-centre theme. Demo project, no real institution.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            plabonnazzia
 * Author URI:        https://github.com/plabonnazzia
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       shikkha-core
 * Domain Path:       /languages
 *
 * Architecture note: every content type and every shortcode lives here, not in
 * the theme, so switching themes never destroys course data or form endpoints.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SHIKKHA_CORE_VERSION', '1.0.0' );
define( 'SHIKKHA_CORE_FILE', __FILE__ );
define( 'SHIKKHA_CORE_PATH', plugin_dir_path( __FILE__ ) );
define( 'SHIKKHA_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once SHIKKHA_CORE_PATH . 'includes/db.php';
require_once SHIKKHA_CORE_PATH . 'includes/cpt.php';
require_once SHIKKHA_CORE_PATH . 'includes/taxonomies.php';
require_once SHIKKHA_CORE_PATH . 'includes/meta-boxes.php';
require_once SHIKKHA_CORE_PATH . 'includes/shortcodes.php';
require_once SHIKKHA_CORE_PATH . 'includes/admin.php';

/**
 * Activation: register everything, create the table, flush rewrites once.
 */
function shikkha_core_activate(): void {
	// Register the post types so their rewrite rules exist before we flush
	shikkha_core_register_post_types();
	shikkha_core_register_taxonomies();

	shikkha_core_install_table();
	shikkha_core_seed_course_levels();

	update_option( 'shikkha_core_version', SHIKKHA_CORE_VERSION );
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'shikkha_core_activate' );

/**
 * Deactivation: drop the rewrite rules, keep every row of data.
 */
function shikkha_core_deactivate(): void {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'shikkha_core_deactivate' );

/**
 * Load translations.
 */
function shikkha_core_load_textdomain(): void {
	load_plugin_textdomain( 'shikkha-core', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'shikkha_core_load_textdomain' );

/**
 * Version guard: if the files are newer than the stored version (e.g. the plugin
 * was updated by copying files over FTP, so no activation hook ran), run the
 * table migration once. This is the pattern that keeps dbDelta honest.
 */
function shikkha_core_maybe_upgrade(): void {
	$stored = (string) get_option( 'shikkha_core_version', '0' );

	if ( version_compare( $stored, SHIKKHA_CORE_VERSION, '<' ) ) {
		shikkha_core_install_table();
		update_option( 'shikkha_core_version', SHIKKHA_CORE_VERSION );
	}
}
add_action( 'plugins_loaded', 'shikkha_core_maybe_upgrade' );

/**
 * Add a "Settings" link on the Plugins screen pointing at the admissions list.
 *
 * @param array $links Existing action links.
 * @return array
 */
function shikkha_core_action_links( array $links ): array {
	$url = admin_url( 'admin.php?page=shikkha-admissions' );

	array_unshift(
		$links,
		'<a href="' . esc_url( $url ) . '">' . esc_html__( 'Admissions', 'shikkha-core' ) . '</a>'
	);

	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'shikkha_core_action_links' );
