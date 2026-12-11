<?php

/**
 * Booking requests, and the two transitions an administrator may make:
 * pending → confirmed, and either → cancelled. `cancelled` is terminal, which
 * BookingRepository::setStatus() enforces in SQL as well as here.
 *
 * There is no "paid" button, because nothing in this project takes money.
 */

declare( strict_types=1 );

require dirname( __DIR__, 2 ) . '/src/bootstrap.php';

Auth::requireAdmin();

$status = (string) ( $_GET['status'] ?? '' );
$status = in_array( $status, BookingRepository::STATUSES, true ) ? $status : '';

if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) {
	Csrf::requireOrRedirect( '/admin/bookings.php' );

	$id     = (int) ( $_POST['id'] ?? 0 );
	$action = (string) ( $_POST['action'] ?? '' );
	$target = match ( $action ) {
		'confirm' => 'confirmed',
		'cancel'  => 'cancelled',
		default   => '',
	};

	if ( '' === $target ) {
		flash( 'danger', 'Unknown action.' );
		redirect( '/admin/bookings.php' );
	}

	if ( BookingRepository::setStatus( $id, $target ) ) {
		flash( 'success', 'Request ' . (string) ( $_POST['reference'] ?? (string) $id ) . ' is now ' . $target . '.' );
	} else {
		flash( 'warning', 'That request could not be changed. It may already be cancelled — cancelled is final.' );
	}

	redirect( '/admin/bookings.php' . ( '' === $status ? '' : '?status=' . $status ) );
}

render_admin_page(
	'admin/pages/bookings',
	array(
		'bookings' => BookingRepository::all( array( 'status' => $status ), 200 ),
		'status'   => $status,
		'counts'   => BookingRepository::countsByStatus(),
		'pending'  => BookingRepository::revenuePending(),
	),
	'Bookings'
);
