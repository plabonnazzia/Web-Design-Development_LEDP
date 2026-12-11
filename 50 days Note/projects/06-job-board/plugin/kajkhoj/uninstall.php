<?php
/**
 * Uninstall.
 *
 * Deleting a plugin should not delete a board's history by default: published jobs
 * and the applications attached to them are the site owner's data, not the
 * plugin's. Options and transients go; posts stay unless the site opts in.
 *
 * @package Kajkhoj
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'kajkhoj_version' );

$kajkhoj_timestamp = wp_next_scheduled( 'kajkhoj_daily_expire' );

if ( $kajkhoj_timestamp ) {
	wp_unschedule_event( $kajkhoj_timestamp, 'kajkhoj_daily_expire' );
}

/** Filter: also delete jobs and applications? Default false. */
$kajkhoj_delete = apply_filters( 'kajkhoj_delete_data_on_uninstall', false );

if ( ! $kajkhoj_delete ) {
	return;
}

foreach ( array( 'kajkhoj_job', 'kajkhoj_application' ) as $kajkhoj_type ) {
	$kajkhoj_posts = get_posts(
		array(
			'post_type'   => $kajkhoj_type,
			'post_status' => 'any',
			'numberposts' => -1,
			'fields'      => 'ids',
		)
	);

	foreach ( $kajkhoj_posts as $kajkhoj_id ) {
		wp_delete_post( $kajkhoj_id, true );
	}
}
