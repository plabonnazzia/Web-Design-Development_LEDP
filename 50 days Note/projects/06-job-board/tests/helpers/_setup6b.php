<?php
require_once __DIR__ . '/wp-load.php';

$home  = get_page_by_path( 'home' );
$notes = get_page_by_path( 'notes' );
$post  = get_page_by_path( 'post-a-job' );
$about = get_page_by_path( 'about' );

update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $home ? $home->ID : 0 );
update_option( 'page_for_posts', $notes ? $notes->ID : 0 );

$menu_id = wp_create_nav_menu( 'Primary' );
foreach ( array( array( 'Jobs', null, get_post_type_archive_link( 'kajkhoj_job' ) ), array( 'Post a job', $post, null ), array( 'Notes', $notes, null ), array( 'About', $about, null ) ) as $it ) {
	$args = array( 'menu-item-title' => $it[0], 'menu-item-status' => 'publish' );

	if ( $it[1] ) {
		$args['menu-item-object']    = 'page';
		$args['menu-item-object-id'] = $it[1]->ID;
		$args['menu-item-type']      = 'post_type';
	} else {
		$args['menu-item-url']  = $it[2];
		$args['menu-item-type'] = 'custom';
	}

	wp_update_nav_menu_item( $menu_id, 0, $args );
}
set_theme_mod( 'nav_menu_locations', array( 'primary' => $menu_id ) );

echo wp_json_encode( array( 'home' => $home ? $home->ID : 0, 'posts_page' => $notes ? $notes->ID : 0, 'menu' => $menu_id ) );
