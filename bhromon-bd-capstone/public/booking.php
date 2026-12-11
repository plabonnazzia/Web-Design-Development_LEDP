<?php

/**
 * The booking POST target.
 *
 * Validates the request here, then hands it to BookingFlow, which re-checks the
 * tour and the price against the database and inserts the row. A visitor who is
 * not signed in yet gets the validated payload kept in the session so that
 * sign-in or registration can finish it without retyping anything.
 *
 * There is no payment step anywhere in this project. A stored booking is
 * `pending` and an administrator confirms or cancels it.
 */

declare( strict_types=1 );

require dirname( __DIR__ ) . '/src/bootstrap.php';

if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) {
	redirect( '/tours.php' );
}

Csrf::requireOrRedirect( '/tours.php' );

$input  = trimmed( $_POST );
$tourId = (int) ( $input['tour_id'] ?? 0 );
$tour   = TourRepository::findById( $tourId, true );

if ( null === $tour ) {
	flash( 'danger', 'That tour is no longer available.' );
	redirect( '/tours.php' );
}

$maxGuests = min( Pricing::MAX_GUESTS, (int) $tour['max_guests'] );
$backUrl   = '/tour.php?slug=' . rawurlencode( (string) $tour['slug'] ) . '#book';

$validator = Validator::make(
	$input,
	array(
		'travel_date'    => 'required|date|date_after:' . date( 'Y-m-d' ),
		'customer_name'  => 'required|min:2|max:120|no_html',
		'customer_email' => 'required|email|max:190',
		'customer_phone' => 'required|phone',
		'notes'          => 'max:500|no_html',
	)
);

$guests = Pricing::parseGuests( $input['guests'] ?? null );
$errors = $validator->errors();

if ( null === $guests ) {
	$errors['guests'] = 'Choose between 1 and ' . $maxGuests . ' guests.';
} elseif ( $guests > $maxGuests ) {
	$errors['guests'] = 'This tour takes at most ' . $maxGuests . ' guests per booking.';
}

if ( array() !== $errors ) {
	flash_errors( $errors, $input );
	flash( 'danger', 'The request was not sent — please check the highlighted fields.' );
	redirect( $backUrl );
}

$clean   = $validator->validated();
$payload = array(
	'tour_id'        => $tourId,
	'guests'         => $guests,
	'travel_date'    => (string) $clean['travel_date'],
	'customer_name'  => (string) $clean['customer_name'],
	'customer_email' => (string) $clean['customer_email'],
	'customer_phone' => (string) $clean['customer_phone'],
	'notes'          => (string) ( $clean['notes'] ?? '' ),
);

// A booking belongs to an account, so "My bookings" has an owner to show it to.
if ( ! Auth::check() ) {
	BookingFlow::stash( $payload );
	flash( 'warning', 'Your request is saved for this session. Sign in (or create an account) and it will be stored against your name.' );
	redirect( '/login.php' );
}

$result = BookingFlow::create( $payload, (int) Auth::id() );

if ( ! $result['ok'] ) {
	flash( 'danger', $result['error'] );
	redirect( $backUrl );
}

flash(
	'success',
	'Request ' . $result['reference'] . ' is stored as pending. No money was taken — an administrator will confirm or cancel it.'
);
redirect( '/my-bookings.php?new=' . rawurlencode( $result['reference'] ) );
