<?php

/**
 * The account page: profile, password, and a summary of what is saved.
 *
 * Two separate forms, each with its own CSRF token and its own validation. The
 * email address is deliberately not editable here — changing it would need a
 * verification loop, and this project has no email. That limitation is stated on
 * the page rather than hidden.
 */

declare( strict_types=1 );

require dirname( __DIR__ ) . '/src/bootstrap.php';

Auth::requireLogin();

$userId = (int) Auth::id();
$errors = take_errors();
$old    = take_old();

if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) {
	Csrf::requireOrRedirect( '/account.php' );

	$action = (string) ( $_POST['action'] ?? '' );
	$input  = trimmed( $_POST );
	$user   = UserRepository::findById( $userId );

	if ( null === $user ) {
		Auth::logout();
		redirect( '/login.php' );
	}

	if ( 'profile' === $action ) {
		$validator = Validator::make(
			$input,
			array(
				'name'  => 'required|min:2|max:120|no_html',
				'phone' => 'max:20',
			)
		);

		if ( '' !== (string) ( $input['phone'] ?? '' ) ) {
			$phoneCheck = Validator::make( array( 'phone' => $input['phone'] ), array( 'phone' => 'phone' ) );
			if ( $phoneCheck->fails() ) {
				flash_errors( array( 'phone' => $phoneCheck->error( 'phone' ) ), $input );
				flash( 'danger', 'The profile was not saved — please check the phone number.' );
				redirect( '/account.php' );
			}
		}

		if ( $validator->fails() ) {
			flash_errors( $validator->errors(), $input );
			flash( 'danger', 'The profile was not saved — please check the highlighted field.' );
			redirect( '/account.php' );
		}

		$clean = $validator->validated();
		UserRepository::updateProfile( $userId, (string) $clean['name'], (string) ( $clean['phone'] ?? '' ) );

		// Keep the session copy in step with the row.
		$_SESSION['user']['name'] = (string) $clean['name'];

		flash( 'success', 'Your profile is saved.' );
		redirect( '/account.php' );
	}

	if ( 'password' === $action ) {
		$validator = Validator::make(
			$input,
			array(
				'current_password'      => 'required',
				'password'              => 'required|password',
				'password_confirmation' => 'required|same:password',
			)
		);

		if ( $validator->fails() ) {
			flash_errors( $validator->errors(), array() );
			flash( 'danger', 'The password was not changed — please check the fields.' );
			redirect( '/account.php#password' );
		}

		if ( ! password_verify( (string) $input['current_password'], (string) $user['password_hash'] ) ) {
			flash_errors( array( 'current_password' => 'That is not your current password.' ), array() );
			flash( 'danger', 'The password was not changed.' );
			redirect( '/account.php#password' );
		}

		UserRepository::updatePassword( $userId, password_hash( (string) $input['password'], PASSWORD_DEFAULT ) );

		// A new password deserves a new session id.
		if ( PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE ) {
			session_regenerate_id( true );
		}
		Csrf::rotate();

		flash( 'success', 'Your password is changed. Other sessions stay signed in until they end.' );
		redirect( '/account.php' );
	}

	flash( 'danger', 'Unknown action.' );
	redirect( '/account.php' );
}

$user     = UserRepository::findById( $userId );
$bookings = BookingRepository::forUser( $userId );
$pending  = 0;
foreach ( $bookings as $booking ) {
	if ( 'pending' === $booking['status'] ) {
		++$pending;
	}
}

render_page(
	'pages/account',
	array(
		'user'            => $user,
		'errors'          => $errors,
		'old'             => $old,
		'booking_count'   => count( $bookings ),
		'pending_count'   => $pending,
		'wishlist_count'  => WishlistRepository::countFor( $userId ),
	),
	'My account',
	'Your profile, password and a summary of your saved tours and booking requests.'
);
