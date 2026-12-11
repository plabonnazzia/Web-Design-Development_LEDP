<?php

/**
 * Sign out.
 *
 * GET is allowed here because it only ends a session and destroys nothing else —
 * but it still needs the CSRF token, so another site cannot sign a visitor out by
 * embedding an image. The confirmation button on /account.php posts the same token.
 */

declare( strict_types=1 );

require dirname( __DIR__ ) . '/src/bootstrap.php';

if ( Auth::check() ) {
	if ( ! Csrf::check( (string) ( $_GET['csrf_token'] ?? '' ) ) ) {
		flash( 'danger', 'That sign-out link had expired. Use the button on your account page.' );
		redirect( '/account.php' );
	}

	Auth::logout();
	flash( 'success', 'You are signed out.' );
}

redirect( '/login.php' );
