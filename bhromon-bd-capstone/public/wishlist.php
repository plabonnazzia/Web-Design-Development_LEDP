<?php

/**
 * The wishlist page. The heart on a tour card toggles over AJAX (api/wishlist.php);
 * this page is the full list, and it also is the no-JavaScript fallback: the
 * buttons post here.
 */

declare( strict_types=1 );

require dirname( __DIR__ ) . '/src/bootstrap.php';

Auth::requireLogin();

$userId = (int) Auth::id();

if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) {
	Csrf::requireOrRedirect( '/wishlist.php' );

	if ( 'remove' === (string) ( $_POST['action'] ?? '' ) ) {
		$tourId = (int) ( $_POST['tour_id'] ?? 0 );
		if ( $tourId > 0 ) {
			WishlistRepository::toggle( $userId, $tourId );
			flash( 'success', 'Removed from your wishlist.' );
		}
	}

	redirect( '/wishlist.php' );
}

$tours = WishlistRepository::toursFor( $userId );

render_page(
	'pages/wishlist',
	array(
		'tours'        => $tours,
		'wishlist_ids' => array_map( static fn( array $tour ): int => (int) $tour['id'], $tours ),
	),
	'Wishlist',
	'Tours you saved for later.'
);
