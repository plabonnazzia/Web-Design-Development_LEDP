<?php

/**
 * A single tour. Unknown or unpublished slugs get a real 404, not an empty page.
 */

declare( strict_types=1 );

require dirname( __DIR__ ) . '/src/bootstrap.php';

$slug = strtolower( trim( (string) ( $_GET['slug'] ?? '' ) ) );
$tour = '' === $slug ? null : TourRepository::findBySlug( $slug );

if ( null === $tour ) {
	http_response_code( 404 );
	render_page( 'pages/404', array(), 'Tour not found', 'That tour does not exist, or it is no longer published.' );
	exit;
}

$errors = take_errors();
$old    = take_old();

render_page(
	'pages/tour',
	array(
		'tour'         => $tour,
		'gallery'      => TourRepository::gallery( (int) $tour['id'] ),
		'related'      => TourRepository::related( (int) $tour['id'], (int) $tour['division_id'] ),
		'wishlist_ids' => Auth::check() ? WishlistRepository::tourIds( (int) Auth::id() ) : array(),
		'errors'       => $errors,
		'old'          => $old,
	),
	(string) $tour['title'],
	excerpt( (string) $tour['summary'], 30 )
);
