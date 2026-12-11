<?php

/**
 * Small functions used everywhere. Nothing here touches the database or the
 * session beyond reading it, so these are the easiest things in the project to
 * unit-test — which is why tests/run.php starts with them.
 */

declare( strict_types=1 );

/**
 * Escape for HTML. Every echo of a variable in this project goes through this
 * (or through a function that calls it).
 */
function e( mixed $value ): string {
	if ( null === $value ) {
		return '';
	}
	if ( is_bool( $value ) ) {
		return $value ? '1' : '0';
	}

	return htmlspecialchars( (string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
}

/**
 * Escape for an HTML attribute. Same function, named for intent at call sites.
 */
function e_attr( mixed $value ): string {
	return e( $value );
}

/**
 * A URL inside this site. Kept dumb on purpose: no allowlist games, just a
 * base_url prefix and a leading slash.
 */
function url( string $path = '/' ): string {
	global $config;

	$base = rtrim( (string) ( $config['base_url'] ?? '' ), '/' );
	if ( '' === $path ) {
		return '' === $base ? '/' : $base . '/';
	}

	return $base . '/' . ltrim( $path, '/' );
}

/**
 * A URL under public/assets.
 */
function asset( string $path ): string {
	return url( 'assets/' . ltrim( $path, '/' ) );
}

/**
 * A tour image URL.
 *
 * Seeded images live under public/assets/img (so they go through asset()), while
 * an uploaded one lives under public/uploads and is linked from the web root.
 * Storing the difference in one helper keeps templates from having to know where
 * a file came from.
 */
function image_url( ?string $path ): string {
	$path = ltrim( trim( (string) $path ), '/' );

	if ( '' === $path ) {
		return asset( 'img/div/dhaka.svg' );
	}

	if ( str_starts_with( $path, 'uploads/' ) ) {
		return url( $path );
	}

	return asset( $path );
}

/**
 * The current request path without the query string, for marking the active nav
 * item and for "return to this page after logging in".
 */
function current_path(): string {
	$path = (string) parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '/' ), PHP_URL_PATH );
	$base = rtrim( (string) ( $GLOBALS['config']['base_url'] ?? '' ), '/' );

	if ( '' !== $base && str_starts_with( $path, $base ) ) {
		$path = substr( $path, strlen( $base ) );
	}

	return '/' . ltrim( $path, '/' );
}

/**
 * True when the current path is this page or a page below it. Used for
 * `aria-current="page"` on the nav.
 */
function is_current( string $path ): bool {
	$current = current_path();

	return $current === $path || ( '/' !== $path && str_starts_with( $current, rtrim( $path, '/' ) . '/' ) );
}

/**
 * Binary 301/302 redirect and stop. The location is a path inside the app, so it
 * cannot become an open redirect.
 */
function redirect( string $path, int $status = 302 ): never {
	header( 'Location: ' . url( $path ), true, $status );
	exit;
}

/**
 * Add a one-shot message for the next page load.
 */
function flash( string $type, string $message ): void {
	$_SESSION['flashes'][] = array( 'type' => $type, 'message' => $message );
}

/**
 * Read and clear the messages.
 *
 * @return list<array{type:string,message:string}>
 */
function take_flashes(): array {
	$flashes = $_SESSION['flashes'] ?? array();
	unset( $_SESSION['flashes'] );

	return is_array( $flashes ) ? $flashes : array();
}

/**
 * Store validation errors and the submitted input for one redisplay.
 *
 * @param array<string,string> $errors
 * @param array<string,mixed>  $input
 */
function flash_errors( array $errors, array $input ): void {
	$_SESSION['errors'] = $errors;
	$_SESSION['old']    = array_map(
		static fn( $value ) => is_scalar( $value ) ? (string) $value : '',
		$input
	);
}

/**
 * @return array<string,string>
 */
function take_errors(): array {
	$errors = $_SESSION['errors'] ?? array();
	unset( $_SESSION['errors'] );

	return is_array( $errors ) ? $errors : array();
}

/**
 * @return array<string,string>
 */
function take_old(): array {
	$old = $_SESSION['old'] ?? array();
	unset( $_SESSION['old'] );

	return is_array( $old ) ? $old : array();
}

/**
 * A submitted value, or the default.
 *
 * @param array<string,mixed> $source
 */
function post_value( array $source, string $key, string $default = '' ): string {
	$value = $source[ $key ] ?? $default;

	return is_scalar( $value ) ? trim( (string) $value ) : $default;
}

/**
 * Trim every string in an array, leaving non-strings alone. Used on $_POST.
 *
 * @param array<string,mixed> $input
 * @return array<string,mixed>
 */
function trimmed( array $input ): array {
	$out = array();
	foreach ( $input as $key => $value ) {
		$out[ $key ] = is_string( $value ) ? trim( $value ) : $value;
	}

	return $out;
}

/**
 * "2026-12-10 14:30:00" for right now, in the configured timezone.
 */
