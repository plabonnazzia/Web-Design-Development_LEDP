<?php

/**
 * POST /api/wishlist.php
 *
 * Toggles one tour in the signed-in user's wishlist. This endpoint writes, so it
 * needs both things: a session with a user, and a valid CSRF token in the
 * X-CSRF-Token header.
 *
 * Request:  tour_id=3   (+ header X-CSRF-Token)
 * Response: { "ok": true, "in_wishlist": true, "count": 4, "label": "Saved" }
 *           401 when signed out, 419 when the token is wrong, 422 for a bad tour.
 */

declare( strict_types=1 );

require dirname( __DIR__, 2 ) . '/src/bootstrap.php';

header( 'Content-Type: application/json; charset=utf-8' );
header( 'Cache-Control: no-store' );

function wishlist_fail( int $status, string $message ): never {
	http_response_code( $status );
	echo json_encode( array( 'ok' => false, 'error' => $message, 'needs_login' => 401 === $status ) );
	exit;
}

if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
	header( 'Allow: POST' );
	wishlist_fail( 405, 'Use POST.' );
}

if ( ! Auth::check() ) {
	wishlist_fail( 401, 'Sign in to save tours.' );
}

if ( ! Csrf::checkRequest() ) {
	wishlist_fail( 419, 'Your session expired. Reload the page and try again.' );
}

$tourId = (int) ( $_POST['tour_id'] ?? 0 );
if ( $tourId <= 0 || null === TourRepository::findById( $tourId, true ) ) {
	wishlist_fail( 422, 'That tour does not exist.' );
}

$state = WishlistRepository::toggle( (int) Auth::id(), $tourId );

echo json_encode(
	array(
		'ok'          => true,
		'in_wishlist' => $state['in_wishlist'],
		'count'       => $state['count'],
		'label'       => $state['in_wishlist'] ? 'Saved' : 'Save to wishlist',
	),
	JSON_UNESCAPED_UNICODE
);
