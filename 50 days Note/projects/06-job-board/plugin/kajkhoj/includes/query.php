<?php
/**
 * Filters → WP_Query, for the archive and for the shortcode, from one function.
 *
 * @package Kajkhoj
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Sort keys the board offers. */
function kajkhoj_sort_options(): array {
	return array(
		'newest'  => __( 'Newest first', 'kajkhoj' ),
		'closing' => __( 'Closing soonest', 'kajkhoj' ),
		'salary'  => __( 'Highest salary', 'kajkhoj' ),
	);
}

/**
 * Read the filter set from the query string. Never trusts $_GET.
 *
 * @return array{category:string,location:string,type:string,min_salary:int,keyword:string,sort:string}
 */
function kajkhoj_read_filters(): array {
	// phpcs:disable WordPress.Security.NonceVerification -- read-only search.
	$category   = isset( $_GET['category'] ) ? sanitize_title( wp_unslash( $_GET['category'] ) ) : '';
	$location   = isset( $_GET['location'] ) ? sanitize_title( wp_unslash( $_GET['location'] ) ) : '';
	$type       = isset( $_GET['type'] ) ? sanitize_title( wp_unslash( $_GET['type'] ) ) : '';
	$min_salary = isset( $_GET['min_salary'] ) ? absint( wp_unslash( $_GET['min_salary'] ) ) : 0;
	$keyword    = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
	$sort       = isset( $_GET['sort'] ) ? sanitize_key( wp_unslash( $_GET['sort'] ) ) : 'newest';
	// phpcs:enable

	$keyword = mb_substr( $keyword, 0, 60 );

	return array(
		'category'   => kajkhoj_term_exists_slug( $category, 'kajkhoj_category' ) ? $category : '',
		'location'   => kajkhoj_term_exists_slug( $location, 'kajkhoj_location' ) ? $location : '',
		'type'       => kajkhoj_term_exists_slug( $type, 'kajkhoj_type' ) ? $type : '',
		'min_salary' => min( $min_salary, 10000000 ),
		'keyword'    => $keyword,
		'sort'       => array_key_exists( $sort, kajkhoj_sort_options() ) ? $sort : 'newest',
	);
}

/** Does a term exist in a taxonomy? */
function kajkhoj_term_exists_slug( string $slug, string $taxonomy ): bool {
	if ( '' === $slug ) {
		return false;
	}

	return get_term_by( 'slug', $slug, $taxonomy ) instanceof WP_Term;
}

/** Any filter in play? */
function kajkhoj_filters_active( array $filters ): bool {
	foreach ( array( 'category', 'location', 'type', 'keyword' ) as $key ) {
		if ( '' !== ( $filters[ $key ] ?? '' ) ) {
			return true;
		}
	}

	return (int) ( $filters['min_salary'] ?? 0 ) > 0;
}

/**
 * WP_Query args for a filter set.
 *
 * @param array $filters From kajkhoj_read_filters().
 * @param array $extra   Overrides.
 */
