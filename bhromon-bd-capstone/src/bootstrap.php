<?php

/**
 * Every entry point (public page, /admin page, api/, bin/ script, tests) starts
 * here. It loads config, sets the clock and the error policy, opens the
 * session, and requires the classes. Nothing in here outputs anything.
 */

declare( strict_types=1 );

if ( defined( 'BHROMON_BOOTSTRAPPED' ) ) {
	return;
}
define( 'BHROMON_BOOTSTRAPPED', true );

define( 'BHROMON_ROOT', dirname( __DIR__ ) );

$configFile = BHROMON_ROOT . '/config.php';
if ( ! is_file( $configFile ) ) {
	// tests/run.php defines BHROMON_TESTING and must work on a fresh clone, so it
	// falls back to the example config and an in-memory database.
	if ( defined( 'BHROMON_TESTING' ) && is_file( BHROMON_ROOT . '/config.example.php' ) ) {
		$configFile = BHROMON_ROOT . '/config.example.php';
	} else {
		http_response_code( 500 );
		echo "config.php is missing. Run: cp config.example.php config.php\n";
		exit( 1 );
	}
}

/** @var array<string,mixed> $config */
$config = require $configFile;

// Absolute paths, resolved once, so bin/, public/ and tests/ agree.
$config['database']     = defined( 'BHROMON_TESTING' )
	? 'sqlite::memory:'
	: bhromon_absolute( (string) $config['database'] );
$config['uploads_path'] = bhromon_absolute( (string) $config['uploads_path'] );

date_default_timezone_set( (string) ( $config['timezone'] ?? 'UTC' ) );

// Errors: printed only when debug is on. A visitor never sees a stack trace.
error_reporting( E_ALL );
ini_set( 'display_errors', ! empty( $config['debug'] ) ? '1' : '0' );
ini_set( 'log_errors', '1' );

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Pricing.php';
require_once __DIR__ . '/Validator.php';
require_once __DIR__ . '/Upload.php';
require_once __DIR__ . '/Security.php';
require_once __DIR__ . '/Seo.php';
require_once __DIR__ . '/Csrf.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/UserRepository.php';
require_once __DIR__ . '/TourRepository.php';
require_once __DIR__ . '/WishlistRepository.php';
require_once __DIR__ . '/BookingRepository.php';
require_once __DIR__ . '/BookingFlow.php';
require_once __DIR__ . '/ContactRepository.php';

/**
 * Turn a config path into an absolute one, from the repository root.
 */
function bhromon_absolute( string $path ): string {
	if ( '' === $path ) {
		return '';
	}
	if ( '/' === $path[0] || preg_match( '/^[A-Za-z]:[\\\\\\/]/', $path ) ) {
		return $path;
	}
	return BHROMON_ROOT . '/' . ltrim( $path, '/' );
}

/**
 * The one place the session is started, so the cookie flags are set once.
 *
 * @param array<string,mixed> $config
 */
function bhromon_start_session( array $config ): void {
	if ( PHP_SAPI === 'cli' || session_status() === PHP_SESSION_ACTIVE ) {
		return;
	}

	session_name( (string) ( $config['session_name'] ?? 'bhromon_session' ) );
	session_set_cookie_params(
		array(
			'lifetime' => 0,
			'path'     => '/',
			'httponly' => true,
			'samesite' => 'Lax',
			'secure'   => (bool) ( $config['session_secure'] ?? false ),
		)
	);
	session_start();
}

bhromon_start_session( $config );

// Security headers first: they must be in place before any page can output.
Security::send();

// One shared connection for the whole request.
Database::connect( $config );
Csrf::boot();
