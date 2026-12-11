<?php
require_once __DIR__ . '/wp-load.php';

$types = array( 'post', 'page', 'kajkhoj_job', 'kajkhoj_application', 'ghuraghuri_package', 'ghuraghuri_booking' );
$killed = 0;

foreach ( $types as $type ) {
	foreach ( get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) {
		wp_delete_post( $id, true );
		$killed++;
	}
}

foreach ( wp_get_nav_menus() as $menu ) {
	wp_delete_nav_menu( $menu->term_id );
}

update_option( 'show_on_front', 'posts' );
delete_option( 'page_on_front' );
delete_option( 'page_for_posts' );

echo wp_json_encode( array( 'deleted' => $killed ) );
