<?php

/**
 * Create an administrator account from the command line.
 *
 *   php bin/create-admin.php --name="Admin" --email="admin@example.com" --password="..."
 *   php bin/create-admin.php            # asks for each value instead
 *
 * Options:
 *   --promote   if the email already exists, make that account an admin instead of
 *               refusing (the password is left alone unless one is given)
 *
 * This script is CLI-only: it refuses to run under a web server, because a page
 * that mints administrators is a page that can be found. There is no "first admin"
 * through the web on purpose — register.php always creates a plain user.
 *
 * Nothing here prints the password back, and nothing is logged.
 */

declare( strict_types=1 );

require dirname( __DIR__ ) . '/src/bootstrap.php';

if ( PHP_SAPI !== 'cli' ) {
	http_response_code( 404 );
	exit;
}

/** Read a line, or return the default when stdin is closed. */
function admin_ask( string $question, string $default = '' ): string {
	echo $question;
	$line = fgets( STDIN );
	if ( false === $line ) {
		return $default;
	}
	$line = trim( $line );

	return '' === $line ? $default : $line;
}

/** Read a password without echoing it, when the terminal allows it. */
function admin_ask_password(): string {
	if ( function_exists( 'shell_exec' ) && '\\' !== DIRECTORY_SEPARATOR && is_file( '/usr/bin/stty' ) ) {
		echo 'Password (not shown): ';
		shell_exec( 'stty -echo 2>/dev/null' );
		$line = fgets( STDIN );
		shell_exec( 'stty echo 2>/dev/null' );
		echo PHP_EOL;

		return false === $line ? '' : trim( $line );
	}

	return admin_ask( 'Password (will be visible): ' );
}

$options = getopt( '', array( 'name:', 'email:', 'password:', 'promote', 'help' ) );

if ( isset( $options['help'] ) ) {
	echo "Usage: php bin/create-admin.php [--name=NAME] [--email=EMAIL] [--password=PASSWORD] [--promote]\n";
	exit( 0 );
}

$name     = (string) ( $options['name'] ?? '' );
$email    = strtolower( (string) ( $options['email'] ?? '' ) );
$password = (string) ( $options['password'] ?? '' );
$promote  = isset( $options['promote'] );

echo "Bhromon BD — create an administrator\n";
echo "------------------------------------\n";

if ( '' === $email ) {
	$email = strtolower( admin_ask( 'Email: ' ) );
}

if ( '' === $email || ! filter_var( $email, FILTER_VALIDATE_EMAIL ) ) {
	echo PHP_EOL . 'That is not an email address, so nothing was created.' . PHP_EOL;
	exit( 1 );
}

$existing = UserRepository::findByEmail( $email );

// An existing account only needs the promote flag: the name is already there and
// the password is left alone unless a new one is given.
if ( null !== $existing && $promote ) {
	Database::pdo()
		->prepare( "UPDATE users SET role = 'admin', updated_at = :updated_at WHERE id = :id" )
		->execute( array( ':updated_at' => now(), ':id' => (int) $existing['id'] ) );

	if ( '' !== $password ) {
		if ( strlen( $password ) < 8 ) {
			echo PHP_EOL . 'That password is shorter than 8 characters, so the old one was kept.' . PHP_EOL;
		} else {
			UserRepository::updatePassword( (int) $existing['id'], password_hash( $password, PASSWORD_DEFAULT ) );
		}
	}

	echo PHP_EOL . 'Promoted ' . $email . ' (id ' . (int) $existing['id'] . ') to administrator.';
	echo '' === $password ? ' The password was left unchanged.' : ' A new password was set.';
	echo PHP_EOL;
	exit( 0 );
}

if ( null !== $existing ) {
	echo PHP_EOL . 'An account already exists for ' . $email . ' (id ' . (int) $existing['id'] . ', role '
		. (string) $existing['role'] . ').' . PHP_EOL;
	echo 'Re-run with --promote to make that account an administrator, or use another email.' . PHP_EOL;
	exit( 1 );
}

if ( '' === $name ) {
	$name = admin_ask( 'Name: ' );
}
if ( '' === $password ) {
	$password = admin_ask_password();
}

// The same rules register.php applies, so an admin cannot be created with an
// account nobody could ever sign in to.
$validator = Validator::make(
	array( 'name' => $name, 'email' => $email, 'password' => $password ),
	array(
		'name'     => 'required|min:2|max:80|no_html',
		'email'    => 'required|email|max:190',
		'password' => 'required|min:8|max:200',
	)
);

if ( $validator->fails() ) {
	echo PHP_EOL . "Nothing was created:\n";
	foreach ( $validator->errors() as $field => $message ) {
		echo '  ' . $field . ': ' . $message . PHP_EOL;
	}
	exit( 1 );
}

$id = UserRepository::create(
	array(
		'name'          => $name,
		'email'         => $email,
		'phone'         => '',
		'role'          => 'admin',
		'password_hash' => password_hash( $password, PASSWORD_DEFAULT ),
	)
);

echo PHP_EOL . 'Created administrator ' . $name . ' <' . $email . '> (id ' . $id . ').' . PHP_EOL;
echo 'Sign in at /login.php. Administrators are not shown anywhere on the public site.' . PHP_EOL;
echo 'Remember: every tour in this project is sample data. Do not enter real customer data.' . PHP_EOL;
