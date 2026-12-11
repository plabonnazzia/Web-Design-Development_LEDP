<?php

/**
 * "My bookings": the list, the status badges, and cancelling a pending request.
 *
 * Cancelling is a POST with a CSRF token, and the UPDATE carries
 * `status = 'pending' AND user_id = :user_id` in its WHERE clause — so a double
 * click, a stale tab or somebody else's id cannot cancel anything that has already
 * been confirmed.
 */

declare( strict_types=1 );

require dirname( __DIR__ ) . '/src/bootstrap.php';

Auth::requireLogin();

$userId = (int) Auth::id();

if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) {
	Csrf::requireOrRedirect( '/my-bookings.php' );

	if ( 'cancel' === (string) ( $_POST['action'] ?? '' ) ) {
		$bookingId = (int) ( $_POST['booking_id'] ?? 0 );
		$booking   = BookingRepository::findForUser( $bookingId, $userId );

		if ( null === $booking ) {
			flash( 'danger', 'That booking is not one of yours.' );
			redirect( '/my-bookings.php' );
		}

		if ( BookingRepository::cancelByOwner( $bookingId, $userId ) ) {
			flash( 'success', 'Request ' . $booking['reference'] . ' is cancelled.' );
		} else {
			flash( 'warning', 'That request could not be cancelled — only a pending request can be, and only once.' );
		}

		redirect( '/my-bookings.php' );
	}

	flash( 'danger', 'Unknown action.' );
	redirect( '/my-bookings.php' );
}

$bookings = BookingRepository::forUser( $userId );
$newRef   = (string) ( $_GET['new'] ?? '' );

render_page(
	'pages/my-bookings',
	array(
		'bookings' => $bookings,
		'new_ref'  => $newRef,
	),
	'My bookings',
	'Your booking requests and their status. Nothing on this site takes a payment.'
);
