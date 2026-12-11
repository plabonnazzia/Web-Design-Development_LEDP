<?php

/**
 * Create an account.
 *
 * Three rules this file exists to enforce:
 *   * the password is hashed with password_hash(), never stored as typed;
 *   * the role is always 'user' — there is no request field that can change it;
 *   * a booking request that was waiting in the session is finished right here,
 *     so the visitor never retypes it.
 */

declare( strict_types=1 );

require dirname( __DIR__ ) . '/src/bootstrap.php';

if ( Auth::check() ) {
	redirect( '/account.php' );
}

$errors = take_errors();
$old    = take_old();

if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) {
	Csrf::requireOrRedirect( '/register.php' );

	$input = trimmed( $_POST );

	$validator = Validator::make(
		$input,
		array(
			'name'                 => 'required|min:2|max:120|no_html',
			'email'                => 'required|email|max:190',
			'phone'                => 'phone_optional',
			'password'             => 'required|password',
			'password_confirmation' => 'required|same:password',
		)
	);

	// The phone is optional here, but if it is filled in it must be a real
	// Bangladeshi mobile number.
	if ( '' !== (string) ( $input['phone'] ?? '' ) ) {
		$phoneCheck = Validator::make( array( 'phone' => $input['phone'] ), array( 'phone' => 'phone' ) );
		if ( $phoneCheck->fails() ) {
			$errors = $validator->errors() + array( 'phone' => $phoneCheck->error( 'phone' ) );
		}
	}

	if ( array() !== $validator->errors() || array() !== $errors ) {
		flash_errors( array() !== $errors ? $errors : $validator->errors(), $input );
		flash( 'danger', 'The account was not created — please check the highlighted fields.' );
		redirect( '/register.php' );
	}

	$clean  = $validator->validated();
	$result = Auth::register(
		(string) $clean['name'],
		(string) $clean['email'],
		(string) $clean['password'],
		(string) ( $clean['phone'] ?? '' )
	);

	if ( ! $result['ok'] ) {
		flash_errors( array( 'email' => $result['error'] ), $input );
		flash( 'danger', $result['error'] );
		redirect( '/register.php' );
	}

	$signIn = Auth::attempt( (string) $clean['email'], (string) $clean['password'], $config );
	if ( ! $signIn['ok'] ) {
		flash( 'success', 'Account created. Please sign in.' );
		redirect( '/login.php' );
	}

	$reference = BookingFlow::resumeAfterAuth( (int) Auth::id() );
	if ( null !== $reference ) {
		flash( 'success', 'Account created and request ' . $reference . ' stored as pending.' );
		redirect( '/my-bookings.php' );
	}

	flash( 'success', 'Welcome — your account is ready.' );
	redirect( '/account.php' );
}

render_page(
	'pages/register',
	array(
		'errors' => $errors,
		'old'    => $old,
	),
	'Create an account',
	'Create an account to save tours and store booking requests. A learning project: no payment is taken.'
);
