<?php

/**
 * Contact messages. They are stored, not emailed: this project has no mail setup
 * and does not pretend to have one. "Read" and "archive" are the only states.
 */

declare( strict_types=1 );

require dirname( __DIR__, 2 ) . '/src/bootstrap.php';

Auth::requireAdmin();

if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) {
	Csrf::requireOrRedirect( '/admin/messages.php' );

	$id     = (int) ( $_POST['id'] ?? 0 );
	$action = (string) ( $_POST['action'] ?? '' );
	$target = match ( $action ) {
		'read'   => 'read',
		'unread' => 'new',
		'archive' => 'archived',
		default  => '',
	};

	if ( '' === $target ) {
		flash( 'danger', 'Unknown action.' );
		redirect( '/admin/messages.php' );
	}

	if ( ContactRepository::markRead( $id, $target ) ) {
		flash( 'success', 'Message marked as ' . ( 'new' === $target ? 'unread' : $target ) . '.' );
	} else {
		flash( 'warning', 'That message no longer exists, or it was already in that state.' );
	}

	redirect( '/admin/messages.php' );
}

render_admin_page(
	'admin/pages/messages',
	array(
		'messages' => ContactRepository::all( 200 ),
		'new'      => ContactRepository::countNew(),
		'total'    => ContactRepository::count(),
	),
	'Messages'
);
