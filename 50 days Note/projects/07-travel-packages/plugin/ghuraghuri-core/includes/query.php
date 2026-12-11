<?php
/**
 * Filters → WP_Query, for the archive and the shortcode.
 *
 * The interesting one is `month`: departures live in a text field in canonical
 * form, so "departs in January 2027" is a LIKE on that field. It is not how you
 * would model a departure table you had to query by seat count at scale, and
 * the README says so — but for one tour operator with a few dozen dates it is
 * exact, index-free and honest.
 *
 * @package Ghuraghuri_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Sort keys. */
function ghuraghuri_sort_options(): array {
	return array(
		'newest'   => __( 'Newest', 'ghuraghuri-core' ),
		'soonest'  => __( 'Departs soonest', 'ghuraghuri-core' ),
		'price'    => __( 'Price: low to high', 'ghuraghuri-core' ),
		'price-hi' => __( 'Price: high to low', 'ghuraghuri-core' ),
		'shortest' => __( 'Shortest trip', 'ghuraghuri-core' ),
	);
}

/**
 * Read the filters out of the query string.
 *
 * @return array{region:string,style:string,duration:string,month:string,max_price:int,keyword:string,sort:string}
 */
function ghuraghuri_read_filters(): array {
	// phpcs:disable WordPress.Security.NonceVerification -- read-only search.
	$region    = isset( $_GET['region'] ) ? sanitize_title( wp_unslash( $_GET['region'] ) ) : '';
	$style     = isset( $_GET['style'] ) ? sanitize_title( wp_unslash( $_GET['style'] ) ) : '';
	$duration  = isset( $_GET['duration'] ) ? sanitize_key( wp_unslash( $_GET['duration'] ) ) : '';
	$month     = isset( $_GET['month'] ) ? sanitize_text_field( wp_unslash( $_GET['month'] ) ) : '';
	$max_price = isset( $_GET['max_price'] ) ? max( 0, (int) wp_unslash( $_GET['max_price'] ) ) : 0;
	$keyword   = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
	$sort      = isset( $_GET['sort'] ) ? sanitize_key( wp_unslash( $_GET['sort'] ) ) : 'newest';
	// phpcs:enable

	if ( ! preg_match( '/^\d{4}-\d{2}$/', $month ) ) {
		$month = '';
	}

	if ( ! array_key_exists( $duration, ghuraghuri_duration_bands() ) ) {
		$duration = '';
	}

	return array(
		'region'    => ghuraghuri_slug_exists( $region, 'ghuraghuri_region' ) ? $region : '',
		'style'     => ghuraghuri_slug_exists( $style, 'ghuraghuri_style' ) ? $style : '',
		'duration'  => $duration,
		'month'     => $month,
		'max_price' => min( $max_price, 2000000 ),
		'keyword'   => mb_substr( $keyword, 0, 60 ),
		'sort'      => array_key_exists( $sort, ghuraghuri_sort_options() ) ? $sort : 'newest',
	);
}

/** Does a term exist? */
function ghuraghuri_slug_exists( string $slug, string $taxonomy ): bool {
	if ( '' === $slug ) {
		return false;
	}

	return get_term_by( 'slug', $slug, $taxonomy ) instanceof WP_Term;
}

/** Is any filter set? */
function ghuraghuri_filters_active( array $filters ): bool {
	foreach ( array( 'region', 'style', 'duration', 'month', 'keyword' ) as $key ) {
		if ( '' !== ( $filters[ $key ] ?? '' ) ) {
			return true;
		}
	}

	return (int) ( $filters['max_price'] ?? 0 ) > 0;
}

/** Days → BETWEEN bounds for a duration band. */
function ghuraghuri_duration_bounds( string $band ): ?array {
	switch ( $band ) {
		case 'short':
			return array( 1, 3 );
		case 'medium':
			return array( 4, 6 );
		case 'long':
			return array( 7, 21 );
	}

	return null;
}

/**
 * WP_Query args for a filter set.
 *
 * @param array $filters From ghuraghuri_read_filters().
 * @param array $extra   Overrides.
 */
