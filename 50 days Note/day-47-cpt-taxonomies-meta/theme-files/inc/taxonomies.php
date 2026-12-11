<?php
/**
 * Taxonomies — day 47.
 *
 * course_category: hierarchical (levels of study — Beginner / Intermediate / Advanced)
 * notice_tag:      flat (free-form topics — "exam", "holiday", "admission")
 *
 * Classification lives in taxonomies; facts (fee, duration, pinned) live in meta.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register both taxonomies. Runs on `init`, after the CPTs exist.
 */
function shikkha_register_taxonomies(): void {

	register_taxonomy(
		'shikkha_course_category',
		array( 'shikkha_course' ),
		array(
			'labels'            => array(
				'name'              => _x( 'Course levels', 'taxonomy general name', 'shikkha' ),
				'singular_name'     => _x( 'Course level', 'taxonomy singular name', 'shikkha' ),
				'search_items'      => __( 'Search course levels', 'shikkha' ),
				'all_items'         => __( 'All course levels', 'shikkha' ),
				'parent_item'       => __( 'Parent level', 'shikkha' ),
				'parent_item_colon' => __( 'Parent level:', 'shikkha' ),
				'edit_item'         => __( 'Edit course level', 'shikkha' ),
				'update_item'       => __( 'Update course level', 'shikkha' ),
				'add_new_item'      => __( 'Add new course level', 'shikkha' ),
				'new_item_name'     => __( 'New course level name', 'shikkha' ),
				'menu_name'         => __( 'Course levels', 'shikkha' ),
			),
			'description'       => __( 'Groups courses by level of study (demo).', 'shikkha' ),
			'hierarchical'      => true,          // checkbox UI, supports parents
			'public'            => true,
			'show_admin_column' => true,          // adds a column to the course list
			'show_in_rest'      => true,
			'rewrite'           => array( 'slug' => 'course-level', 'with_front' => false ),
		)
	);

	register_taxonomy(
		'shikkha_notice_tag',
		array( 'shikkha_notice' ),
		array(
			'labels'            => array(
				'name'          => _x( 'Notice tags', 'taxonomy general name', 'shikkha' ),
				'singular_name' => _x( 'Notice tag', 'taxonomy singular name', 'shikkha' ),
				'search_items'  => __( 'Search notice tags', 'shikkha' ),
				'all_items'     => __( 'All notice tags', 'shikkha' ),
				'edit_item'     => __( 'Edit notice tag', 'shikkha' ),
				'add_new_item'  => __( 'Add new notice tag', 'shikkha' ),
				'menu_name'     => __( 'Notice tags', 'shikkha' ),
			),
			'description'       => __( 'Free-form topics attached to notices (demo).', 'shikkha' ),
			'hierarchical'      => false,         // tag-style UI
			'public'            => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array( 'slug' => 'notice-tag', 'with_front' => false ),
		)
	);
}
add_action( 'init', 'shikkha_register_taxonomies', 11 ); // after the CPTs (priority 10)

/**
 * Seed the demo levels on activation — harmless if they already exist
 * (wp_insert_term() returns a WP_Error for duplicates, which we ignore).
 */
function shikkha_seed_course_levels(): void {
	$levels = array(
		__( 'Beginner', 'shikkha' ),
		__( 'Intermediate', 'shikkha' ),
		__( 'Advanced', 'shikkha' ),
	);

	foreach ( $levels as $level ) {
		if ( ! term_exists( $level, 'shikkha_course_category' ) ) {
			wp_insert_term( $level, 'shikkha_course_category' );
		}
	}
}

/**
 * Query helper used by the course grid: courses in one level, newest first.
 *
 * @param string $level_slug Taxonomy term slug.
 * @param int    $limit      How many to return.
 * @return WP_Query
 */
function shikkha_courses_in_level( string $level_slug, int $limit = 6 ): WP_Query {
	return new WP_Query(
		array(
			'post_type'      => 'shikkha_course',
			'posts_per_page' => $limit,
			'no_found_rows'  => true,
			'tax_query'      => array(
				array(
					'taxonomy' => 'shikkha_course_category',
					'field'    => 'slug',
					'terms'    => sanitize_title( $level_slug ),
				),
			),
		)
	);
}
