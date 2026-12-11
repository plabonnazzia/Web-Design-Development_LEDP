<?php
/**
 * Uninstall.
 *
 * Tours and bookings are the site owner's records, not the plugin's, so they
 * survive by default. Options belong to the plugin and go; a filter can ask for
 * the content to go too.
 *
 * @package Ghuraghuri_Core
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'ghuraghuri_version' );
delete_option( 'ghuraghuri_cache_version' );

if ( ! apply_filters( 'ghuraghuri_delete_data_on_uninstall', false ) ) {
	return;
}

foreach ( array( 'ghuraghuri_package', 'ghuraghuri_booking' ) as $ghuraghuri_type ) {
	$ghuraghuri_ids = get_posts(
		array(
			'post_type'   => $ghuraghuri_type,
			'post_status' => 'any',
			'numberposts' => -1,
			'fields'      => 'ids',
		)
	);

	foreach ( $ghuraghuri_ids as $ghuraghuri_id ) {
		wp_delete_post( $ghuraghuri_id, true );
	}
}
