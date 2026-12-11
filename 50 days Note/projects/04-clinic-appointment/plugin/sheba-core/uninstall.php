<?php
/**
 * Uninstall.
 *
 * Appointment records are patient data. They are kept unless the site opts in:
 *
 *   add_filter( 'sheba_core_delete_data_on_uninstall', '__return_true' );
 *
 * Even then, the table is only dropped — no patient data is exported anywhere.
 *
 * @package ShebaCore
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'sheba_core_version' );

if ( (bool) apply_filters( 'sheba_core_delete_data_on_uninstall', false ) ) {
	global $wpdb;

	$sheba_table = $wpdb->prefix . 'sheba_appointments';

	if ( preg_match( '/^[A-Za-z0-9_]+$/', $sheba_table ) ) {
		$wpdb->query( "DROP TABLE IF EXISTS {$sheba_table}" ); // phpcs:ignore WordPress.DB
	}
}

// Doctor profiles and departments are content and stay in place.
