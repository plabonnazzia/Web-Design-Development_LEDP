<?php

/**
 * The tours list.
 *
 * Everything here works without JavaScript: the form is a GET form, the results
 * are rendered by PHP, and the pagination is real links. app.js upgrades it to
 * an AJAX search that never reloads the page — same endpoint, same template.
 */

declare( strict_types=1 );

require dirname( __DIR__ ) . '/src/bootstrap.php';

$filters     = filters_from_request( $_GET );
$results     = TourRepository::search( $filters );
$divisions   = TourRepository::divisionsWithCounts();
$priceRange  = TourRepository::priceRange();
$wishlistIds = Auth::check() ? WishlistRepository::tourIds( (int) Auth::id() ) : array();

render_page(
	'pages/tours',
	array(
		'filters'      => $filters,
		'results'      => $results,
		'divisions'    => $divisions,
		'price_range'  => $priceRange,
		'wishlist_ids' => $wishlistIds,
	),
	'All tours',
	'Every sample tour, filtered by division, price, duration and sorted the way you like. All 11 tours are invented for a learning project.'
);
