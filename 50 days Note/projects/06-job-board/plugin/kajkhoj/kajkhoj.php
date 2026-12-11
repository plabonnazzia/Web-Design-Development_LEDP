<?php
/**
 * Plugin Name:       Kajkhoj
 * Plugin URI:        https://github.com/plabonnazzia/wordpress-web-design-50-days
 * Description:       A job board: jobs, categories, locations, front-end submission with moderation, applications, an expiry cron and JobPosting structured data. Demo plugin for a course project — every job is fictional.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Author:            plabonnazzia
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       kajkhoj
 * Domain Path:       /languages
 *
 * @package Kajkhoj
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KAJKHOJ_VERSION', '1.0.0' );
define( 'KAJKHOJ_FILE', __FILE__ );
define( 'KAJKHOJ_DIR', plugin_dir_path( __FILE__ ) );
define( 'KAJKHOJ_URL', plugin_dir_url( __FILE__ ) );

require_once KAJKHOJ_DIR . 'includes/cpt.php';
require_once KAJKHOJ_DIR . 'includes/meta.php';
require_once KAJKHOJ_DIR . 'includes/query.php';
require_once KAJKHOJ_DIR . 'includes/expiry.php';
require_once KAJKHOJ_DIR . 'includes/submit.php';
require_once KAJKHOJ_DIR . 'includes/applications.php';
require_once KAJKHOJ_DIR . 'includes/moderation.php';
require_once KAJKHOJ_DIR . 'includes/schema.php';
require_once KAJKHOJ_DIR . 'includes/shortcodes.php';

/** Ready? Templates check this before calling helpers. */
function kajkhoj_is_active(): bool {
	return post_type_exists( 'kajkhoj_job' );
}

/** Activation: register everything, seed terms, schedule the expiry cron. */
function kajkhoj_activate(): void {
	kajkhoj_register_post_types();
	kajkhoj_register_taxonomies();
	kajkhoj_register_statuses();
	kajkhoj_seed_terms();

	if ( ! wp_next_scheduled( 'kajkhoj_daily_expire' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'kajkhoj_daily_expire' );
	}

	flush_rewrite_rules();

	do_action( 'kajkhoj_after_activation' );
}
register_activation_hook( __FILE__, 'kajkhoj_activate' );

/** Deactivation: unregister first, so /jobs/ really goes away; keep the data. */
function kajkhoj_deactivate(): void {
	unregister_post_type( 'kajkhoj_job' );
	unregister_post_type( 'kajkhoj_application' );
	unregister_taxonomy( 'kajkhoj_category' );
	unregister_taxonomy( 'kajkhoj_location' );
	unregister_taxonomy( 'kajkhoj_type' );

	$timestamp = wp_next_scheduled( 'kajkhoj_daily_expire' );

	if ( $timestamp ) {
		wp_unschedule_event( $timestamp, 'kajkhoj_daily_expire' );
	}

	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'kajkhoj_deactivate' );

/** Textdomain. */
function kajkhoj_load_textdomain(): void {
	load_plugin_textdomain( 'kajkhoj', false, dirname( plugin_basename( KAJKHOJ_FILE ) ) . '/languages' );
}
add_action( 'init', 'kajkhoj_load_textdomain' );

/** Version guard: re-register and re-flush after an update. */
function kajkhoj_check_version(): void {
	if ( get_option( 'kajkhoj_version' ) === KAJKHOJ_VERSION ) {
		return;
	}

	update_option( 'kajkhoj_version', KAJKHOJ_VERSION );

	if ( function_exists( 'kajkhoj_register_post_types' ) ) {
		kajkhoj_register_post_types();
		kajkhoj_register_taxonomies();
		kajkhoj_register_statuses();
		flush_rewrite_rules();
	}
}
add_action( 'admin_init', 'kajkhoj_check_version' );
