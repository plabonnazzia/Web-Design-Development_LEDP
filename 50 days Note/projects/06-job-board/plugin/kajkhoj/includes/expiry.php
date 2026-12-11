<?php
/**
 * Expiry: a daily cron flips past-deadline jobs to the `kajkhoj_expired` status.
 *
 * @package Kajkhoj
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Flip every published job whose deadline has passed.
 *
 * @return int Number of jobs moved.
 */
function kajkhoj_expire_jobs(): int {
	$today = wp_date( 'Y-m-d' );

	$jobs = get_posts(
		array(
			'post_type'      => 'kajkhoj_job',
			'post_status'    => 'publish',
			'posts_per_page' => 200, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- hourly batch, ids only.
			'fields'         => 'ids',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'key'     => '_kajkhoj_deadline',
					'value'   => $today,
					'compare' => '<',
					'type'    => 'DATE',
				),
			),
		)
	);

	$moved = 0;

	foreach ( $jobs as $job_id ) {
		// wp_update_post, not $wpdb: revisions, hooks and caches stay consistent.
		$result = wp_update_post(
			array(
				'ID'          => $job_id,
				'post_status' => 'kajkhoj_expired',
			),
			true
		);

		if ( ! is_wp_error( $result ) ) {
			++$moved;
			update_post_meta( $job_id, '_kajkhoj_expired_at', current_time( 'mysql' ) );
		}
	}

	return $moved;
}
add_action( 'kajkhoj_daily_expire', 'kajkhoj_expire_jobs' );

/**
 * Also run the sweep when someone opens the jobs screen in the admin.
 *
 * Cheap enough (one indexed meta query on a demo board) and it means a site with
 * WP-Cron disabled still shows an honest board to its editors.
 */
function kajkhoj_expire_on_admin_load(): void {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

	if ( ! $screen || 'edit-kajkhoj_job' !== $screen->id ) {
		return;
	}

	if ( get_transient( 'kajkhoj_expiry_ran' ) ) {
		return;
	}

	kajkhoj_expire_jobs();
	set_transient( 'kajkhoj_expiry_ran', 1, HOUR_IN_SECONDS );
}
add_action( 'current_screen', 'kajkhoj_expire_on_admin_load' );

/** When the cron is next due (shown on the moderation page). */
function kajkhoj_next_expiry_run(): ?int {
	$timestamp = wp_next_scheduled( 'kajkhoj_daily_expire' );

	return $timestamp ? (int) $timestamp : null;
}
