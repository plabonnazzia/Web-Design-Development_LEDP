<?php
/**
 * Uninstall: remove settings, keep the guests' bookings.
 *
 * This is a deliberate, documented choice. Deleting a plugin is usually a
 * mistake, a trial, or a migration — in none of those cases should a
 * restaurant lose the phone numbers of people who booked a table.
 *
 * The table is dropped only if the site owner opted in with:
 *   add_filter( 'swad_core_delete_data_on_uninstall', '__return_true' );
 *
 * @package SwadCore
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Options are safe to delete — they are regenerated on the next activation.
 */
$swad_options = array(
	'swad_core_version',
	'swad_core_hours',
	'swad_core_slot_minutes',
);

foreach ( $swad_options as $swad_option ) {
	delete_option( $swad_option );
}

/**
 * The table holds real guest data, so it is opt-in only.
 */
$swad_delete = (bool) apply_filters( 'swad_core_delete_data_on_uninstall', false );

if ( $swad_delete ) {
	global $wpdb;

	$swad_table = $wpdb->prefix . 'swad_reservations';

	// Table name comes from the prefix, never from input; still, whitelist the
	// shape before interpolating, because DROP TABLE cannot be prepared.
	if ( preg_match( '/^[A-Za-z0-9_]+$/', $swad_table ) ) {
		$wpdb->query( "DROP TABLE IF EXISTS {$swad_table}" ); // phpcs:ignore WordPress.DB
	}
}

/**
 * Content (dishes, sections, dietary tags) is NOT deleted. It is the client's
 * menu — their words and their photos. WordPress leaves CPT content in place on
 * plugin deletion by design; we match that.
 */
