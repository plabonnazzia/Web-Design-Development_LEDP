<?php

/**
 * GET /api/search.php
 *
 * The AJAX endpoint behind the tours page. Same filters, same template, same
 * repository call as public/tours.php — the only difference is that it answers
 * with JSON instead of a whole document.
 *
 * Response:
 *   {
 *     "ok": true,
 *     "html": "<the grid, cards, empty state and pagination>",
 *     "count": "11 tours",
 *     "total": 11, "page": 1, "pages": 2, "per_page": 6,
 *     "active": { ...the filters that were actually applied... },
 *     "empty": false
 *   }
 *
 * This is a read-only endpoint, so it needs no CSRF token. It is still careful:
 * every value goes through filters_from_request() and into prepared statements.
 */

declare( strict_types=1 );

require dirname( __DIR__, 2 ) . '/src/bootstrap.php';

header( 'Content-Type: application/json; charset=utf-8' );
header( 'Cache-Control: no-store' );

if ( 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) {
	http_response_code( 405 );
	header( 'Allow: GET' );
	echo json_encode( array( 'ok' => false, 'error' => 'Only GET is supported.' ) );
	exit;
}

$filters = filters_from_request( $_GET );
$results = TourRepository::search( $filters );
$wishlistIds = Auth::check() ? WishlistRepository::tourIds( (int) Auth::id() ) : array();

// Render the shared partial into a string. ob_* is the simplest honest way to
// reuse one template for both a whole page and a fragment.
ob_start();
partial(
	'tour-grid',
	array(
		'results'      => $results,
		'wishlist_ids' => $wishlistIds,
		'filters'      => $filters,
	)
);
$html = (string) ob_get_clean();

$total = (int) $results['total'];

echo json_encode(
	array(
		'ok'       => true,
		'html'     => $html,
		'count'    => 0 === $total ? 'No tours match those filters.' : $total . ' ' . plural( $total, 'tour' ),
		'total'    => $total,
		'page'     => (int) $results['page'],
		'pages'    => (int) $results['pages'],
		'per_page' => (int) $results['per_page'],
		'empty'    => 0 === $total,
		'active'   => $filters,
	),
	JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);
