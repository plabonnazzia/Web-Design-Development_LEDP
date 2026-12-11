<?php
/**
 * Post types and taxonomies.
 *
 * Two post types, and they are deliberately different shapes:
 *   - ghuraghuri_package  public, routed, owns a page.
 *   - ghuraghuri_booking  private, never routed, lives in the admin.
 *
 * @package Ghuraghuri_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the two post types. */
function ghuraghuri_register_post_types(): void {
	register_post_type(
		'ghuraghuri_package',
		array(
			'labels'        => array(
				'name'          => __( 'Tours', 'ghuraghuri-core' ),
				'singular_name' => __( 'Tour', 'ghuraghuri-core' ),
				'add_new'       => __( 'Add tour', 'ghuraghuri-core' ),
				'add_new_item'  => __( 'Add a tour', 'ghuraghuri-core' ),
				'edit_item'     => __( 'Edit tour', 'ghuraghuri-core' ),
				'new_item'      => __( 'New tour', 'ghuraghuri-core' ),
				'view_item'     => __( 'View tour', 'ghuraghuri-core' ),
				'search_items'  => __( 'Search tours', 'ghuraghuri-core' ),
				'not_found'     => __( 'No tours yet.', 'ghuraghuri-core' ),
				'all_items'     => __( 'All tours', 'ghuraghuri-core' ),
				'menu_name'     => __( 'Tours', 'ghuraghuri-core' ),
			),
			'public'        => true,
			'has_archive'   => 'tours',
			'rewrite'       => array(
				'slug'       => 'tour',
				'with_front' => false,
			),
			'menu_icon'     => 'dashicons-airplane',
			'menu_position' => 21,
			'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
			'taxonomies'    => array( 'ghuraghuri_region', 'ghuraghuri_style' ),
			'show_in_rest'  => true,
			'rest_base'     => 'tours',
		)
	);

	register_post_type(
		'ghuraghuri_booking',
		array(
			'labels'              => array(
				'name'          => __( 'Bookings', 'ghuraghuri-core' ),
				'singular_name' => __( 'Booking', 'ghuraghuri-core' ),
				'edit_item'     => __( 'Booking', 'ghuraghuri-core' ),
				'not_found'     => __( 'No bookings yet.', 'ghuraghuri-core' ),
				'menu_name'     => __( 'Bookings', 'ghuraghuri-core' ),
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => 'edit.php?post_type=ghuraghuri_package',
			'show_in_rest'        => false,
			'has_archive'         => false,
			'rewrite'             => false,
			'query_var'           => false,
			'supports'            => array( 'title' ),
			'capability_type'     => 'post',
			'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'        => true,
		)
	);
}
add_action( 'init', 'ghuraghuri_register_post_types' );

/** Register the two taxonomies. */
function ghuraghuri_register_taxonomies(): void {
	register_taxonomy(
		'ghuraghuri_region',
		'ghuraghuri_package',
		array(
			'labels'            => array(
				'name'          => __( 'Regions', 'ghuraghuri-core' ),
				'singular_name' => __( 'Region', 'ghuraghuri-core' ),
				'add_new_item'  => __( 'Add a region', 'ghuraghuri-core' ),
				'search_items'  => __( 'Search regions', 'ghuraghuri-core' ),
			),
			'public'            => true,
			'hierarchical'      => true,
			'show_admin_column' => true,
			'rewrite'           => array(
				'slug'       => 'region',
				'with_front' => false,
			),
			'show_in_rest'      => true,
		)
	);

	register_taxonomy(
		'ghuraghuri_style',
		'ghuraghuri_package',
		array(
			'labels'            => array(
				'name'          => __( 'Trip styles', 'ghuraghuri-core' ),
				'singular_name' => __( 'Trip style', 'ghuraghuri-core' ),
				'add_new_item'  => __( 'Add a trip style', 'ghuraghuri-core' ),
				'search_items'  => __( 'Search trip styles', 'ghuraghuri-core' ),
			),
			'public'            => true,
			'hierarchical'      => false,
			'show_admin_column' => true,
			'rewrite'           => array(
				'slug'       => 'trip-style',
				'with_front' => false,
			),
			'show_in_rest'      => true,
		)
	);
}
add_action( 'init', 'ghuraghuri_register_taxonomies' );

/** The regions and styles the demo ships with. */
function ghuraghuri_seed_terms(): void {
	$terms = array(
		'ghuraghuri_region' => array(
			'sundarbans'  => __( 'Sundarbans', 'ghuraghuri-core' ),
			'hill-tracts' => __( 'Hill Tracts', 'ghuraghuri-core' ),
			'coastal'     => __( "Cox's Bazar & St Martin", 'ghuraghuri-core' ),
			'haor'        => __( 'Haor & Wetlands', 'ghuraghuri-core' ),
			'tea-country' => __( 'Sylhet Tea Country', 'ghuraghuri-core' ),
		),
		'ghuraghuri_style'  => array(
			'wildlife'    => __( 'Wildlife', 'ghuraghuri-core' ),
			'trek'        => __( 'Trek', 'ghuraghuri-core' ),
			'cruise'      => __( 'Cruise', 'ghuraghuri-core' ),
			'culture'     => __( 'Culture', 'ghuraghuri-core' ),
			'photography' => __( 'Photography', 'ghuraghuri-core' ),
		),
	);

	foreach ( $terms as $taxonomy => $set ) {
		foreach ( $set as $slug => $name ) {
			if ( ! term_exists( $slug, $taxonomy ) ) {
				wp_insert_term( $name, $taxonomy, array( 'slug' => $slug ) );
			}
		}
	}
}

/** Regions, as term objects, in menu order. */
function ghuraghuri_regions(): array {
	$terms = get_terms(
		array(
			'taxonomy'   => 'ghuraghuri_region',
			'hide_empty' => false,
		)
	);

	return is_wp_error( $terms ) ? array() : $terms;
}

/** Trip styles, as term objects. */
function ghuraghuri_styles(): array {
	$terms = get_terms(
		array(
			'taxonomy'   => 'ghuraghuri_style',
			'hide_empty' => false,
		)
	);

	return is_wp_error( $terms ) ? array() : $terms;
}

/** How long a trip runs, as a filter chip rather than a taxonomy. */
function ghuraghuri_duration_bands(): array {
	return array(
		'short'  => __( '2–3 days', 'ghuraghuri-core' ),
		'medium' => __( '4–6 days', 'ghuraghuri-core' ),
		'long'   => __( '7 days or more', 'ghuraghuri-core' ),
	);
}

/** Which band a number of days falls in, or '' for a day trip. */
function ghuraghuri_duration_band( int $days ): string {
	if ( $days <= 0 ) {
		return '';
	}

	if ( $days <= 3 ) {
		return 'short';
	}

	return $days <= 6 ? 'medium' : 'long';
}

/**
 * Booking states, stored as post_status.
 *
 * The two non-core ones have to be REGISTERED, not just written. A post with an
 * unregistered status is stored happily and then invisible to every WP_Query
 * that asks for it — the bookings screen was empty for exactly that reason
 * until this function existed.
 */
function ghuraghuri_register_statuses(): void {
	register_post_status(
		'ghuraghuri_confirmed',
		array(
			'label'                     => _x( 'Confirmed', 'booking status', 'ghuraghuri-core' ),
			'public'                    => false,
			'internal'                  => true,
			'private'                   => true,
			'exclude_from_search'       => true,
			'show_in_admin_all_list'    => true,
			'show_in_admin_status_list' => true,
			'label_count'               => _n_noop( 'Confirmed <span class="count">(%s)</span>', 'Confirmed <span class="count">(%s)</span>', 'ghuraghuri-core' ), // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment -- a single placeholder, the count.
		)
	);

	register_post_status(
		'ghuraghuri_cancelled',
		array(
			'label'                     => _x( 'Cancelled', 'booking status', 'ghuraghuri-core' ),
			'public'                    => false,
			'internal'                  => true,
			'private'                   => true,
			'exclude_from_search'       => true,
			'show_in_admin_all_list'    => true,
			'show_in_admin_status_list' => true,
			'label_count'               => _n_noop( 'Cancelled <span class="count">(%s)</span>', 'Cancelled <span class="count">(%s)</span>', 'ghuraghuri-core' ), // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment -- a single placeholder, the count.
		)
	);
}
add_action( 'init', 'ghuraghuri_register_statuses', 5 );

/** Booking states, as stored. */
function ghuraghuri_booking_states(): array {
	return array(
		'pending'              => __( 'Pending', 'ghuraghuri-core' ),
		'ghuraghuri_confirmed' => __( 'Confirmed', 'ghuraghuri-core' ),
		'ghuraghuri_cancelled' => __( 'Cancelled', 'ghuraghuri-core' ),
	);
}
