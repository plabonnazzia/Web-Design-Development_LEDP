<?php
/**
 * Custom post type: the dish.
 *
 * A restaurant menu is content: a name, a description, a price, a section and
 * sometimes a photo. So it is a CPT, not a table — the client edits dishes in
 * the block editor, previews them, and can add as many as they like.
 *
 * Slugs are deliberately under /menu/ so the URL reads like the thing it is:
 * /menu/kacchi-biryani/
 *
 * @package SwadCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the dish CPT.
 *
 * Called on init, and also directly from the activation hook so the rewrite
 * rules exist the first time the plugin is switched on.
 */
function swad_core_register_cpt(): void {
	$labels = array(
		'name'                  => _x( 'Dishes', 'post type general name', 'swad-core' ),
		'singular_name'         => _x( 'Dish', 'post type singular name', 'swad-core' ),
		'menu_name'             => _x( 'Menu', 'admin menu', 'swad-core' ),
		'add_new'               => __( 'Add dish', 'swad-core' ),
		'add_new_item'          => __( 'Add new dish', 'swad-core' ),
		'edit_item'             => __( 'Edit dish', 'swad-core' ),
		'new_item'              => __( 'New dish', 'swad-core' ),
		'view_item'             => __( 'View dish', 'swad-core' ),
		'view_items'            => __( 'View menu', 'swad-core' ),
		'search_items'          => __( 'Search dishes', 'swad-core' ),
		'not_found'             => __( 'No dishes yet.', 'swad-core' ),
		'not_found_in_trash'    => __( 'No dishes in the bin.', 'swad-core' ),
		'all_items'             => __( 'All dishes', 'swad-core' ),
		'archives'              => __( 'Menu', 'swad-core' ),
		'featured_image'        => __( 'Dish photo', 'swad-core' ),
		'set_featured_image'    => __( 'Set dish photo', 'swad-core' ),
		'remove_featured_image' => __( 'Remove dish photo', 'swad-core' ),
	);

	$args = array(
		'labels'              => $labels,
		'public'              => true,
		'has_archive'         => 'menu',
		'rewrite'             => array(
			'slug'       => 'menu',
			'with_front' => false,
		),
		'menu_icon'           => 'dashicons-food',
		'menu_position'       => 20,
		'supports'            => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'page-attributes' ),
		'taxonomies'          => array( 'swad_menu_section' ),
		'show_in_rest'        => true,
		'rest_base'           => 'dishes',
		'capability_type'     => 'post',
		'hierarchical'        => false,
		'publicly_queryable'  => true,
		'exclude_from_search' => false,
	);

	register_post_type( 'swad_dish', $args );
}
add_action( 'init', 'swad_core_register_cpt' );

/**
 * Admin list columns: photo, price and section are what the client actually
 * scans for. Photo is a thumbnail, not a link, so the row stays clickable.
 */
function swad_core_dish_columns( array $columns ): array {
	$new = array();

	foreach ( $columns as $key => $label ) {
		if ( 'title' === $key ) {
			$new['swad_photo'] = __( 'Photo', 'swad-core' );
		}

		$new[ $key ] = $label;

		if ( 'title' === $key ) {
			$new['swad_price'] = __( 'Price', 'swad-core' );
		}
	}

	$new['swad_section'] = __( 'Section', 'swad-core' );

	return $new;
}
add_filter( 'manage_swad_dish_posts_columns', 'swad_core_dish_columns' );

/**
 * Fill those columns.
 */
function swad_core_dish_column_content( string $column, int $post_id ): void {
	switch ( $column ) {
		case 'swad_photo':
			if ( has_post_thumbnail( $post_id ) ) {
				echo get_the_post_thumbnail(
					$post_id,
					array( 48, 48 ),
					array(
						'style' => 'width:48px;height:48px;object-fit:cover;border-radius:4px;',
						'alt'   => '',
					)
				);
			} else {
				echo '<span aria-hidden="true">—</span>';
			}
			break;

		case 'swad_price':
			$price = (float) get_post_meta( $post_id, '_swad_price', true );
			echo $price > 0
				? esc_html( 'BDT ' . number_format_i18n( $price, 0 ) )
				: '<span aria-hidden="true">—</span>';
			break;

		case 'swad_section':
			$terms = get_the_terms( $post_id, 'swad_menu_section' );

			if ( is_array( $terms ) && $terms ) {
				echo esc_html( implode( ', ', wp_list_pluck( $terms, 'name' ) ) );
			} else {
				echo '<span aria-hidden="true">—</span>';
			}
			break;
	}
}
add_action( 'manage_swad_dish_posts_custom_column', 'swad_core_dish_column_content', 10, 2 );

/**
 * Sort the dish admin list by menu order when nothing else is requested —
 * the same order the front end uses, so the client sees what the guest sees.
 */
function swad_core_dish_admin_order( WP_Query $query ): void {
	if ( ! is_admin() || ! $query->is_main_query() ) {
		return;
	}

	if ( 'swad_dish' !== $query->get( 'post_type' ) ) {
		return;
	}

	if ( ! $query->get( 'orderby' ) ) {
		$query->set( 'orderby', 'menu_order title' );
		$query->set( 'order', 'ASC' );
	}
}
add_action( 'pre_get_posts', 'swad_core_dish_admin_order' );