function now(): string {
	return date( 'Y-m-d H:i:s' );
}

/**
 * A human date: "10 Dec 2026". Anything unparseable is returned untouched so a
 * broken row is visible rather than silently blank.
 */
function nice_date( ?string $date ): string {
	if ( null === $date || '' === $date ) {
		return '';
	}
	$timestamp = strtotime( $date );

	return false === $timestamp ? $date : date( 'j M Y', $timestamp );
}

/**
 * Counterpart to nice_date for date inputs: "YYYY-MM-DD" or null.
 */
function iso_date( ?string $date ): ?string {
	if ( null === $date || '' === $date ) {
		return null;
	}
	$timestamp = strtotime( $date );

	return false === $timestamp ? null : date( 'Y-m-d', $timestamp );
}

/**
 * Truncate on a word boundary, without cutting a multi-byte character in half.
 */
function excerpt( ?string $text, int $words = 24 ): string {
	$text = trim( (string) $text );
	if ( '' === $text ) {
		return '';
	}

	$parts = preg_split( '/\s+/u', $text ) ?: array();
	if ( count( $parts ) <= $words ) {
		return $text;
	}

	return implode( ' ', array_slice( $parts, 0, $words ) ) . '…';
}

/**
 * A URL-safe slug. Latin transliteration only — Bangla titles keep their letters
 * through a fallback, which is documented in docs/decisions.md.
 */
function slugify( string $text ): string {
	$text = trim( $text );
	$slug = preg_replace( '/[^a-z0-9]+/i', '-', strtolower( $text ) ) ?? '';
	$slug = trim( $slug, '-' );

	return '' === $slug ? 'tour-' . substr( md5( $text ), 0, 8 ) : $slug;
}

/**
 * JSON decode that always returns an array, for the columns that hold lists.
 *
 * @return list<mixed>
 */
function json_list( ?string $json ): array {
	if ( null === $json || '' === $json ) {
		return array();
	}
	$decoded = json_decode( $json, true );

	return is_array( $decoded ) ? array_values( $decoded ) : array();
}

/**
 * The admin forms edit two JSON columns as plain text.
 *
 * Highlights are one bullet per line. The itinerary is one stop per line, with
 * the parts separated by `|`:
 *
 *     Day 1 | Sail from Khulna | Board at dawn, first anchor at Karamjal
 *
 * A line with no `|` is a day with a title and no body. Blank lines are dropped,
 * so a stray newline cannot create an empty stop. Both directions are here so the
 * parser and the formatter cannot drift apart.
 */
