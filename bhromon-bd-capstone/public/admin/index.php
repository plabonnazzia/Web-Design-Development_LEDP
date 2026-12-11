<?php

/**
 * The dashboard: the numbers an administrator wants first, and the two lists that
 * usually need attention (new booking requests, unread messages).
 *
 * Nothing here is a claim about the business — every tour in this project is
 * sample data, and the page says so.
 */

declare( strict_types=1 );

require dirname( __DIR__, 2 ) . '/src/bootstrap.php';

Auth::requireAdmin();

$counts   = BookingRepository::countsByStatus();
$bookings = BookingRepository::all( array(), 6 );
$messages = ContactRepository::all( 5 );

render_admin_page(
	'admin/pages/dashboard',
	array(
		'counts'         => $counts,
		'pending_value'  => BookingRepository::revenuePending(),
		'published'      => TourRepository::countAll( 'published' ),
		'drafts'         => TourRepository::countAll( 'draft' ),
		'users'          => UserRepository::count(),
		'admins'         => UserRepository::countAdmins(),
		'new_messages'   => ContactRepository::countNew(),
		'bookings'       => $bookings,
		'messages'       => $messages,
	),
	'Dashboard'
);
