<?php
/**
 * The public read-only endpoint.
 *
 * Two routes, both GET, both cacheable:
 *   /wp-json/ghuraghuri/v1/quote    one quote, as integers
 *   /wp-json/ghuraghuri/v1/tours    the tour list the board would show
 *
 * Nothing here writes. The booking form does not use REST to book: a POST that
 * changes state belongs behind a nonce and admin-post.php, and pretending
 * otherwise is how JSON endpoints end up with no CSRF protection.
 *
 * The cache is a transient keyed by the request arguments plus a version
 * counter. Any package save bumps the counter, which invalidates every cached
 * answer at once — cheap, and correct enough for a site whose prices change
 * when a human edits a post.
 *
 * @package Ghuraghuri_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const GHURAGHURI_CACHE_TTL = 300;

/** Register the routes. */
function ghuraghuri_register_rest_routes(): void {
	register_rest_route(
		'ghuraghuri/v1',
		'/quote',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'ghuraghuri_rest_quote',
			'permission_callback' => '__return_true',
			'args'                => array(
				'package'  => array(
					'required'          => true,
					'sanitize_callback' => 'sanitize_text_field',
				),
				'date'     => array(
					'required'          => true,
					'sanitize_callback' => 'sanitize_text_field',
				),
				'adults'   => array(
					'default'           => 2,
					'sanitize_callback' => 'absint',
				),
				'children' => array(
					'default'           => 0,
					'sanitize_callback' => 'absint',
				),
				'infants'  => array(
					'default'           => 0,
					'sanitize_callback' => 'absint',
				),
				'singles'  => array(
					'default'           => 0,
					'sanitize_callback' => 'absint',
				),
				'extras'   => array(
					'default'           => array(),
					'sanitize_callback' => 'ghuraghuri_rest_extras',
				),
			),
		)
	);

	register_rest_route(
		'ghuraghuri/v1',
		'/tours',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'ghuraghuri_rest_tours',
			'permission_callback' => '__return_true',
			'args'                => array(
				'region' => array(
					'sanitize_callback' => 'sanitize_title',
				),
				'style'  => array(
					'sanitize_callback' => 'sanitize_title',
				),
				'limit'  => array(
					'default'           => 20,
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'ghuraghuri_register_rest_routes' );

/** Extras arrive as extras[]=a&extras[]=b or as a comma string. */
function ghuraghuri_rest_extras( $value ): array {
	$out  = array();
	$list = is_array( $value ) ? $value : explode( ',', (string) $value );

	foreach ( $list as $item ) {
		$key = sanitize_key( (string) $item );

		if ( '' !== $key && isset( ghuraghuri_extras_catalog()[ $key ] ) ) {
			$out[] = $key;
		}
	}

	return array_values( array_unique( $out ) );
}

/** Resolve a package by id or slug. */
function ghuraghuri_rest_package( string $key ): ?WP_Post {
	$post = is_numeric( $key )
		? get_post( (int) $key )
		: get_page_by_path( sanitize_title( $key ), OBJECT, 'ghuraghuri_package' );

	if ( ! $post || 'ghuraghuri_package' !== $post->post_type || 'publish' !== $post->post_status ) {
		return null;
	}

	return $post;
}

/** Bump this to invalidate every cached REST answer. */
function ghuraghuri_cache_version(): int {
	return (int) get_option( 'ghuraghuri_cache_version', 1 );
}

/** A cache key for a normalised request. */
function ghuraghuri_cache_key( string $route, array $parts ): string {
	ksort( $parts );

	return 'ghuraghuri_' . $route . '_' . md5( wp_json_encode( $parts ) . '|' . ghuraghuri_cache_version() );
}

/** GET /quote */
function ghuraghuri_rest_quote( WP_REST_Request $request ): WP_REST_Response {
	$package = ghuraghuri_rest_package( (string) $request['package'] );

	if ( ! $package ) {
		return new WP_REST_Response(
			array(
				'ok'     => false,
				'errors' => array( 'package' => __( 'No such tour.', 'ghuraghuri-core' ) ),
			),
			404
		);
	}

	$args = array(
		'package_id' => $package->ID,
		'date'       => (string) $request['date'],
		'adults'     => (int) $request['adults'],
		'children'   => (int) $request['children'],
		'infants'    => (int) $request['infants'],
		'singles'    => (int) $request['singles'],
		'extras'     => ghuraghuri_rest_extras( $request['extras'] ),
	);

	$key    = ghuraghuri_cache_key( 'quote', $args );
	$cached = get_transient( $key );

	if ( is_array( $cached ) ) {
		$response = new WP_REST_Response( $cached, $cached['ok'] ? 200 : 422 );
		$response->header( 'X-Ghuraghuri-Cache', 'hit' );

		return $response;
	}

	$quote = ghuraghuri_quote( $args );

	$payload = array(
		'ok'           => (bool) $quote['ok'],
		'errors'       => $quote['errors'],
		'tour'         => array(
			'id'    => $package->ID,
			'title' => get_the_title( $package ),
			'slug'  => $package->post_name,
		),
		'date'         => $quote['date'],
		'season'       => $quote['season'],
		'travellers'   => array(
			'adults'   => $quote['adults'],
			'children' => $quote['children'],
			'infants'  => $quote['infants'],
			'paying'   => $quote['paying'],
			'total'    => $quote['travellers'],
		),
		'unit'         => $quote['unit'],
		'child_unit'   => $quote['child_unit'],
		'discount'     => $quote['discount'],
		'extras'       => $quote['extras'],
		'extras_total' => $quote['extras_total'],
		'subtotal'     => $quote['subtotal'],
		'deposit_pct'  => $quote['deposit_pct'],
		'deposit'      => $quote['deposit'],
		'balance'      => $quote['balance'],
		'seats_left'   => $quote['seats_left'],
		'money'        => array(
			'unit'     => ghuraghuri_money( $quote['unit'] ),
			'subtotal' => ghuraghuri_money( $quote['subtotal'] ),
			'deposit'  => ghuraghuri_money( $quote['deposit'] ),
			'balance'  => ghuraghuri_money( $quote['balance'] ),
		),
	);

	// Only successful quotes are cached: an error is cheap to recompute and a
	// cached 422 is a good way to confuse everyone for five minutes.
	if ( $quote['ok'] ) {
		set_transient( $key, $payload, GHURAGHURI_CACHE_TTL );
	}

	$response = new WP_REST_Response( $payload, $payload['ok'] ? 200 : 422 );
	$response->header( 'X-Ghuraghuri-Cache', 'miss' );

	return $response;
}

/** GET /tours */
function ghuraghuri_rest_tours( WP_REST_Request $request ): WP_REST_Response {
	$args = array(
		'region' => (string) $request['region'],
		'style'  => (string) $request['style'],
		'limit'  => max( 1, min( 50, (int) $request['limit'] ) ),
	);

	$key    = ghuraghuri_cache_key( 'tours', $args );
	$cached = get_transient( $key );

	if ( is_array( $cached ) ) {
		$response = new WP_REST_Response( $cached, 200 );
		$response->header( 'X-Ghuraghuri-Cache', 'hit' );

		return $response;
	}

	$filters = array(
		'region'    => ghuraghuri_slug_exists( $args['region'], 'ghuraghuri_region' ) ? $args['region'] : '',
		'style'     => ghuraghuri_slug_exists( $args['style'], 'ghuraghuri_style' ) ? $args['style'] : '',
		'duration'  => '',
		'month'     => '',
		'max_price' => 0,
		'keyword'   => '',
		// Newest, not soonest: a listing endpoint should list every published
		// tour, including one whose calendar is not open yet.
		'sort'      => 'newest',
	);

	$query = new WP_Query(
		ghuraghuri_query_args(
			$filters,
			array(
				'posts_per_page' => $args['limit'],
				'no_found_rows'  => true,
			)
		)
	);

	$tours = array();

	foreach ( $query->posts as $post ) {
		$tours[] = array(
			'id'         => $post->ID,
			'title'      => get_the_title( $post ),
			'slug'       => $post->post_name,
			'url'        => get_permalink( $post ),
			'days'       => (int) ghuraghuri_fact( $post->ID, 'days' ),
			'nights'     => (int) ghuraghuri_fact( $post->ID, 'nights' ),
			'base_price' => (int) ghuraghuri_fact( $post->ID, 'base_price' ),
			'from_price' => ghuraghuri_from_price( $post->ID ),
			'next_date'  => ghuraghuri_next_departure( $post->ID ),
			'regions'    => wp_get_post_terms( $post->ID, 'ghuraghuri_region', array( 'fields' => 'slugs' ) ),
			'styles'     => wp_get_post_terms( $post->ID, 'ghuraghuri_style', array( 'fields' => 'slugs' ) ),
		);
	}

	$payload = array(
		'count' => count( $tours ),
		'tours' => $tours,
	);

	set_transient( $key, $payload, GHURAGHURI_CACHE_TTL );

	$response = new WP_REST_Response( $payload, 200 );
	$response->header( 'X-Ghuraghuri-Cache', 'miss' );

	return $response;
}

/** Any package save invalidates the cache. */
function ghuraghuri_bump_cache_version(): void {
	update_option( 'ghuraghuri_cache_version', ghuraghuri_cache_version() + 1 );
}
add_action( 'save_post_ghuraghuri_package', 'ghuraghuri_bump_cache_version' );
add_action( 'deleted_post', 'ghuraghuri_bump_cache_version' );
