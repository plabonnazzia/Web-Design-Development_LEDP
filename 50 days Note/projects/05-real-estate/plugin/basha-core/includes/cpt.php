<?php
/**
 * Post types and taxonomies.
 *
 * @package Basha_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Property post type (archive: /properties/). */
function basha_core_register_property_cpt(): void {
	register_post_type(
		'basha_property',
		array(
			'labels'        => array(
				'name'          => __( 'Properties', 'basha-core' ),
				'singular_name' => __( 'Property', 'basha-core' ),
				'add_new_item'  => __( 'Add property', 'basha-core' ),
				'edit_item'     => __( 'Edit property', 'basha-core' ),
				'search_items'  => __( 'Search properties', 'basha-core' ),
				'not_found'     => __( 'No properties yet.', 'basha-core' ),
				'archives'      => __( 'Properties', 'basha-core' ),
				'menu_name'     => __( 'Property', 'basha-core' ),
			),
			'public'        => true,
			'has_archive'   => 'properties',
			'rewrite'       => array(
				'slug'       => 'property',
				'with_front' => false,
			),
			'menu_icon'     => 'dashicons-building',
			'menu_position' => 21,
			'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
			'show_in_rest'  => true,
			'taxonomies'    => array( 'basha_area', 'basha_type' ),
		)
	);
}
add_action( 'init', 'basha_core_register_property_cpt', 9 );

/** Area (Khulshi, Agrabad…) and type (Apartment, Plot…) taxonomies. */
function basha_core_register_taxonomies(): void {
	register_taxonomy(
		'basha_area',
		array( 'basha_property' ),
		array(
			'labels'            => array(
				'name'          => __( 'Areas', 'basha-core' ),
				'singular_name' => __( 'Area', 'basha-core' ),
				'add_new_item'  => __( 'Add area', 'basha-core' ),
				'menu_name'     => __( 'Areas', 'basha-core' ),
			),
			'public'            => true,
			'hierarchical'      => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'area' ),
			'show_in_rest'      => true,
		)
	);

	register_taxonomy(
		'basha_type',
		array( 'basha_property' ),
		array(
			'labels'            => array(
				'name'          => __( 'Property types', 'basha-core' ),
				'singular_name' => __( 'Property type', 'basha-core' ),
			),
			'public'            => true,
			'hierarchical'      => false,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'type' ),
			'show_in_rest'      => true,
		)
	);
}
add_action( 'init', 'basha_core_register_taxonomies', 9 );

/** Viewing requests are posts, not a table — see the README for why. */
function basha_core_register_viewing_cpt(): void {
	register_post_type(
		'basha_viewing',
		array(
			'labels'              => array(
				'name'          => __( 'Viewing requests', 'basha-core' ),
				'singular_name' => __( 'Viewing request', 'basha-core' ),
				'menu_name'     => __( 'Viewings', 'basha-core' ),
			),
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => 'edit.php?post_type=basha_property',
			'exclude_from_search' => true,
			'publicly_queryable'  => false,
			'supports'            => array( 'title' ),
			'capability_type'     => 'post',
			'map_meta_cap'        => true,
			'capabilities'        => array(
				'create_posts' => 'do_not_allow',
			),
		)
	);
}
add_action( 'init', 'basha_core_register_viewing_cpt', 9 );

/** Six areas and four types, so a fresh install is not an empty grid. */
function basha_core_seed_terms(): void {
	$areas = array(
		'khulshi'    => __( 'Khulshi', 'basha-core' ),
		'agrabad'    => __( 'Agrabad', 'basha-core' ),
		'panchlaish' => __( 'Panchlaish', 'basha-core' ),
		'gulshan'    => __( 'Gulshan (Chattogram)', 'basha-core' ),
		'chandgaon'  => __( 'Chandgaon', 'basha-core' ),
		'pahartali'  => __( 'Pahartali', 'basha-core' ),
	);

	foreach ( $areas as $slug => $name ) {
		if ( ! term_exists( $slug, 'basha_area' ) ) {
			wp_insert_term( $name, 'basha_area', array( 'slug' => $slug ) );
		}
	}

	$types = array(
		'apartment' => __( 'Apartment', 'basha-core' ),
		'house'     => __( 'House', 'basha-core' ),
		'plot'      => __( 'Plot', 'basha-core' ),
		'office'    => __( 'Office space', 'basha-core' ),
	);

	foreach ( $types as $slug => $name ) {
		if ( ! term_exists( $slug, 'basha_type' ) ) {
			wp_insert_term( $name, 'basha_type', array( 'slug' => $slug ) );
		}
	}
}

/** Six areas. */
function basha_core_areas(): array {
	$terms = get_terms(
		array(
			'taxonomy'   => 'basha_area',
			'hide_empty' => false,
		)
	);

	return is_wp_error( $terms ) ? array() : $terms;
}
