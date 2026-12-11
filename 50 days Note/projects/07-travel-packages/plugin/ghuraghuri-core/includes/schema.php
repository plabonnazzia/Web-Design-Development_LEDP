<?php
/**
 * TouristTrip structured data.
 *
 * The shape Google reads for a tour is `TouristTrip` with an optional `offers`.
 * Two rules, the same as project 06: build it from fields that exist, and never
 * print it for a page that is not a live tour.
 *
 * @package Ghuraghuri_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The TouristTrip object, or null. */
function ghuraghuri_tourist_trip( int $package_id ): ?array {
	$package = get_post( $package_id );

	if ( ! $package || 'ghuraghuri_package' !== $package->post_type || 'publish' !== $package->post_status ) {
		return null;
	}

	$days  = (int) ghuraghuri_fact( $package_id, 'days' );
	$price = ghuraghuri_from_price( $package_id );

	$schema = array(
		'@context'    => 'https://schema.org',
		'@type'       => 'TouristTrip',
		'name'        => wp_strip_all_tags( get_the_title( $package_id ) ),
		'description' => wp_strip_all_tags( $package->post_excerpt ? $package->post_excerpt : wp_trim_words( $package->post_content, 40 ) ),
		'touristType' => 'Leisure',
		'provider'    => array(
			'@type' => 'TravelAgency',
			'name'  => get_bloginfo( 'name' ),
			'url'   => home_url( '/' ),
		),
	);

	$region = ghuraghuri_primary_term( $package_id, 'ghuraghuri_region' );

	if ( $region ) {
		$schema['itinerary'] = array(
			'@type'           => 'ItemList',
			'numberOfItems'   => max( 1, $days ),
			'itemListElement' => array_map(
				static function ( $row ) {
					return array(
						'@type'    => 'ListItem',
						'position' => (int) $row['day'],
						'name'     => $row['title'],
					);
				},
				ghuraghuri_get_itinerary( $package_id )
			),
		);
	}

	if ( $price > 0 ) {
		$schema['offers'] = array(
			'@type'         => 'Offer',
			'price'         => ghuraghuri_money_plain( $price ),
			'priceCurrency' => 'BDT',
			'availability'  => 'https://schema.org/InStock',
			'url'           => get_permalink( $package_id ),
		);
	}

	$next = ghuraghuri_next_departure( $package_id );

	if ( '' !== $next ) {
		$schema['startDate'] = $next;
	}

	$schema['subjectOf'] = array(
		'@type' => 'WebPage',
		'url'   => get_permalink( $package_id ),
	);

	/**
	 * Filter the TouristTrip object.
	 *
	 * @param array<string,mixed> $schema     Schema array.
	 * @param int                 $package_id The tour.
	 */
	return apply_filters( 'ghuraghuri_tourist_trip', $schema, $package_id );
}

/** First term name in a taxonomy, or ''. */
function ghuraghuri_primary_term( int $package_id, string $taxonomy ): string {
	$terms = get_the_terms( $package_id, $taxonomy );

	return ( is_array( $terms ) && $terms ) ? $terms[0]->name : '';
}

/** Print it. */
function ghuraghuri_print_schema(): void {
	if ( ! is_singular( 'ghuraghuri_package' ) ) {
		return;
	}

	$schema = ghuraghuri_tourist_trip( (int) get_queried_object_id() );

	if ( ! $schema ) {
		return;
	}

	printf(
		'<script type="application/ld+json">%s</script>' . "\n",
		wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE )
	);
}
add_action( 'wp_head', 'ghuraghuri_print_schema', 20 );
