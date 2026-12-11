<?php
require_once __DIR__ . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

$types = array( 'kajkhoj_job', 'kajkhoj_application', 'post', 'page' );
$killed = 0;

foreach ( $types as $type ) {
	// Every registered status, not 'any': 'any' silently skips statuses that were
	// registered with exclude_from_search - which includes kajkhoj_expired, so
	// expired jobs survived an earlier version of this wipe.
	$ids = get_posts(
		array(
			'post_type'   => $type,
			'post_status' => array_keys( get_post_stati() ),
			'numberposts' => -1,
			'fields'      => 'ids',
		)
	);

	foreach ( $ids as $id ) {
		wp_delete_post( $id, true );
		$killed++;
	}
}

update_option( 'show_on_front', 'posts' );
delete_option( 'page_on_front' );
delete_option( 'page_for_posts' );

foreach ( wp_get_nav_menus() as $menu ) {
	wp_delete_nav_menu( $menu->term_id );
}

echo wp_json_encode( array( 'deleted' => $killed, 'remaining' => (int) wp_count_posts( 'kajkhoj_job' )->publish ) );
