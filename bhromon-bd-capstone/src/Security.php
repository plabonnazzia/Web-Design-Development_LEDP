<?php

/**
 * The HTTP headers every response carries, and the nonce that lets exactly one
 * inline script run.
 *
 * A Content-Security-Policy is only worth having if it is strict enough to break
 * something: a policy of `script-src 'self' 'unsafe-inline'` stops nothing at all.
 * So there is no 'unsafe-inline' for scripts here — the one inline script on the
 * page (the theme snippet that runs before first paint) carries a per-request
 * nonce, and every event handler lives in app.js. `style-src` still allows inline
 * styles, because Bootstrap and a handful of `style="…"` attributes need it; that
 * is a deliberate, narrow exception and it does not run code.
 *
 * The headers are sent from bootstrap.php, before any page outputs a byte.
 */

declare( strict_types=1 );

final class Security {

	private static string $nonce = '';

	/**
	 * Sent once per request. A CLI script or the test harness can call this
	 * without harm — it returns the headers instead of echoing them.
	 *
	 * @return array<string,string>
	 */
	public static function headers(): array {
		$headers = array(
			// The browser must not guess a type: a .png that is really HTML is
			// rendered as nothing at all.
			'X-Content-Type-Options'  => 'nosniff',
			// Nothing on this site is meant to be framed, so clickjacking has
			// nowhere to happen.
			'X-Frame-Options'         => 'DENY',
			'Referrer-Policy'         => 'strict-origin-when-cross-origin',
			'Permissions-Policy'      => 'geolocation=(), microphone=(), camera=(), payment=()',
			'Cross-Origin-Opener-Policy' => 'same-origin',
			'Content-Security-Policy' => self::policy(),
		);

		// Only meaningful over HTTPS, and actively harmful if sent over plain HTTP:
		// a browser that remembers it would refuse the http:// development server.
		if ( self::isHttps() ) {
			$headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
		}

		return $headers;
	}

	public static function send(): void {
		if ( PHP_SAPI === 'cli' || headers_sent() ) {
			return;
		}

		// PHP announces its version in every response by default. The version is
		// useful to somebody looking for a known bug and to nobody else.
		header_remove( 'X-Powered-By' );

		foreach ( self::headers() as $name => $value ) {
			header( $name . ': ' . $value );
		}
	}

	/**
	 * A fresh nonce per request, shared by the header and the script that uses it.
	 */
	public static function nonce(): string {
		if ( '' === self::$nonce ) {
			self::$nonce = base64_encode( random_bytes( 16 ) );
		}

		return self::$nonce;
	}

	public static function policy(): string {
		$nonce = "'nonce-" . self::nonce() . "'";

		return implode(
			'; ',
			array(
				"default-src 'self'",
				"script-src 'self' " . $nonce,
				// Bootstrap's JS sets inline styles while collapsing and fading.
				"style-src 'self' 'unsafe-inline'",
				"img-src 'self' data:",
				"font-src 'self'",
				"connect-src 'self'",
				"form-action 'self'",
				"frame-ancestors 'none'",
				"base-uri 'self'",
				"object-src 'none'",
			)
		);
	}

	private static function isHttps(): bool {
		return ( ! empty( $_SERVER['HTTPS'] ) && 'off' !== $_SERVER['HTTPS'] )
			|| 'https' === ( $_SERVER['REQUEST_SCHEME'] ?? '' )
			|| (int) ( $_SERVER['SERVER_PORT'] ?? 0 ) === 443;
	}
}
