<?php
/**
 * Content types: courses, teachers, notices.
 *
 * In a plugin (not the theme) so a theme switch never removes content.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the three post types.
 */
function shikkha_core_register_post_types(): void {

	/* ---------------- Courses ---------------- */
	register_post_type(
		'shikkha_course',
		array(
			'labels'        => array(
				'name'               => _x( 'Courses', 'post type general name', 'shikkha-core' ),
				'singular_name'      => _x( 'Course', 'post type singular name', 'shikkha-core' ),
				'menu_name'          => _x( 'Courses', 'admin menu', 'shikkha-core' ),
				'all_items'          => __( 'All courses', 'shikkha-core' ),
				'add_new_item'       => __( 'Add new course', 'shikkha-core' ),
				'edit_item'          => __( 'Edit course', 'shikkha-core' ),
				'new_item'           => __( 'New course', 'shikkha-core' ),
				'view_item'          => __( 'View course', 'shikkha-core' ),
				'search_items'       => __( 'Search courses', 'shikkha-core' ),
				'not_found'          => __( 'No courses found.', 'shikkha-core' ),
				'not_found_in_trash' => __( 'No courses found in Trash.', 'shikkha-core' ),
				'featured_image'     => __( 'Course image', 'shikkha-core' ),
				'archives'           => __( 'Course archive', 'shikkha-core' ),
			),
			'description'   => __( 'Course catalogue entries (demo data).', 'shikkha-core' ),
			'public'        => true,
			'show_in_rest'  => true,
			'menu_icon'     => 'dashicons-welcome-learn-more',
			'menu_position' => 20,
			'has_archive'   => 'courses',
			'rewrite'       => array(
				'slug'       => 'courses',
				'with_front' => false,
			),
			'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
		)
	);

	/* ---------------- Teachers ---------------- */
	register_post_type(
		'shikkha_teacher',
		array(
			'labels'        => array(
				'name'           => _x( 'Teachers', 'post type general name', 'shikkha-core' ),
				'singular_name'  => _x( 'Teacher', 'post type singular name', 'shikkha-core' ),
				'all_items'      => __( 'All teachers', 'shikkha-core' ),
				'add_new_item'   => __( 'Add new teacher', 'shikkha-core' ),
				'edit_item'      => __( 'Edit teacher', 'shikkha-core' ),
				'search_items'   => __( 'Search teachers', 'shikkha-core' ),
				'not_found'      => __( 'No teachers found.', 'shikkha-core' ),
				'featured_image' => __( 'Portrait', 'shikkha-core' ),
			),
			'description'   => __( 'Teaching staff profiles (demo data).', 'shikkha-core' ),
			'public'        => true,
			'show_in_rest'  => true,
			'menu_icon'     => 'dashicons-groups',
			'menu_position' => 21,
			'has_archive'   => 'teachers',
			'rewrite'       => array(
				'slug'       => 'teachers',
				'with_front' => false,
			),
			'supports'      => array( 'title', 'excerpt', 'thumbnail', 'page-attributes' ),
		)
	);

	/* ---------------- Notices ---------------- */
	register_post_type(
		'shikkha_notice',
		array(
			'labels'        => array(
				'name'          => _x( 'Notices', 'post type general name', 'shikkha-core' ),
				'singular_name' => _x( 'Notice', 'post type singular name', 'shikkha-core' ),
				'all_items'     => __( 'All notices', 'shikkha-core' ),
				'add_new_item'  => __( 'Add new notice', 'shikkha-core' ),
				'edit_item'     => __( 'Edit notice', 'shikkha-core' ),
				'search_items'  => __( 'Search notices', 'shikkha-core' ),
				'not_found'     => __( 'No notices found.', 'shikkha-core' ),
			),
			'description'   => __( 'Dated announcements for the notice board (demo data).', 'shikkha-core' ),
			'public'        => true,
			'show_in_rest'  => true,
			'menu_icon'     => 'dashicons-megaphone',
			'menu_position' => 22,
			'has_archive'   => 'notices',
			'rewrite'       => array(
				'slug'       => 'notices',
				'with_front' => false,
			),
			'supports'      => array( 'title', 'editor', 'excerpt', 'revisions' ),
		)
	);
}
add_action( 'init', 'shikkha_core_register_post_types', 10 );
