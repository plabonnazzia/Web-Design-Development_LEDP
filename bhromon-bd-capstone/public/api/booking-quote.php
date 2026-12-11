<?php

/**
 * POST /api/booking-quote.php
 *
 * The live total on the tour page. The browser sends the tour and the number of
 * guests; the *price comes from the database*, never from the form, so editing
 * the page in devtools changes nothing but the number on the visitor's screen.
 *
 * Request (JSON or form-encoded):
 *   tour_id=3&guests=4
 *   header: X-CSRF-Token: <token from the meta tag>
 *
 * Response:
 *   { "ok": true, "unit_price": 9200, "guests": 4, "total": 36800,
 *     "total_display": "BDT 36,800", "per_person": "BDT 9,200" }
 *   { "ok": false, "error": "…" }  with 422 for a refused request
 */

declare( strict_types=1 );

require dirname( __DIR__, 2 ) . '/src/bootstrap.php';

header( 'Content-Type: application/json; charset=utf-8' );
header( 'Cache-Control: no-store' );

function quote_fail( int $status, string $message ): never {
	http_response_code( $status );
	echo json_encode( array( 'ok' => false, 'error' => $message ) );
	exit;
}

if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
	header( 'Allow: POST' );
	quote_fail( 405, 'Use POST.' );
}

// CSRF: this endpoint only reads, but it is called from JavaScript with the same
// header the write endpoints use, so a future change cannot forget it.
if ( ! Csrf::checkRequest() ) {
	quote_fail( 419, 'Your session expired. Reload the page and try again.' );
}

$tourId = (int) ( $_POST['tour_id'] ?? 0 );
$guests = Pricing::parseGuests( $_POST['guests'] ?? null );

if ( $tourId <= 0 ) {
	quote_fail( 422, 'Pick a tour first.' );
}
if ( null === $guests ) {
	quote_fail( 422, 'Choose between 1 and ' . Pricing::MAX_GUESTS . ' guests.' );
}

$tour = TourRepository::findById( $tourId, true );
if ( null === $tour ) {
	quote_fail( 404, 'That tour is no longer available.' );
}

$maxGuests = min( Pricing::MAX_GUESTS, (int) $tour['max_guests'] );
if ( $guests > $maxGuests ) {
	quote_fail( 422, 'This tour takes at most ' . $maxGuests . ' guests per booking.' );
}

$quote = Pricing::quote( (int) $tour['price'], $guests );

if ( ! $quote['ok'] ) {
	quote_fail( 422, (string) $quote['error'] );
}

echo json_encode(
	array(
		'ok'            => true,
		'unit_price'    => (int) $quote['unit_price'],
		'guests'        => (int) $quote['guests'],
		'total'         => (int) $quote['total'],
		'per_person'    => money( (int) $quote['unit_price'] ),
		'total_display' => money( (int) $quote['total'] ),
	),
	JSON_UNESCAPED_UNICODE
);
