<?php
require_once __DIR__ . '/wp-load.php';
header( 'Content-Type: application/json' );

$out = array();

$slug = isset( $_GET['tour'] ) ? sanitize_title( wp_unslash( $_GET['tour'] ) ) : '';

if ( '' !== $slug ) {
	$tour = get_page_by_path( $slug, OBJECT, 'ghuraghuri_package' );

	if ( $tour ) {
		$itinerary = (string) get_post_meta( $tour->ID, '_ghuraghuri_itinerary', true );

		$out = array(
			'found'      => true,
			'id'         => $tour->ID,
			'status'     => $tour->post_status,
			'base'       => (string) get_post_meta( $tour->ID, '_ghuraghuri_base_price', true ),
			'departures' => (string) get_post_meta( $tour->ID, '_ghuraghuri_departures', true ),
			'seats'      => array_map( static fn( $r ) => array( $r['date'], $r['seats'] ), ghuraghuri_get_departures( $tour->ID ) ),
			'itinerary_rows' => count( ghuraghuri_get_itinerary( $tour->ID ) ),
			'itinerary_text' => $itinerary,
			'from_price' => ghuraghuri_from_price( $tour->ID ),
			'cache_version' => ghuraghuri_cache_version(),
		);
	}
}

$ref = isset( $_GET['ref'] ) ? sanitize_text_field( wp_unslash( $_GET['ref'] ) ) : '';
$mail = isset( $_GET['email'] ) ? sanitize_text_field( wp_unslash( $_GET['email'] ) ) : '';

if ( '' !== $ref || '' !== $mail ) {
	$args = array(
		'post_type'   => 'ghuraghuri_booking',
		'post_status' => array( 'pending', 'draft', 'publish', 'ghuraghuri_confirmed', 'ghuraghuri_cancelled' ),
		'numberposts' => 5,
	);

	if ( '' !== $ref ) {
		$args['meta_key']   = '_ghuraghuri_ref';
		$args['meta_value'] = $ref;
	} else {
		$args['meta_key']   = '_ghuraghuri_email';
		$args['meta_value'] = $mail;
	}

	$found = get_posts( $args );

	$out['booking'] = array(
		'found' => (bool) $found,
		'count' => count( $found ),
	);

	if ( $found ) {
		$id = $found[0]->ID;
		$out['booking'] += array(
			'status'   => get_post_status( $id ),
			'ref'      => (string) get_post_meta( $id, '_ghuraghuri_ref', true ),
			'date'     => (string) get_post_meta( $id, '_ghuraghuri_date', true ),
			'adults'   => (string) get_post_meta( $id, '_ghuraghuri_adults', true ),
			'children' => (string) get_post_meta( $id, '_ghuraghuri_children', true ),
			'subtotal' => (string) get_post_meta( $id, '_ghuraghuri_subtotal', true ),
			'deposit'  => (string) get_post_meta( $id, '_ghuraghuri_deposit', true ),
			'balance'  => (string) get_post_meta( $id, '_ghuraghuri_balance', true ),
			'season'   => (string) get_post_meta( $id, '_ghuraghuri_season', true ),
			'extras'   => (string) get_post_meta( $id, '_ghuraghuri_extras', true ),
			'conflict' => (string) get_post_meta( $id, '_ghuraghuri_seat_conflict', true ),
			'name'     => (string) get_post_meta( $id, '_ghuraghuri_name', true ),
		);
	}
}

if ( isset( $_GET['touch'] ) ) {
	$tour = get_page_by_path( sanitize_title( wp_unslash( $_GET['touch'] ) ), OBJECT, 'ghuraghuri_package' );

	if ( $tour ) {
		wp_update_post( array( 'ID' => $tour->ID, 'post_title' => $tour->post_title ) );
		$out['touched'] = $tour->ID;
		$out['cache_version'] = ghuraghuri_cache_version();
	}
}

echo wp_json_encode( $out );
