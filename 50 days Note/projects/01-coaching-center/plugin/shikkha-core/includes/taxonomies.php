<?php
/**
 * Course levels (hierarchical) and notice tags (flat).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register both taxonomies.
 */
function shikkha_core_register_taxonomies(): void {

	register_taxonomy(
		'shikkha_course_category',
		array( 'shikkha_course' ),
		array(
			'labels'            => array(
				'name'          => _x( 'Course levels', 'taxonomy general name', 'shikkha-core' ),
				'singular_name' => _x( 'Course level', 'taxonomy singular name', 'shikkha-core' ),
				'all_items'     => __( 'All course levels', 'shikkha-core' ),
				'edit_item'     => __( 'Edit course level', 'shikkha-core' ),
				'add_new_item'  => __( 'Add new course level', 'shikkha-core' ),
				'search_items'  => __( 'Search course levels', 'shikkha-core' ),
				'menu_name'     => __( 'Course levels', 'shikkha-core' ),
			),
			'hierarchical'      => true,
			'public'            => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array(
				'slug'       => 'course-level',
				'with_front' => false,
			),
		)
	);

	register_taxonomy(
		'shikkha_notice_tag',
		array( 'shikkha_notice' ),
		array(
			'labels'            => array(
				'name'          => _x( 'Notice tags', 'taxonomy general name', 'shikkha-core' ),
				'singular_name' => _x( 'Notice tag', 'taxonomy singular name', 'shikkha-core' ),
				'all_items'     => __( 'All notice tags', 'shikkha-core' ),
				'edit_item'     => __( 'Edit notice tag', 'shikkha-core' ),
				'add_new_item'  => __( 'Add new notice tag', 'shikkha-core' ),
				'menu_name'     => __( 'Notice tags', 'shikkha-core' ),
			),
			'hierarchical'      => false,
			'public'            => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array(
				'slug'       => 'notice-tag',
				'with_front' => false,
			),
		)
	);
}
add_action( 'init', 'shikkha_core_register_taxonomies', 11 );

/**
 * Create the demo levels once (activation). Duplicates are ignored.
 */
function shikkha_core_seed_course_levels(): void {
	$levels = array(
		__( 'Beginner', 'shikkha-core' ),
		__( 'Intermediate', 'shikkha-core' ),
		__( 'Advanced', 'shikkha-core' ),
	);

	foreach ( $levels as $level ) {
		if ( ! term_exists( $level, 'shikkha_course_category' ) ) {
			wp_insert_term( $level, 'shikkha_course_category' );
		}
	}
}
