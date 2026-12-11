<?php

/**
 * The tour list. Publishing, unpublishing and deleting are POSTs with a CSRF
 * token — a link that changes data can be triggered by an <img> tag, a form
 * cannot.
 *
 * Deleting is refused while a tour has booking requests: the requests belong to
 * customers, and a tour is unpublished, not erased, when people have asked about
 * it.
 */

declare( strict_types=1 );

require dirname( __DIR__, 2 ) . '/src/bootstrap.php';

Auth::requireAdmin();

$status = (string) ( $_GET['status'] ?? '' );
$status = in_array( $status, array( 'draft', 'published' ), true ) ? $status : '';

if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) {
	Csrf::requireOrRedirect( '/admin/tours.php' );

	$id     = (int) ( $_POST['id'] ?? 0 );
	$action = (string) ( $_POST['action'] ?? '' );
	$tour   = TourRepository::findById( $id );

	if ( null === $tour ) {
		flash( 'danger', 'That tour no longer exists.' );
		redirect( '/admin/tours.php' );
	}

	if ( 'publish' === $action || 'unpublish' === $action ) {
		$result = TourRepository::setStatus( $id, 'publish' === $action ? 'published' : 'draft' );
		if ( $result['ok'] ) {
			flash( 'success', '“' . (string) $tour['title'] . '” is now ' . ( 'publish' === $action ? 'published' : 'a draft' ) . '.' );
		} else {
			flash( 'danger', $result['error'] );
		}
		redirect( '/admin/tours.php' );
	}

	if ( 'delete' === $action ) {
		$result = TourRepository::delete( $id );
		if ( $result['ok'] ) {
			flash( 'success', '“' . (string) $tour['title'] . '” was deleted.' );
		} else {
			flash( 'danger', $result['error'] );
		}
		redirect( '/admin/tours.php' );
	}

	flash( 'danger', 'Unknown action.' );
	redirect( '/admin/tours.php' );
}

$tours = TourRepository::allForAdmin();
if ( '' !== $status ) {
	$tours = array_values( array_filter( $tours, static fn( array $tour ): bool => $status === (string) $tour['status'] ) );
}

render_admin_page(
	'admin/pages/tours',
	array(
		'tours'  => $tours,
		'status' => $status,
		'counts' => array( 'all' => TourRepository::countAll(), 'published' => TourRepository::countAll( 'published' ), 'draft' => TourRepository::countAll( 'draft' ) ),
	),
	'Tours'
);