function ghuraghuri_query_args( array $filters, array $extra = array() ): array {
	$args = array(
		'post_type'           => 'ghuraghuri_package',
		'post_status'         => 'publish',
		'posts_per_page'      => 9,
		'ignore_sticky_posts' => true,
	);

	$tax_query = array();
	$meta      = array();

	if ( '' !== $filters['region'] ) {
		$tax_query[] = array(
			'taxonomy' => 'ghuraghuri_region',
			'field'    => 'slug',
			'terms'    => $filters['region'],
		);
	}

	if ( '' !== $filters['style'] ) {
		$tax_query[] = array(
			'taxonomy' => 'ghuraghuri_style',
			'field'    => 'slug',
			'terms'    => $filters['style'],
		);
	}

	$bounds = ghuraghuri_duration_bounds( $filters['duration'] );

	if ( $bounds ) {
		$meta[] = array(
			'key'     => '_ghuraghuri_days',
			'value'   => $bounds,
			'compare' => 'BETWEEN',
			'type'    => 'NUMERIC',
		);
	}

	if ( $filters['max_price'] > 0 ) {
		$meta[] = array(
			'key'     => '_ghuraghuri_base_price',
			'value'   => (int) $filters['max_price'],
			'compare' => '<=',
			'type'    => 'NUMERIC',
		);
	}

	if ( '' !== $filters['month'] ) {
		$meta[] = array(
			'key'     => '_ghuraghuri_departures',
			'value'   => $filters['month'],
			'compare' => 'LIKE',
		);
	}

	if ( '' !== $filters['keyword'] ) {
		$args['s'] = $filters['keyword'];
	}

	if ( $meta ) {
		$args['meta_query'] = array_merge( array( 'relation' => 'AND' ), $meta ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	if ( $tax_query ) {
		$args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	switch ( $filters['sort'] ) {
		case 'soonest':
			// The calendar is stored sorted and starts with the next date, so a
			// lexical sort on the field is a chronological sort on the trip.
			// A tour with an empty calendar must not win that sort by being empty.
			$args['meta_key'] = '_ghuraghuri_departures'; // phpcs:ignore WordPress.DB.SlowDBQuery
			$args['orderby']  = array(
				'meta_value' => 'ASC',
				'title'      => 'ASC',
			);

			$meta_query = isset( $args['meta_query'] ) && is_array( $args['meta_query'] )
				? $args['meta_query']
				: array( 'relation' => 'AND' );

			$meta_query[] = array(
				'key'     => '_ghuraghuri_departures',
				'value'   => '',
				'compare' => '!=',
			);

			$args['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery
			break;

		case 'price':
		case 'price-hi':
			$args['meta_key'] = '_ghuraghuri_base_price'; // phpcs:ignore WordPress.DB.SlowDBQuery
			$args['orderby']  = array(
				'meta_value_num' => 'price' === $filters['sort'] ? 'ASC' : 'DESC',
				'title'          => 'ASC',
			);
			break;

		case 'shortest':
			$args['meta_key'] = '_ghuraghuri_days'; // phpcs:ignore WordPress.DB.SlowDBQuery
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

/** The archive's main query: page size plus the filters. */
function ghuraghuri_filter_main_query( WP_Query $query ): void {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}

	$is_tours = $query->is_post_type_archive( 'ghuraghuri_package' ) || $query->is_tax( array( 'ghuraghuri_region', 'ghuraghuri_style' ) );

	if ( ! $is_tours ) {
		return;
	}

	$query->set( 'posts_per_page', 9 );

	$filters = ghuraghuri_read_filters();
	$args    = ghuraghuri_query_args( $filters );

	// The keyword belongs to the main query too — without this the archive's
	// search box filters nothing, which is exactly the bug project 05 shipped.
	if ( '' !== $filters['keyword'] ) {
		$query->set( 's', $filters['keyword'] );
	}

	foreach ( array( 'meta_query', 'tax_query' ) as $key ) {
		if ( empty( $args[ $key ] ) ) {
			continue;
		}

		$existing = $query->get( $key );

		if ( ! is_array( $existing ) || ! $existing ) {
			$query->set( $key, $args[ $key ] );
			continue;
		}

		$merged   = array( 'relation' => 'AND' );
		$merged[] = $existing;

		foreach ( $args[ $key ] as $clause_key => $clause ) {
			if ( 'relation' === $clause_key ) {
				continue;
			}

			$merged[] = $clause;
		}

		$query->set( $key, $merged );
	}

	if ( '' !== $filters['sort'] && 'newest' !== $filters['sort'] ) {
		$query->set( 'meta_key', $args['meta_key'] ?? '' );
		$query->set( 'orderby', $args['orderby'] );
	}
}
add_action( 'pre_get_posts', 'ghuraghuri_filter_main_query' );

/** Keep the chosen filters when building a link. */
function ghuraghuri_filter_url( array $overrides = array() ): string {
	$base    = get_post_type_archive_link( 'ghuraghuri_package' );
	$filters = ghuraghuri_read_filters();

	$args = array();

	foreach ( $filters as $key => $value ) {
		if ( '' === $value || 0 === $value || 'newest' === $value ) {
			continue;
		}

		$args[ $key ] = $value;
	}

	$args = array_merge( $args, $overrides );

	foreach ( $args as $key => $value ) {
		if ( '' === $value || 0 === $value ) {
			unset( $args[ $key ] );
		}
	}

	return add_query_arg( $args, $base ? $base : home_url( '/tours/' ) );
}
