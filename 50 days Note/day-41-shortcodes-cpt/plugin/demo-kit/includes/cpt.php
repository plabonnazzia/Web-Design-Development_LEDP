<?php
/**
 * Custom post type: Events, with an Event Type taxonomy.
 *
 * Registered on `init` (never at file load) so the rewrite system is ready.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the `demo_event` post type.
 */
function demo_kit_register_event_cpt(): void {
	$labels = array(
		'name'                  => _x( 'Events', 'post type general name', 'demo-kit' ),
		'singular_name'         => _x( 'Event', 'post type singular name', 'demo-kit' ),
		'menu_name'             => _x( 'Events', 'admin menu', 'demo-kit' ),
		'name_admin_bar'        => _x( 'Event', 'add new on admin bar', 'demo-kit' ),
		'add_new'               => _x( 'Add New', 'event', 'demo-kit' ),
		'add_new_item'          => __( 'Add New Event', 'demo-kit' ),
		'edit_item'             => __( 'Edit Event', 'demo-kit' ),
		'new_item'              => __( 'New Event', 'demo-kit' ),
		'view_item'             => __( 'View Event', 'demo-kit' ),
		'view_items'            => __( 'View Events', 'demo-kit' ),
		'search_items'          => __( 'Search Events', 'demo-kit' ),
		'not_found'             => __( 'No events found.', 'demo-kit' ),
		'not_found_in_trash'    => __( 'No events found in Trash.', 'demo-kit' ),
		'all_items'             => __( 'All Events', 'demo-kit' ),
		'archives'              => __( 'Event Archives', 'demo-kit' ),
		'featured_image'        => __( 'Event image', 'demo-kit' ),
		'set_featured_image'    => __( 'Set event image', 'demo-kit' ),
		'remove_featured_image' => __( 'Remove event image', 'demo-kit' ),
	);

	register_post_type(
		'demo_event',
		array(
			'labels'             => $labels,
			'description'        => __( 'Demo custom post type used to teach CPT registration.', 'demo-kit' ),
			'public'             => true,
			'publicly_queryable' => true,
			'show_ui'            => true,
			'show_in_menu'       => true,
			'show_in_nav_menus'  => true,
			'show_in_admin_bar'  => true,
			'show_in_rest'       => true,             // block editor + REST API
			'menu_position'      => 20,
			'menu_icon'          => 'dashicons-calendar-alt',
			'capability_type'    => 'post',           // edit_posts / publish_posts
			'map_meta_cap'       => true,
			'hierarchical'       => false,
			'has_archive'        => true,             // /events/ archive → archive-demo_event.php
			'rewrite'            => array(
				'slug'       => 'events',
				'with_front' => false,
			),
			'supports'           => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
		)
	);
}
add_action( 'init', 'demo_kit_register_event_cpt' );

/**
 * Register the `demo_event_type` taxonomy (Workshop / Seminar / Exam ...).
 */
function demo_kit_register_event_taxonomy(): void {
	register_taxonomy(
		'demo_event_type',
		array( 'demo_event' ),
		array(
			'labels'            => array(
				'name'          => __( 'Event Types', 'demo-kit' ),
				'singular_name' => __( 'Event Type', 'demo-kit' ),
				'search_items'  => __( 'Search Event Types', 'demo-kit' ),
				'all_items'     => __( 'All Event Types', 'demo-kit' ),
				'edit_item'     => __( 'Edit Event Type', 'demo-kit' ),
				'add_new_item'  => __( 'Add New Event Type', 'demo-kit' ),
			),
			'public'            => true,
			'hierarchical'      => true,             // categories-style checkboxes
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array( 'slug' => 'event-type' ),
		)
	);
}
add_action( 'init', 'demo_kit_register_event_taxonomy' );
