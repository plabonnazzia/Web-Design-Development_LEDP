<?php

/**
 * Home page.
 *
 * Phase 1 version: enough to prove the stack works end to end — config, session,
 * database, repository, partials, escaping and the vendored assets. Phase 2
 * adds the hero carousel, "how it works" and the division grid on top of this.
 */

declare( strict_types=1 );

require dirname( __DIR__ ) . '/src/bootstrap.php';

// `php -S` sends every unknown path to index.php, so this file decides whether
// a request is the home page or a 404. Anything that is not "/" and is not a
// file that exists gets the 404 page with a real 404 status — never a 200.
$requestPath = (string) parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '/' ), PHP_URL_PATH );
$requestPath = rtrim( $requestPath, '/' ) === '' ? '/' : rtrim( $requestPath, '/' );

if ( ! in_array( $requestPath, array( '/', '/index.php' ), true ) ) {
	http_response_code( 404 );
	render_page( 'pages/404', array(), 'Page not found', 'There is no page at that address.' );
	exit;
}

$featured  = TourRepository::featured( 3 );
$divisions = TourRepository::divisionsWithCounts();

// The hero carousel uses the three featured tours' own images, so the slides and
// the cards underneath never contradict each other.
$heroSlides = array();
foreach ( $featured as $tour ) {
	$heroSlides[] = array(
		'image' => (string) ( $tour['image'] ?: 'img/div/' . $tour['division_slug'] . '.svg' ),
		'alt'   => (string) ( $tour['image_alt'] ?: $tour['title'] ),
		'title' => (string) $tour['title'],
		'text'  => excerpt( (string) $tour['summary'], 22 ),
		'url'   => url( '/tour.php?slug=' . rawurlencode( (string) $tour['slug'] ) ),
		'cta'   => 'See ' . $tour['title'],
	);
}
if ( array() === $heroSlides ) {
	$heroSlides[] = array(
		'image' => 'img/div/chattogram.svg',
		'alt'   => 'Illustrated placeholder: gradient hills',
		'title' => 'Sample tours across Bangladesh',
		'text'  => 'Every tour on this site is invented for a learning project.',
		'url'   => url( '/tours.php' ),
		'cta'   => 'Browse the tours',
	);
}
$wishlistIds = Auth::check() ? WishlistRepository::tourIds( (int) Auth::id() ) : array();

render_page(
	'pages/home',
	array(
		'featured'     => $featured,
		'divisions'    => $divisions,
		'wishlist_ids' => $wishlistIds,
		'hero_slides'  => $heroSlides,
	),
	'', // the home page uses the app name alone
	'Sample tour packages across Bangladesh, built as a learning project. Every tour, price and date on this site is invented.'
);
