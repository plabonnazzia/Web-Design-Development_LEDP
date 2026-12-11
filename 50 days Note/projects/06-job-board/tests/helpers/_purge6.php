<?php
require_once __DIR__ . '/wp-load.php';

$out = array();

// Front-end submitted jobs and test applications out; rate-limit transients cleared.
$jobs = get_posts( array( 'post_type' => 'kajkhoj_job', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) );
$killed = 0;
foreach ( $jobs as $id ) {
	if ( 'front-end' === get_post_meta( $id, '_kajkhoj_submitted_from', true ) ) {
		wp_delete_post( $id, true );
		$killed++;
	}
}
$out['jobs_deleted'] = $killed;

$apps = get_posts( array( 'post_type' => 'kajkhoj_application', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) );
$akilled = 0;
foreach ( $apps as $id ) {
	$mail = (string) get_post_meta( $id, '_kajkhoj_email', true );
	if ( false !== strpos( $mail, '@test.example' ) ) {
		wp_delete_post( $id, true );
		$akilled++;
	}
}
$out['apps_deleted'] = $akilled;

global $wpdb;
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_kajkhoj_rl_%' OR option_name LIKE '_transient_timeout_kajkhoj_rl_%'" );
delete_transient( 'kajkhoj_admin_expire_sweep' );

// Restore the two jobs the expiry tests disturb.
$fix = array(
	'warehouse-supervisor' => array( 'days' => 0, 'status' => 'publish' ),
	'graphic-designer'     => array( 'days' => -6, 'status' => 'publish' ),
);
foreach ( $fix as $slug => $cfg ) {
	$j = get_page_by_path( $slug, OBJECT, 'kajkhoj_job' );
	if ( ! $j ) { continue; }
	update_post_meta( $j->ID, '_kajkhoj_deadline', gmdate( 'Y-m-d', current_time( 'timestamp' ) + ( $cfg['days'] * DAY_IN_SECONDS ) ) );
	delete_post_meta( $j->ID, '_kajkhoj_expired_at' );
	wp_update_post( array( 'ID' => $j->ID, 'post_status' => $cfg['status'] ) );
}

// The moderation tests approve the pending job; put it back.
foreach ( get_posts( array( 'post_type' => 'kajkhoj_job', 'post_status' => 'any', 'numberposts' => -1 ) ) as $d ) {
	if ( false !== strpos( $d->post_title, 'Marketing Officer' ) ) {
		wp_update_post( array( 'ID' => $d->ID, 'post_status' => 'pending' ) );
		delete_post_meta( $d->ID, '_kajkhoj_moderated_at' );
	}
}

echo wp_json_encode( $out );