function kajkhoj_query_args( array $filters, array $extra = array() ): array {
	$args = array(
		'post_type'           => 'kajkhoj_job',
		'post_status'         => 'publish',
		'posts_per_page'      => 10,
		'ignore_sticky_posts' => true,
	);

	$tax_query = array();
	$meta      = array();

	foreach ( array(
		'category' => 'kajkhoj_category',
		'location' => 'kajkhoj_location',
		'type'     => 'kajkhoj_type',
	) as $key => $taxonomy ) {
		if ( '' !== $filters[ $key ] ) {
			$tax_query[] = array(
				'taxonomy' => $taxonomy,
				'field'    => 'slug',
				'terms'    => $filters[ $key ],
			);
		}
	}

	// Expiry is decided by the closing date, not by whether the cron has run yet.
	// A job whose deadline passed is off the board on the next request even if
	// its status is still "publish"; a job with no deadline never expires.
	$meta[] = array(
		'relation' => 'OR',
		array(
			'key'     => '_kajkhoj_deadline',
			'compare' => 'NOT EXISTS',
		),
		array(
			'key'     => '_kajkhoj_deadline',
			'value'   => current_time( 'Y-m-d' ),
			'compare' => '>=',
			'type'    => 'DATE',
		),
	);

	// "At least this much": the range's top end has to reach the number.
	if ( $filters['min_salary'] > 0 ) {
		$meta[] = array(
			'relation' => 'OR',
			array(
				'key'     => '_kajkhoj_salary_max',
				'value'   => (int) $filters['min_salary'],
				'compare' => '>=',
				'type'    => 'NUMERIC',
			),
			array(
				'key'     => '_kajkhoj_salary_max',
				'value'   => '',
				'compare' => '=',
			),
		);
	}

	if ( '' !== $filters['keyword'] ) {
		$args['s'] = $filters['keyword'];
	}

	if ( $meta ) {
		// Explicit AND: the expiry clause is itself an OR, so the default has to
		// be spelled out rather than inferred.
		$args['meta_query'] = array_merge( array( 'relation' => 'AND' ), $meta ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	if ( $tax_query ) {
		$args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	switch ( $filters['sort'] ) {
		case 'closing':
			$args['meta_key'] = '_kajkhoj_deadline'; // phpcs:ignore WordPress.DB.SlowDBQuery
			$args['orderby']  = array(
				'meta_value' => 'ASC',
				'title'      => 'ASC',
			);
			break;

		case 'salary':
			$args['meta_key'] = '_kajkhoj_salary_max'; // phpcs:ignore WordPress.DB.SlowDBQuery
			$args['orderby']  = array(
				'meta_value_num' => 'DESC',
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
 * The archive's main query: page size and the filters.
 *
 * Written this way from the start because project 05 shipped without it and every
 * filter silently did nothing on the archive.
 */
function kajkhoj_filter_main_query( WP_Query $query ): void {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}

	$is_board = $query->is_post_type_archive( 'kajkhoj_job' ) || $query->is_tax( array( 'kajkhoj_category', 'kajkhoj_location', 'kajkhoj_type' ) );

	if ( ! $is_board ) {
		return;
	}

	$query->set( 'posts_per_page', 10 );

	$filters = kajkhoj_read_filters();
	$args    = kajkhoj_query_args( $filters );

	foreach ( array( 'meta_query', 'tax_query' ) as $key ) {
		if ( empty( $args[ $key ] ) ) {
			continue;
		}

		$existing = $query->get( $key );

		if ( is_array( $existing ) && $existing ) {
			$merged   = array( 'relation' => 'AND' );
			$merged[] = $existing;

			// Add clause by clause. The top-level relation is rebuilt as AND; the
			// nested sets (expiry OR, salary OR) travel inside their own clause.
			foreach ( $args[ $key ] as $clause_key => $part ) {
				if ( 'relation' === $clause_key ) {
					continue;
				}

				$merged[] = $part;
			}

			$query->set( $key, $merged );
		} else {
			$query->set( $key, $args[ $key ] );
		}
	}

	if ( '' !== $filters['keyword'] ) {
		$query->set( 's', $filters['keyword'] );
	}

	if ( 'newest' !== $filters['sort'] && ! empty( $args['meta_key'] ) ) {
		$query->set( 'meta_key', $args['meta_key'] );
		$query->set( 'orderby', $args['orderby'] );
	}
}
add_action( 'pre_get_posts', 'kajkhoj_filter_main_query' );

/** A filter set as a query string, so links keep the other filters. */
function kajkhoj_filter_url( array $filters, string $key, string $value ): string {
	$args = array_filter(
		array(
			'category'   => $filters['category'],
			'location'   => $filters['location'],
			'type'       => $filters['type'],
			// phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it
			'min_salary' => $filters['min_salary'] ?: '',
			'q'          => $filters['keyword'],
			'sort'       => 'newest' === $filters['sort'] ? '' : $filters['sort'],
		)
	);

	if ( '' === $value ) {
		unset( $args[ $key ] );
	} else {
		$args[ $key ] = $value;
	}

	$base = get_post_type_archive_link( 'kajkhoj_job' );

	return add_query_arg( $args, $base ? $base : home_url( '/jobs/' ) );
}
