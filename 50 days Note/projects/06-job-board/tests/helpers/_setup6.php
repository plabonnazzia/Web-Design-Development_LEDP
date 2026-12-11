<?php
require_once __DIR__ . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/user.php';
require_once ABSPATH . 'wp-admin/includes/theme.php';

$log = function ( $m ) { echo $m . "\n"; };

// Deactivate the older course plugins so only Kajkhoj's CPTs are live.
foreach ( array( 'sheba-core/sheba-core.php', 'shikkha-core/shikkha-core.php', 'swad-core/swad-core.php' ) as $p ) {
	if ( is_plugin_active( $p ) ) { deactivate_plugins( $p ); $log( "deactivated $p" ); }
}

$act = activate_plugin( 'kajkhoj/kajkhoj.php' );

if ( is_wp_error( $act ) ) { $log( 'ACTIVATE FAIL: ' . $act->get_error_message() ); }
else { $log( 'kajkhoj activated: ' . ( is_plugin_active( 'kajkhoj/kajkhoj.php' ) ? 'yes' : 'no' ) ); }

switch_theme( 'kajkhoj-starter' );
$log( 'theme: ' . get_option( 'stylesheet' ) . ' / tmpl ' . get_option( 'template' ) );

update_option( 'permalink_structure', '/%postname%/' );
update_option( 'blogname', 'Kajkhoj' );
update_option( 'blogdescription', 'A job board for Chattogram' );
update_option( 'posts_per_page', 6 );
update_option( 'timezone_string', 'Asia/Dhaka' );
update_option( 'date_format', 'j M Y' );
flush_rewrite_rules( false );

function kj6_page( $slug, $title, $content ) {
	$found = get_page_by_path( $slug );
	$args  = array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_content' => $content, 'post_name' => $slug );
	if ( $found ) { $args['ID'] = $found->ID; }
	$id = wp_insert_post( $args );
	return $id;
}

$home = kj6_page( 'home', 'Find work in Chattogram', '' );
$post = kj6_page( 'post-a-job', 'Post a job', "<p class=\"lede\">Four fields, one review, and your vacancy is on the board. Every submission is read by a moderator before it goes live.</p>\n[kajkhoj_post_job]" );
$about = kj6_page( 'about', 'About Kajkhoj', "<p>Kajkhoj is a demo job board built as project 06 of a 50-day web design course. It is a WordPress theme plus a plugin, no page builder, no paid add-ons.</p>\n<h2>What is real</h2>\n<p>The post types, taxonomies, filters, applications queue, expiry cron and structured data are all real code and were tested over HTTP against WordPress 7.2 running on SQLite.</p>\n<h2>What is not</h2>\n<p>Every company, salary and reference number is fictional. Nothing is emailed. There is no CV upload, no employer login and no payment.</p>" );
$notes = kj6_page( 'notes', 'Notes', '' );

update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $home );
update_option( 'page_for_posts', $notes );

// Home page content: hero + filter bar + a short list.
wp_update_post( array(
	'ID' => $home,
	'post_content' => "<!-- wp:paragraph --><p>Kajkhoj lists jobs across Chattogram, Dhaka, Sylhet and remote-first teams. Filter by category, location, employment type or a minimum salary — every result set has its own URL, so you can bookmark it or send it to a friend.</p><!-- /wp:paragraph -->\n[kajkhoj_filters title=\"Filter the board\"]\n[kajkhoj_jobs count=\"6\"]\n[kajkhoj_filters]",
) );

$menu_name = 'Primary';
$menu = wp_get_nav_menu_object( $menu_name );
if ( $menu ) { wp_delete_nav_menu( $menu->term_id ); }
$menu_id = wp_create_nav_menu( $menu_name );
$items = array(
	array( 'title' => 'Jobs', 'url' => get_post_type_archive_link( 'kajkhoj_job' ) ?: home_url( '/jobs/' ) ),
	array( 'title' => 'Post a job', 'object_id' => $post, 'type' => 'page' ),
	array( 'title' => 'Notes', 'object_id' => $notes, 'type' => 'page' ),
	array( 'title' => 'About', 'object_id' => $about, 'type' => 'page' ),
);
foreach ( $items as $it ) {
	if ( isset( $it['type'] ) ) {
		wp_update_nav_menu_item( $menu_id, 0, array(
			'menu-item-title' => $it['title'],
			'menu-item-object' => 'page',
			'menu-item-object-id' => $it['object_id'],
			'menu-item-type' => 'post_type',
			'menu-item-status' => 'publish',
		) );
	} else {
		wp_update_nav_menu_item( $menu_id, 0, array(
			'menu-item-title' => $it['title'],
			'menu-item-url' => $it['url'],
			'menu-item-type' => 'custom',
			'menu-item-status' => 'publish',
		) );
	}
}
set_theme_mod( 'nav_menu_locations', array( 'primary' => $menu_id ) );

// Widget so the sidebar is not empty.
$widgets = get_option( 'widget_text', array() );
$widgets[2] = array( 'title' => 'How this works', 'text' => 'Jobs are posted by anyone, reviewed by a moderator, and expire automatically on their closing date. Applications land in a queue; nobody there answers email.', 'filter' => false, 'visual' => true );
update_option( 'widget_text', $widgets );
$sidebars = get_option( 'sidebars_widgets', array() );
$sidebars['sidebar-1'] = array( 'text-2' );
update_option( 'sidebars_widgets', $sidebars );

$log( 'pages: home=' . $home . ' post=' . $post . ' notes=' . $notes . ' about=' . $about );
$log( 'archive: ' . get_post_type_archive_link( 'kajkhoj_job' ) );
$log( 'cron next: ' . ( wp_next_scheduled( 'kajkhoj_daily_expire' ) ? 'scheduled' : 'MISSING' ) );
$log( 'terms: cat=' . wp_count_terms( array( 'taxonomy' => 'kajkhoj_category' ) ) . ' loc=' . wp_count_terms( array( 'taxonomy' => 'kajkhoj_location' ) ) . ' type=' . wp_count_terms( array( 'taxonomy' => 'kajkhoj_type' ) ) );
