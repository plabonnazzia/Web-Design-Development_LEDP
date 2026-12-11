<?php
require_once __DIR__ . '/wp-load.php';

header( 'Content-Type: application/json' );

$slug   = isset( $_GET['slug'] ) ? sanitize_title( wp_unslash( $_GET['slug'] ) ) : 'warehouse-supervisor';
$days   = isset( $_GET['days'] ) ? (int) $_GET['days'] : -1;
$action = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : 'expire';

$job = get_page_by_path( $slug, OBJECT, 'kajkhoj_job' );

if ( ! $job ) {
	echo wp_json_encode( array( 'error' => 'no such job' ) );
	exit;
}

$before = get_post_status( $job->ID );

if ( 'expire' === $action ) {
	update_post_meta( $job->ID, '_kajkhoj_deadline', gmdate( 'Y-m-d', current_time( 'timestamp' ) + ( $days * DAY_IN_SECONDS ) ) );
	$result = kajkhoj_expire_jobs();
} else {
	$result = 'no-op';
}

clean_post_cache( $job->ID );

echo wp_json_encode(
	array(
		'slug'     => $slug,
		'deadline' => get_post_meta( $job->ID, '_kajkhoj_deadline', true ),
		'before'   => $before,
		'after'    => get_post_status( get_post( $job->ID ) ),
		'swept'    => $result,
		'cron'     => kajkhoj_next_expiry_run() ? 'scheduled' : 'missing',
	)
);
