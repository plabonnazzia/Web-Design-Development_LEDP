<?php
/**
 * The filter → WP_Query translation.
 *
 * Everything the search form sends is read here, validated, and turned into one
 * WP_Query argument array. One function, one place to audit.
 *
 * @package Basha_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Allowed sort keys and what they mean. */
function basha_core_sort_options(): array {
	return array(
		'newest'     => __( 'Newest first', 'basha-core' ),
		'price-asc'  => __( 'Price: low to high', 'basha-core' ),
		'price-desc' => __( 'Price: high to low', 'basha-core' ),
		'area-asc'   => __( 'Size: small to large', 'basha-core' ),
	);
}

/**
 * Read and sanitise the filter set from the query string.
 *
 * Never trusts $_GET: unknown areas are dropped, prices are clamped, an unknown
 * sort key falls back to 'newest'.
 *
 * @return array{area:string,type:string,purpose:string,min_price:int,max_price:int,beds:int,sort:string}
 */
function basha_core_read_filters(): array {
	// phpcs:disable WordPress.Security.NonceVerification -- read-only search.
	$area      = isset( $_GET['area'] ) ? sanitize_title( wp_unslash( $_GET['area'] ) ) : '';
	$type      = isset( $_GET['type'] ) ? sanitize_title( wp_unslash( $_GET['type'] ) ) : '';
	$purpose   = isset( $_GET['purpose'] ) ? sanitize_key( wp_unslash( $_GET['purpose'] ) ) : '';
	$min_price = isset( $_GET['min_price'] ) ? absint( wp_unslash( $_GET['min_price'] ) ) : 0;
	$max_price = isset( $_GET['max_price'] ) ? absint( wp_unslash( $_GET['max_price'] ) ) : 0;
	$beds      = isset( $_GET['beds'] ) ? absint( wp_unslash( $_GET['beds'] ) ) : 0;
	$sort      = isset( $_GET['sort'] ) ? sanitize_key( wp_unslash( $_GET['sort'] ) ) : 'newest';
	// phpcs:enable

	$filters = array(
		'area'      => basha_core_term_exists_slug( $area, 'basha_area' ) ? $area : '',
		'type'      => basha_core_term_exists_slug( $type, 'basha_type' ) ? $type : '',
		'purpose'   => in_array( $purpose, array( 'sale', 'rent' ), true ) ? $purpose : '',
		'min_price' => $min_price,
		'max_price' => $max_price,
		'beds'      => min( $beds, 20 ),
		'sort'      => array_key_exists( $sort, basha_core_sort_options() ) ? $sort : 'newest',
	);

	// A reversed range is a typo, not a request for zero results.
	if ( $filters['min_price'] > 0 && $filters['max_price'] > 0 && $filters['min_price'] > $filters['max_price'] ) {
		$swap                   = $filters['min_price'];
		$filters['min_price']   = $filters['max_price'];
		$filters['max_price']   = $swap;
		$filters['range_fixed'] = true;
	}

	return $filters;
}

/** Does a term with this slug exist in this taxonomy? */
function basha_core_term_exists_slug( string $slug, string $taxonomy ): bool {
	if ( '' === $slug ) {
		return false;
	}

	$term = get_term_by( 'slug', $slug, $taxonomy );

	return $term instanceof WP_Term;
}

/** True when at least one filter is doing something. */
function basha_core_filters_active( array $filters ): bool {
	foreach ( array( 'area', 'type', 'purpose' ) as $key ) {
		if ( '' !== ( $filters[ $key ] ?? '' ) ) {
			return true;
		}
	}

	foreach ( array( 'min_price', 'max_price', 'beds' ) as $key ) {
		if ( (int) ( $filters[ $key ] ?? 0 ) > 0 ) {
			return true;
		}
	}

	return false;
}

/**
 * Build WP_Query args from a filter set.
 *
 * @param array $filters Output of basha_core_read_filters().
 * @param array $extra   Overrides (posts_per_page, paged, post__in…).
 */
