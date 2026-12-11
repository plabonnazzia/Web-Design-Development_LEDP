<?php
/**
 * Three CPTs for the coaching-centre site — day 47.
 *
 * Teaching location = theme. Real location = plugin (see shikkha-core).
 * Every string is translatable; every string's context is stated with _x()
 * where the same English word could mean two things in the UI.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register course, teacher and notice post types.
 * Runs on `init`; rewrite rules are flushed once on activation by the caller.
 */
function shikkha_register_post_types(): void {

	/* ---------------- Courses ---------------- */
	register_post_type(
		'shikkha_course',
		array(
			'labels'       => array(
				'name'               => _x( 'Courses', 'post type general name', 'shikkha' ),
				'singular_name'      => _x( 'Course', 'post type singular name', 'shikkha' ),
				'menu_name'          => _x( 'Courses', 'admin menu', 'shikkha' ),
				'add_new'            => _x( 'Add New', 'course', 'shikkha' ),
				'add_new_item'       => __( 'Add New Course', 'shikkha' ),
				'edit_item'          => __( 'Edit Course', 'shikkha' ),
				'new_item'           => __( 'New Course', 'shikkha' ),
				'view_item'          => __( 'View Course', 'shikkha' ),
				'search_items'       => __( 'Search Courses', 'shikkha' ),
				'not_found'          => __( 'No courses found.', 'shikkha' ),
				'not_found_in_trash' => __( 'No courses found in Trash.', 'shikkha' ),
				'all_items'          => __( 'All Courses', 'shikkha' ),
				'featured_image'     => __( 'Course image', 'shikkha' ),
				'archives'           => __( 'Course archive', 'shikkha' ),
			),
			'description'  => __( 'Course catalogue entries (demo).', 'shikkha' ),
			'public'       => true,
			'show_in_rest' => true,
			'menu_icon'    => 'dashicons-welcome-learn-more',
			'menu_position' => 20,
			'has_archive'  => 'courses',
			'rewrite'      => array( 'slug' => 'courses', 'with_front' => false ),
			'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
		)
	);

	/* ---------------- Teachers ---------------- */
	register_post_type(
		'shikkha_teacher',
		array(
			'labels'       => array(
				'name'          => _x( 'Teachers', 'post type general name', 'shikkha' ),
				'singular_name' => _x( 'Teacher', 'post type singular name', 'shikkha' ),
				'add_new_item'  => __( 'Add New Teacher', 'shikkha' ),
				'edit_item'     => __( 'Edit Teacher', 'shikkha' ),
				'search_items'  => __( 'Search Teachers', 'shikkha' ),
				'not_found'     => __( 'No teachers found.', 'shikkha' ),
				'all_items'     => __( 'All Teachers', 'shikkha' ),
			),
			'description'  => __( 'Teaching staff profiles (demo).', 'shikkha' ),
			'public'       => true,
			'show_in_rest' => true,
			'menu_icon'    => 'dashicons-groups',
			'menu_position' => 21,
			'has_archive'  => 'teachers',
			'rewrite'      => array( 'slug' => 'teachers', 'with_front' => false ),
			// No editor: a teacher profile is structured fields + an excerpt
			'supports'     => array( 'title', 'excerpt', 'thumbnail', 'page-attributes' ),
		)
	);

	/* ---------------- Notices ---------------- */
	register_post_type(
		'shikkha_notice',
		array(
			'labels'       => array(
				'name'          => _x( 'Notices', 'post type general name', 'shikkha' ),
				'singular_name' => _x( 'Notice', 'post type singular name', 'shikkha' ),
				'add_new_item'  => __( 'Add New Notice', 'shikkha' ),
				'edit_item'     => __( 'Edit Notice', 'shikkha' ),
				'search_items'  => __( 'Search Notices', 'shikkha' ),
				'not_found'     => __( 'No notices found.', 'shikkha' ),
				'all_items'     => __( 'All Notices', 'shikkha' ),
			),
			'description'  => __( 'Dated announcements shown on the notice board (demo).', 'shikkha' ),
			'public'       => true,
			'show_in_rest' => true,
			'menu_icon'    => 'dashicons-megaphone',
			'menu_position' => 22,
			'has_archive'  => 'notices',
			'rewrite'      => array( 'slug' => 'notices', 'with_front' => false ),
			'supports'     => array( 'title', 'editor', 'excerpt', 'revisions' ),
		)
	);
}
add_action( 'init', 'shikkha_register_post_types' );
