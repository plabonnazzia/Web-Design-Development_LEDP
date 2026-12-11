<?php

/**
 * Contact form. Validated on the server (the browser's rules are a courtesy),
 * stored in contact_messages, and shown to the admin in phase 4.
 */

declare( strict_types=1 );

require dirname( __DIR__ ) . '/src/bootstrap.php';

$errors = take_errors();
$old    = take_old();

if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) {
	Csrf::requireOrRedirect( '/contact.php' );

	$input = trimmed( $_POST );

	$validator = Validator::make(
		$input,
		array(
			'name'    => 'required|min:2|max:120|no_html',
			'email'   => 'required|email|max:190',
			'subject' => 'required|min:3|max:160|no_html',
			'message' => 'required|min:10|max:2000|no_html',
		)
	);

	if ( $validator->fails() ) {
		flash_errors( $validator->errors(), $input );
		flash( 'danger', 'The message was not sent — please check the highlighted fields.' );
		redirect( '/contact.php#contact-form' );
	}

	$data = $validator->validated();
	ContactRepository::create(
		array(
			'name'    => (string) $data['name'],
			'email'   => (string) $data['email'],
			'subject' => (string) $data['subject'],
			'message' => (string) $data['message'],
		)
	);

	flash( 'success', 'Thanks — your message is stored. This project has no email setup, so it will be read in the admin panel rather than in an inbox.' );
	redirect( '/contact.php#contact-form' );
}

render_page(
	'pages/contact',
	array(
		'errors' => $errors,
		'old'    => $old,
	),
	'Contact',
	'Send a message about this learning project. Messages are stored in the database; this project has no email setup.'
);