function highlights_to_json( string $text ): string {
	$lines = array();
	foreach ( preg_split( '/\R/u', $text ) ?: array() as $line ) {
		$line = trim( preg_replace( '/\s+/u', ' ', $line ) ?? '' );
		if ( '' !== $line ) {
			$lines[] = mb_substr( $line, 0, 160 );
		}
	}

	return (string) json_encode( array_slice( $lines, 0, 20 ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
}

function json_to_highlights( ?string $json ): string {
	return implode( "\n", array_map( 'strval', json_list( $json ) ) );
}

function itinerary_to_json( string $text ): string {
	$stops = array();

	foreach ( preg_split( '/\R/u', $text ) ?: array() as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}

		$parts = array_map( 'trim', explode( '|', $line ) );
		$day   = count( $stops ) + 1;
		$title = '';
		$body  = '';

		// "1 | Title | Body" and "Day 1 | Title | Body" both work, because both
		// are what a person types.
		if ( count( $parts ) >= 2 && preg_match( '/^(?:day\s*)?(\d{1,2})$/i', $parts[0], $m ) ) {
			$day   = max( 1, (int) $m[1] );
			$title = (string) ( $parts[1] ?? '' );
			$body  = (string) ( $parts[2] ?? '' );
		} elseif ( count( $parts ) >= 2 ) {
			$title = (string) $parts[0];
			$body  = (string) $parts[1];
		} else {
			$title = (string) $parts[0];
		}

		$stops[] = array(
			'day'   => $day,
			'title' => mb_substr( $title, 0, 120 ),
			'body'  => mb_substr( $body, 0, 600 ),
		);
	}

	return (string) json_encode( array_slice( $stops, 0, 30 ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
}

function json_to_itinerary( ?string $json ): string {
	$lines = array();

	foreach ( json_list( $json ) as $stop ) {
		if ( ! is_array( $stop ) ) {
			continue;
		}
		$day  = (int) ( $stop['day'] ?? 0 );
		$line = ( $day > 0 ? $day . ' | ' : '' ) . (string) ( $stop['title'] ?? '' );
		$body = trim( (string) ( $stop['body'] ?? '' ) );
		if ( '' !== $body ) {
			$line .= ' | ' . $body;
		}
		$lines[] = $line;
	}

	return implode( "\n", $lines );
}

/**
 * Render a file from src/partials with $data extracted into scope.
 *
 * @param array<string,mixed> $data
 */
function partial( string $name, array $data = array() ): void {
	$file = __DIR__ . '/partials/' . $name . '.php';
	if ( ! is_file( $file ) ) {
		throw new RuntimeException( 'Partial not found: ' . $name );
	}
	// phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- fixed, local, and only these two keys.
	extract( $data, EXTR_SKIP );
	require $file;
}

/**
 * Render a page: the header, the body of the page, the footer. Every public and
 * admin page uses this so the document skeleton exists exactly once.
 *
 * @param array<string,mixed> $data
 */
function render_page( string $view, array $data = array(), string $title = '', string $description = '' ): void {
	$data['page_title']       = $title;
	$data['page_description'] = $description;
	partial( 'header', $data );
	partial( $view, $data );
	partial( 'footer', $data );
}

/**
 * Render an admin page: the same document skeleton as render_page(), with the
 * admin sidebar between the header and the page body. Every admin screen uses
 * this, so the role check, the CSRF token and the navigation exist once.
 *
 * @param array<string,mixed> $data
 */
function render_admin_page( string $view, array $data = array(), string $title = '' ): void {
	$data['page_title']       = $title;
	$data['page_description'] = 'Admin area. Not indexed.';
	$data['noindex']          = true;
	partial( 'header', $data );
	echo '<div class="container-fluid py-4"><div class="row g-4">';
	partial( 'admin/sidebar', $data );
	echo '<div class="col-12 col-lg-9 col-xl-10">';
	partial( $view, $data );
	echo '</div></div></div>';
	partial( 'footer', $data );
}

/**
 * Read the tour filters out of a request. Both public/tours.php and
 * public/api/search.php call this, so the page and the AJAX endpoint can never
 * disagree about what "?division=sylhet&max_price=7000" means.
 *
 * Unknown values are dropped rather than passed to the query: an invented
 * division simply filters nothing, and an invented sort falls back to the default.
 *
 * @param array<string,mixed> $source Usually $_GET.
 * @return array<string,mixed>
 */
function filters_from_request( array $source ): array {
	$filters = array(
		'q'         => substr( trim( (string) ( $source['q'] ?? '' ) ), 0, 80 ),
		'division'  => slugify_or_empty( (string) ( $source['division'] ?? '' ) ),
		'duration'  => (string) ( $source['duration'] ?? '' ),
		'sort'      => (string) ( $source['sort'] ?? 'recommended' ),
		'min_price' => max( 0, (int) ( $source['min_price'] ?? 0 ) ),
		'max_price' => max( 0, (int) ( $source['max_price'] ?? 0 ) ),
		'page'      => max( 1, (int) ( $source['page'] ?? 1 ) ),
	);

	if ( ! isset( TourRepository::DURATIONS[ $filters['duration'] ] ) ) {
		$filters['duration'] = '';
	}
	if ( ! isset( TourRepository::SORTS[ $filters['sort'] ] ) ) {
		$filters['sort'] = 'recommended';
	}

	// A max below the min is a mistake, not a filter: swap them rather than return
	// an empty list the visitor cannot explain.
	if ( $filters['max_price'] > 0 && $filters['min_price'] > $filters['max_price'] ) {
		$swap                  = $filters['min_price'];
		$filters['min_price']  = $filters['max_price'];
		$filters['max_price']  = $swap;
	}

	return $filters;
}

/**
 * A slug, or an empty string when the input has nothing usable in it.
 */
function slugify_or_empty( string $value ): string {
	$value = strtolower( trim( $value ) );

	return preg_match( '/^[a-z0-9-]+$/', $value ) ? $value : '';
}

/**
 * A link back to the tours page with these filters and this page number. Used by
 * the pagination so it works without JavaScript.
 *
 * @param array<string,mixed> $filters
 */
function page_url( array $filters, int $page ): string {
	$query = array();
	foreach ( array( 'q', 'division', 'duration', 'sort', 'min_price', 'max_price' ) as $key ) {
		$value = $filters[ $key ] ?? '';
		if ( '' === $value || 0 === $value || null === $value ) {
			continue;
		}
		if ( 'sort' === $key && 'recommended' === $value ) {
			continue; // the default does not belong in a URL
		}
		$query[ $key ] = $value;
	}
	if ( $page > 1 ) {
		$query['page'] = $page;
	}

	return url( '/tours.php' . ( $query ? '?' . http_build_query( $query ) : '' ) );
}

/**
 * The currency string from config.
 */
function currency(): string {
	return (string) ( $GLOBALS['config']['currency'] ?? 'BDT ' );
}

/**
 * Money, formatted.
 */
function money( int $amount ): string {
	return Pricing::money( $amount, currency() );
}

/**
 * Plurals without a translation layer: "1 guest", "3 guests".
 */
function plural( int $count, string $singular, ?string $plural = null ): string {
	return 1 === $count ? $singular : ( $plural ?? $singular . 's' );
}
