<?php

/**
 * Registration, login, logout and the two questions every page asks about the
 * visitor: are you signed in, and are you an admin.
 *
 * Passwords are `password_hash()` (bcrypt by default) and checked with
 * `password_verify()`. The session id is regenerated on login, and the CSRF
 * token is rotated with it.
 */

declare( strict_types=1 );

final class Auth {

	private static ?array $user = null;

	/**
	 * @param array<string,mixed> $config
	 * @return array{ok:bool,error:string,user:array<string,mixed>|null}
	 */
	public static function attempt( string $email, string $password, array $config ): array {
		$email = strtolower( trim( $email ) );
		$limit = (int) ( $config['login_max_attempts'] ?? 5 );
		$window = (int) ( $config['login_window_minutes'] ?? 15 );

		$recent = UserRepository::recentFailures( $email, self::ip(), $window );
		if ( $recent >= $limit ) {
			return array(
				'ok'    => false,
				'error' => 'Too many failed attempts. Try again in ' . $window . ' minutes.',
				'user'  => null,
			);
		}

		$row = UserRepository::findByEmail( $email );

		// Same message for "no such account" and "wrong password": the difference
		// is useful to an attacker and to nobody else.
		if ( null === $row || ! password_verify( $password, (string) $row['password_hash'] ) ) {
			UserRepository::recordFailure( $email, self::ip() );
			self::rehashIfNeeded( $row, $password );

			return array(
				'ok'    => false,
				'error' => 'That email and password do not match an account.',
				'user'  => null,
			);
		}

		self::rehashIfNeeded( $row, $password );
		self::start( $row );
		UserRepository::clearFailures( $email, self::ip() );

		return array( 'ok' => true, 'error' => '', 'user' => self::user() );
	}

	/**
	 * @param array<string,mixed> $row
	 */
	public static function start( array $row ): void {
		if ( PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE ) {
			session_regenerate_id( true );
		}

		$_SESSION['user'] = array(
			'id'    => (int) $row['id'],
			'name'  => (string) $row['name'],
			'email' => (string) $row['email'],
			'role'  => (string) $row['role'],
		);
		self::$user = $_SESSION['user'];

		Csrf::rotate();
	}

	public static function logout(): void {
		self::$user      = null;
		$_SESSION['user'] = null;
		unset( $_SESSION['user'] );

		if ( PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE ) {
			session_regenerate_id( true );
		}
		Csrf::rotate();
	}

	/**
	 * @return array<string,mixed>|null
	 */
	public static function user(): ?array {
		if ( null !== self::$user ) {
			return self::$user;
		}
		$user = $_SESSION['user'] ?? null;
		if ( ! is_array( $user ) || ! isset( $user['id'] ) ) {
			return null;
		}
		self::$user = $user;

		return self::$user;
	}

	public static function check(): bool {
		return null !== self::user();
	}

	public static function id(): ?int {
		$user = self::user();

		return null === $user ? null : (int) $user['id'];
	}

	public static function isAdmin(): bool {
		$user = self::user();

		return null !== $user && 'admin' === ( $user['role'] ?? '' );
	}

	/**
	 * Send a visitor to the login page and remember where they were going.
	 */
	public static function requireLogin(): void {
		if ( self::check() ) {
			return;
		}

		$_SESSION['intended'] = current_path();
		flash( 'warning', 'Please sign in to continue.' );
		redirect( '/login.php' );
	}

	/**
	 * Every admin page calls this before it does anything else.
	 */
	public static function requireAdmin(): void {
		if ( ! self::check() ) {
			$_SESSION['intended'] = current_path();
			flash( 'warning', 'Please sign in to continue.' );
			redirect( '/login.php' );
		}

		if ( ! self::isAdmin() ) {
			http_response_code( 403 );
			render_page( 'pages/403', array( 'page_title' => 'Not allowed' ), 'Not allowed', '' );
			exit;
		}
	}

	/**
	 * @return array{ok:bool,error:string,id:int}
	 */
	public static function register( string $name, string $email, string $password, string $phone = '' ): array {
		$email = strtolower( trim( $email ) );

		if ( null !== UserRepository::findByEmail( $email ) ) {
			return array( 'ok' => false, 'error' => 'An account already exists for that email address.', 'id' => 0 );
		}

		$id = UserRepository::create(
			array(
				'name'          => trim( $name ),
				'email'         => $email,
				'password_hash' => password_hash( $password, PASSWORD_DEFAULT ),
				'phone'         => trim( $phone ),
				'role'          => 'user',
			)
		);

		return array( 'ok' => true, 'error' => '', 'id' => $id );
	}

	public static function ip(): string {
		return (string) ( $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1' );
	}

	/**
	 * If PHP's default cost changed, quietly upgrade the stored hash on the next
	 * successful login.
	 *
	 * @param array<string,mixed>|null $row
	 */
	private static function rehashIfNeeded( ?array $row, string $password ): void {
		if ( null === $row || ! password_needs_rehash( (string) $row['password_hash'], PASSWORD_DEFAULT ) ) {
			return;
		}
		UserRepository::updatePassword( (int) $row['id'], password_hash( $password, PASSWORD_DEFAULT ) );
	}
}
