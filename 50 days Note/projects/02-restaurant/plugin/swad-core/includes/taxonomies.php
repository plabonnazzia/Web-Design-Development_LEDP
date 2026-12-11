<?php
/**
 * Taxonomies: menu sections (hierarchical) and dietary tags (flat).
 *
 * Two different shapes on purpose:
 *   - a section is a heading on the menu ("Starters", "Rice & Biryani"), so it
 *     nests and is ordered by hand → hierarchical, like categories;
 *   - a dietary tag ("Vegetarian", "Contains nuts") is a label that can be
 *     applied to anything in any combination → flat, like tags.
 *
 * @package SwadCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register both taxonomies.
 */
function swad_core_register_taxonomies(): void {
	register_taxonomy(
		'swad_menu_section',
		array( 'swad_dish' ),
		array(
			'labels'            => array(
				'name'              => _x( 'Menu sections', 'taxonomy general name', 'swad-core' ),
				'singular_name'     => _x( 'Menu section', 'taxonomy singular name', 'swad-core' ),
				'search_items'      => __( 'Search sections', 'swad-core' ),
				'all_items'         => __( 'All sections', 'swad-core' ),
				'parent_item'       => __( 'Parent section', 'swad-core' ),
				'parent_item_colon' => __( 'Parent section:', 'swad-core' ),
				'edit_item'         => __( 'Edit section', 'swad-core' ),
				'update_item'       => __( 'Update section', 'swad-core' ),
				'add_new_item'      => __( 'Add section', 'swad-core' ),
				'new_item_name'     => __( 'New section name', 'swad-core' ),
				'menu_name'         => __( 'Sections', 'swad-core' ),
				'not_found'         => __( 'No sections yet.', 'swad-core' ),
				'back_to_items'     => __( '← Back to sections', 'swad-core' ),
			),
			'public'            => true,
			'hierarchical'      => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array(
				'slug'         => 'menu-section',
				'with_front'   => false,
				'hierarchical' => false, // /menu-section/rice-biryani/ — flat URLs stay short.
			),
		)
	);

	register_taxonomy(
		'swad_diet',
		array( 'swad_dish' ),
		array(
			'labels'            => array(
				'name'          => _x( 'Dietary tags', 'taxonomy general name', 'swad-core' ),
				'singular_name' => _x( 'Dietary tag', 'taxonomy singular name', 'swad-core' ),
				'search_items'  => __( 'Search tags', 'swad-core' ),
				'all_items'     => __( 'All tags', 'swad-core' ),
				'edit_item'     => __( 'Edit tag', 'swad-core' ),
				'update_item'   => __( 'Update tag', 'swad-core' ),
				'add_new_item'  => __( 'Add tag', 'swad-core' ),
				'new_item_name' => __( 'New tag name', 'swad-core' ),
				'menu_name'     => __( 'Dietary tags', 'swad-core' ),
				'not_found'     => __( 'No tags yet.', 'swad-core' ),
			),
			'public'            => true,
			'hierarchical'      => false,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array(
				'slug'       => 'diet',
				'with_front' => false,
			),
		)
	);
}
add_action( 'init', 'swad_core_register_taxonomies', 9 );

/**
 * Seed the six sections a menu of this kind always has, but only on a site
 * that has never had sections. `term_exists()` is the guard: an activation
 * twice must not create "Starters-2".
 */
function swad_core_seed_sections(): void {
	$sections = array(
		'Starters'       => 'Bhorta, chops and small plates to begin with.',
		'Rice & Biryani' => 'Kacchi, tehari and plain rice.',
		'Curries'        => 'Slow-cooked mains, meat and fish.',
		'Breads'         => 'Naan, paratha and ruti from the tandoor.',
		'Desserts'       => 'Mishti to finish.',
		'Drinks'         => 'Borhani, lassi, tea and soft drinks.',
	);

	foreach ( $sections as $name => $description ) {
		if ( ! term_exists( $name, 'swad_menu_section' ) ) {
			wp_insert_term( $name, 'swad_menu_section', array( 'description' => $description ) );
		}
	}
}
add_action( 'swad_core_after_activation', 'swad_core_seed_sections' );

/**
 * Sections sort by name on the front end by default? No — by term_id, which is
 * the order they were created in, because that is the order the client authored.
 * This filter documents that choice instead of leaving it implicit.
 */
function swad_core_section_order( array $args, array $taxonomies ): array {
	if ( in_array( 'swad_menu_section', $taxonomies, true ) && empty( $args['orderby'] ) ) {
		$args['orderby'] = 'term_id';
		$args['order']   = 'ASC';
	}

	return $args;
}
add_filter( 'get_terms_args', 'swad_core_section_order', 10, 2 );
