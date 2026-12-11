<?php
/**
 * Uninstall.
 *
 * Properties and viewings are ordinary posts: on uninstall WordPress removes the
 * posts of a type that no longer exists only if the site asks it to. What we do
 * here is delete our own options. Patient… sorry, buyer enquiries stay unless the
 * site opts in — losing a month of viewing requests because someone clicked
 * "delete plugin" is a nasty surprise.
 *
 * @package Basha_Core
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'basha_core_version' );

/**
 * Filter: should uninstall also delete the viewing requests and their meta?
 * Default false. Sites that want a clean removal return true.
 */
$basha_delete = apply_filters( 'basha_core_delete_data_on_uninstall', false );

if ( ! $basha_delete ) {
	return;
}

$basha_viewings = get_posts(
	array(
		'post_type'   => 'basha_viewing',
		'post_status' => 'any',
		'numberposts' => -1,
		'fields'      => 'ids',
	)
);

foreach ( $basha_viewings as $basha_id ) {
	wp_delete_post( $basha_id, true );
}
