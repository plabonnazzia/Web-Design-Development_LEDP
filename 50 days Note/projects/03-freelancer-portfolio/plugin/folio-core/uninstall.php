<?php
/**
 * Uninstall.
 *
 * Options go. Enquiries stay unless the site opts in — a lead list is business
 * data, and deleting a plugin should not delete the work you were about to quote
 * for.
 *
 *   add_filter( 'folio_core_delete_data_on_uninstall', '__return_true' );
 *
 * @package FolioCore
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'folio_core_version' );
delete_option( 'folio_core_settings' );

if ( (bool) apply_filters( 'folio_core_delete_data_on_uninstall', false ) ) {
	global $wpdb;

	$folio_table = $wpdb->prefix . 'folio_enquiries';

	if ( preg_match( '/^[A-Za-z0-9_]+$/', $folio_table ) ) {
		$wpdb->query( "DROP TABLE IF EXISTS {$folio_table}" ); // phpcs:ignore WordPress.DB
	}
}

// Projects and skills are content. They stay, exactly as WordPress leaves CPT
// content when a plugin is deleted.