function basha_core_query_args( array $filters, array $extra = array() ): array {
	$args = array(
		'post_type'           => 'basha_property',
		'post_status'         => 'publish',
		'posts_per_page'      => 9,
		'ignore_sticky_posts' => true,
	);

	$tax_query = array();
	$meta      = array();

	if ( '' !== $filters['area'] ) {
		$tax_query[] = array(
			'taxonomy' => 'basha_area',
			'field'    => 'slug',
			'terms'    => $filters['area'],
		);
	}

	if ( '' !== $filters['type'] ) {
		$tax_query[] = array(
			'taxonomy' => 'basha_type',
			'field'    => 'slug',
			'terms'    => $filters['type'],
		);
	}

	if ( '' !== $filters['purpose'] ) {
		$meta[] = array(
			'key'   => '_basha_purpose',
			'value' => $filters['purpose'],
		);
	}

	// NUMERIC compare matters: without it SQLite compares "12000000" as text.
	if ( $filters['min_price'] > 0 ) {
		$meta[] = array(
			'key'     => '_basha_price',
			'value'   => (int) $filters['min_price'],
			'compare' => '>=',
			'type'    => 'NUMERIC',
		);
	}

	if ( $filters['max_price'] > 0 ) {
		$meta[] = array(
			'key'     => '_basha_price',
			'value'   => (int) $filters['max_price'],
			'compare' => '<=',
			'type'    => 'NUMERIC',
		);
	}

	if ( $filters['beds'] > 0 ) {
		$meta[] = array(
			'key'     => '_basha_beds',
			'value'   => (int) $filters['beds'],
			'compare' => '>=',
			'type'    => 'NUMERIC',
		);
	}

	if ( count( $tax_query ) > 1 ) {
		$tax_query['relation'] = 'AND';
	}

	if ( $meta ) {
		$args['meta_query'] = $meta; // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	if ( $tax_query ) {
		$args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	switch ( $filters['sort'] ) {
		case 'price-asc':
			$args['meta_key'] = '_basha_price'; // phpcs:ignore WordPress.DB.SlowDBQuery
			$args['orderby']  = array(
				'meta_value_num' => 'ASC',
				'title'          => 'ASC',
			);
			break;

		case 'price-desc':
			$args['meta_key'] = '_basha_price'; // phpcs:ignore WordPress.DB.SlowDBQuery
			$args['orderby']  = array(
				'meta_value_num' => 'DESC',
				'title'          => 'ASC',
			);
			break;

		case 'area-asc':
			$args['meta_key'] = '_basha_size'; // phpcs:ignore WordPress.DB.SlowDBQuery
			$args['orderby']  = array(
				'meta_value_num' => 'ASC',
				'title'          => 'ASC',
			);
			break;

		default:
			$args['orderby'] = array(
				'date'  => 'DESC',
				'title' => 'ASC',
			);
	}

	return array_merge( $args, $extra );
}

/**
 * The price range on the site, used to fill the min/max placeholders.
 *
 * @return array{min:int,max:int}
 */
function basha_core_price_bounds(): array {
	global $wpdb;

	$row = $wpdb->get_row(
		"SELECT MIN(CAST(pm.meta_value AS SIGNED)) AS min_price,
		        MAX(CAST(pm.meta_value AS SIGNED)) AS max_price
		 FROM {$wpdb->postmeta} pm
		 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
		 WHERE pm.meta_key = '_basha_price'
		   AND p.post_type = 'basha_property'
		   AND p.post_status = 'publish'"
	);

	return array(
		'min' => $row ? (int) $row->min_price : 0,
		'max' => $row ? (int) $row->max_price : 0,
	);
}

/** A filter set as a query string, for links that keep the other filters. */
function basha_core_filter_url( string $key, string $value, array $filters ): string {
	$args = array_filter(
		array(
			'area'      => $filters['area'],
			'type'      => $filters['type'],
			'purpose'   => $filters['purpose'],
			// phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it
			'min_price' => $filters['min_price'] ?: '',
			// phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it
			'max_price' => $filters['max_price'] ?: '',
			// phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it
			'beds'      => $filters['beds'] ?: '',
			'sort'      => 'newest' === $filters['sort'] ? '' : $filters['sort'],
		)
	);

	$args[ $key ] = $value;

	return add_query_arg( array_filter( $args ), get_post_type_archive_link( 'basha_property' ) );
}

/**
 * The archive's main query.
 *
 * Two jobs: nine per page (so the archive and [basha_listings] agree) and — the
 * part that matters — feed the query string into the main query. Without this the
 * filters only worked inside the shortcode, and /properties/?area=khulshi showed
 * every property: exactly the bug the test matrix caught.
 *
 * A taxonomy archive already has its own tax_query, so ours is merged with AND
 * rather than replacing it.
 */
function basha_core_filter_main_query( WP_Query $query ): void {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}

	$is_listing = $query->is_post_type_archive( 'basha_property' ) || $query->is_tax( array( 'basha_area', 'basha_type' ) );

	if ( ! $is_listing ) {
		return;
	}

	$query->set( 'posts_per_page', 9 );

	$filters = basha_core_read_filters();
	$args    = basha_core_query_args( $filters );

	if ( ! empty( $args['meta_query'] ) ) {
		$existing = $query->get( 'meta_query' );

		if ( is_array( $existing ) && $existing ) {
			$merged   = array( 'relation' => 'AND' );
			$merged[] = $existing;
			$merged[] = $args['meta_query'];
			$query->set( 'meta_query', $merged ); // phpcs:ignore WordPress.DB.SlowDBQuery
		} else {
			$query->set( 'meta_query', $args['meta_query'] ); // phpcs:ignore WordPress.DB.SlowDBQuery
		}
	}

	if ( ! empty( $args['tax_query'] ) ) {
		$existing = $query->get( 'tax_query' );

		if ( is_array( $existing ) && $existing ) {
			$merged   = array( 'relation' => 'AND' );
			$merged[] = $existing;
			foreach ( $args['tax_query'] as $clause ) {
				if ( is_array( $clause ) ) {
					$merged[] = $clause;
				}
			}
			$query->set( 'tax_query', $merged ); // phpcs:ignore WordPress.DB.SlowDBQuery
		} else {
			$query->set( 'tax_query', $args['tax_query'] ); // phpcs:ignore WordPress.DB.SlowDBQuery
		}
	}

	if ( 'newest' !== $filters['sort'] ) {
		if ( ! empty( $args['meta_key'] ) ) {
			$query->set( 'meta_key', $args['meta_key'] ); // phpcs:ignore WordPress.DB.SlowDBQuery
		}

		$query->set( 'orderby', $args['orderby'] );
	}
}
add_action( 'pre_get_posts', 'basha_core_filter_main_query' );
