<?php

/**
 * Sign in.
 *
 * Auth::attempt() does the work: rate limiting (5 failures per email+IP in 15
 * minutes), password_verify, session_regenerate_id and a fresh CSRF token. This
 * file only validates that both fields were filled in and turns the answer into a
 * redirect or a message.
 */

declare( strict_types=1 );

require dirname( __DIR__ ) . '/src/bootstrap.php';

if ( Auth::check() ) {
	redirect( '/account.php' );
}

$errors = take_errors();
$old    = take_old();

if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) {
	Csrf::requireOrRedirect( '/login.php' );

	$input = trimmed( $_POST );

	$validator = Validator::make(
		$input,
		array(
			'email'    => 'required|email|max:190',
			'password' => 'required',
		)
	);

	if ( $validator->fails() ) {
		flash_errors( $validator->errors(), array( 'email' => (string) ( $input['email'] ?? '' ) ) );
		flash( 'danger', 'Please fill in both fields.' );
		redirect( '/login.php' );
	}

	$result = Auth::attempt( (string) $input['email'], (string) $input['password'], $config );

	if ( ! $result['ok'] ) {
		flash_errors( array( 'password' => $result['error'] ), array( 'email' => (string) $input['email'] ) );
		flash( 'danger', $result['error'] );
		redirect( '/login.php' );
	}

	$reference = BookingFlow::resumeAfterAuth( (int) Auth::id() );
	if ( null !== $reference ) {
		flash( 'success', 'Signed in, and request ' . $reference . ' is now stored as pending.' );
		redirect( '/my-bookings.php' );
	}

	flash( 'success', 'Signed in as ' . ( Auth::user()['name'] ?? '' ) . '.' );

	$intended = $_SESSION['intended'] ?? '';
	unset( $_SESSION['intended'] );

	$safe = is_string( $intended ) && str_starts_with( $intended, '/' ) && ! str_starts_with( $intended, '//' )
		? $intended
		: '/account.php';

	redirect( $safe );
}

render_page(
	'pages/login',
	array(
		'errors' => $errors,
		'old'    => $old,
	),
	'Sign in',
	'Sign in to your Bhromon BD account. A learning project with no payment and no real bookings.'
);
