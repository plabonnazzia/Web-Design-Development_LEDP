<?php

/**
 * A per-session token, checked on every state-changing request.
 *
 * Forms send it in a hidden field; JavaScript sends the same value in an
 * `X-CSRF-Token` header. Anything that writes to the database calls
 * Csrf::checkRequest() first — including the JSON endpoints under public/api/,
 * which is the easy one to forget.
 */

declare( strict_types=1 );

final class Csrf {

	public const FIELD  = 'csrf_token';
	public const HEADER = 'HTTP_X_CSRF_TOKEN';
	private const KEY   = '_csrf_token';

	/**
	 * Make sure a token exists. Called once from bootstrap.
	 */
	public static function boot(): void {
		if ( PHP_SAPI === 'cli' ) {
			return;
		}
		if ( ! isset( $_SESSION[ self::KEY ] ) || ! is_string( $_SESSION[ self::KEY ] ) ) {
			$_SESSION[ self::KEY ] = self::generate();
		}
	}

	public static function token(): string {
		if ( ! isset( $_SESSION[ self::KEY ] ) || ! is_string( $_SESSION[ self::KEY ] ) || '' === $_SESSION[ self::KEY ] ) {
			$_SESSION[ self::KEY ] = self::generate();
		}

		return (string) $_SESSION[ self::KEY ];
	}

	/**
	 * The hidden input, ready to echo. Marked safe because it is built here.
	 */
	public static function field(): string {
		return '<input type="hidden" name="' . self::FIELD . '" value="' . e( self::token() ) . '">';
	}

	/**
	 * The token a request presents: the form field first, then the header.
	 */
	public static function fromRequest(): string {
		$posted = $_POST[ self::FIELD ] ?? null;
		if ( is_string( $posted ) && '' !== $posted ) {
			return $posted;
		}

		$header = $_SERVER[ self::HEADER ] ?? null;

		return is_string( $header ) ? $header : '';
	}

	/**
	 * Constant-time comparison. An empty token never matches.
	 */
	public static function check( ?string $token ): bool {
		$expected = self::token();

		return is_string( $token ) && '' !== $token && hash_equals( $expected, $token );
	}

	public static function checkRequest(): bool {
		return self::check( self::fromRequest() );
	}

	/**
	 * For POST endpoints that answer JSON: 419 and stop, so a browser cannot be
	 * talked into a write by a page on another origin.
	 */
	public static function requireOrJsonFail(): void {
		if ( self::checkRequest() ) {
			return;
		}

		http_response_code( 419 );
		header( 'Content-Type: application/json; charset=utf-8' );
		echo json_encode( array( 'ok' => false, 'error' => 'Your session expired. Reload the page and try again.' ) );
		exit;
	}

	/**
	 * For ordinary form pages: bounce back with a message.
	 */
	public static function requireOrRedirect( string $backTo ): void {
		if ( self::checkRequest() ) {
			return;
		}

		flash( 'danger', 'That form had expired. Please try again.' );
		redirect( $backTo );
	}

	/**
	 * Rotate the token. Called after login and logout so a token captured before
	 * the session changed is worthless.
	 */
	public static function rotate(): string {
		$_SESSION[ self::KEY ] = self::generate();

		return (string) $_SESSION[ self::KEY ];
	}

	private static function generate(): string {
		return bin2hex( random_bytes( 32 ) );
	}
}
