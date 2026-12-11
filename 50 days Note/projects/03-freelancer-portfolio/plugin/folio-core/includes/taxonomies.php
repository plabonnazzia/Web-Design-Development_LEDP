<?php
/**
 * Taxonomy: skills.
 *
 * Flat, because a project can be "WordPress" and "Accessibility" and "PHP" at
 * the same time and none of those is the parent of another. It is also the axis
 * the work grid filters on, so it is the one taxonomy that must be flat.
 *
 * @package FolioCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the skill taxonomy. */
function folio_core_register_taxonomies(): void {
	register_taxonomy(
		'folio_skill',
		array( 'folio_project' ),
		array(
			'labels'            => array(
				'name'          => _x( 'Skills', 'taxonomy general name', 'folio-core' ),
				'singular_name' => _x( 'Skill', 'taxonomy singular name', 'folio-core' ),
				'search_items'  => __( 'Search skills', 'folio-core' ),
				'all_items'     => __( 'All skills', 'folio-core' ),
				'edit_item'     => __( 'Edit skill', 'folio-core' ),
				'update_item'   => __( 'Update skill', 'folio-core' ),
				'add_new_item'  => __( 'Add skill', 'folio-core' ),
				'new_item_name' => __( 'New skill name', 'folio-core' ),
				'menu_name'     => __( 'Skills', 'folio-core' ),
				'not_found'     => __( 'No skills yet.', 'folio-core' ),
				'back_to_items' => __( '← Back to skills', 'folio-core' ),
			),
			'public'            => true,
			'hierarchical'      => false,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array(
				'slug'       => 'skill',
				'with_front' => false,
			),
		)
	);
}
add_action( 'init', 'folio_core_register_taxonomies', 9 );

/**
 * Seed the six skills a WordPress freelancer's portfolio almost always has.
 * Guarded with term_exists() so activating twice cannot create "-2" duplicates.
 */
function folio_core_seed_skills(): void {
	$skills = array(
		'WordPress'     => 'Themes, plugins and custom post types.',
		'PHP'           => 'Server-side code, hooks and the database layer.',
		'CSS'           => 'Layout, design tokens and responsive work.',
		'JavaScript'    => 'Progressive enhancement, no jQuery where avoidable.',
		'Accessibility' => 'Keyboard paths, contrast and screen-reader output.',
		'Performance'   => 'Query counts, asset weight and Core Web Vitals.',
	);

	foreach ( $skills as $name => $description ) {
		if ( ! term_exists( $name, 'folio_skill' ) ) {
			wp_insert_term(
				$name,
				'folio_skill',
				array(
					'description' => $description,
					'slug'        => sanitize_title( $name ),
				)
			);
		}
	}
}
add_action( 'folio_core_after_activation', 'folio_core_seed_skills' );
