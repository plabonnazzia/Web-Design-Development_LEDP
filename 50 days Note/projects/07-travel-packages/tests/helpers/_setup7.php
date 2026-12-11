<?php
require_once __DIR__ . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

$log = function ( $m ) { echo $m . "\n"; };

foreach ( array( 'kajkhoj/kajkhoj.php', 'sheba-core/sheba-core.php' ) as $p ) {
	if ( is_plugin_active( $p ) ) { deactivate_plugins( $p ); $log( "deactivated $p" ); }
}

$act = activate_plugin( 'ghuraghuri-core/ghuraghuri-core.php' );
$log( 'ghuraghuri active: ' . ( is_wp_error( $act ) ? 'ERROR ' . $act->get_error_message() : ( is_plugin_active( 'ghuraghuri-core/ghuraghuri-core.php' ) ? 'yes' : 'no' ) ) );

switch_theme( 'ghuraghuri' );
$log( 'theme: ' . get_option( 'stylesheet' ) );

update_option( 'permalink_structure', '/%postname%/' );
update_option( 'blogname', 'Ghuraghuri' );
update_option( 'blogdescription', 'Small groups, long horizons' );
update_option( 'posts_per_page', 6 );
update_option( 'timezone_string', 'Asia/Dhaka' );
update_option( 'date_format', 'j M Y' );
flush_rewrite_rules( false );

function gh7_page( $slug, $title, $content ) {
	$found = get_page_by_path( $slug );
	$args  = array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_content' => $content, 'post_name' => $slug );
	if ( $found ) { $args['ID'] = $found->ID; }

	return wp_insert_post( $args );
}

$home  = gh7_page( 'home', 'Home', '' );
$about = gh7_page( 'about', 'How we travel', "<p>Ghuraghuri is a demo tour operator. Every tour, price, date and seat count on this site is invented for project 07 of a 50-day web design course.</p>\n<h2>What is real</h2>\n<p>The post types, the departure calendar, the price engine, the booking queue and the REST endpoint are real code, tested over HTTP against WordPress 7.2 on SQLite.</p>\n<h2>What is not</h2>\n<p>There is no payment gateway, nothing is emailed, and no tour exists. The phone number is the placeholder 01XXXXXXXXX on purpose.</p>" );
$notes = gh7_page( 'notes', 'Notes', '' );

update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $home );
update_option( 'page_for_posts', $notes );

$menu = wp_get_nav_menu_object( 'Primary' );
if ( $menu ) { wp_delete_nav_menu( $menu->term_id ); }
$menu_id = wp_create_nav_menu( 'Primary' );

foreach ( array( array( 'Tours', null, get_post_type_archive_link( 'ghuraghuri_package' ) ), array( 'About', $about, null ), array( 'Notes', $notes, null ) ) as $item ) {
	$args = array( 'menu-item-title' => $item[0], 'menu-item-status' => 'publish' );

	if ( $item[1] ) {
		$args['menu-item-object']    = 'page';
		$args['menu-item-object-id'] = (int) $item[1];
		$args['menu-item-type']      = 'post_type';
	} else {
		$args['menu-item-url']  = $item[2];
		$args['menu-item-type'] = 'custom';
	}

	wp_update_nav_menu_item( $menu_id, 0, $args );
}

set_theme_mod( 'nav_menu_locations', array( 'primary' => $menu_id ) );
set_theme_mod( 'ghuraghuri_phone', '01XXXXXXXXX' );
set_theme_mod( 'ghuraghuri_notice', 'Winter departures fill first. The haor is best from November to March.' );

$log( 'pages: home=' . $home . ' about=' . $about . ' notes=' . $notes );
$log( 'archive: ' . get_post_type_archive_link( 'ghuraghuri_package' ) );
$log( 'terms: region=' . wp_count_terms( array( 'taxonomy' => 'ghuraghuri_region', 'hide_empty' => false ) ) . ' style=' . wp_count_terms( array( 'taxonomy' => 'ghuraghuri_style', 'hide_empty' => false ) ) );
