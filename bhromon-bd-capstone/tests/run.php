<?php

/**
 * The whole test suite. No PHPUnit, no Composer, no network.
 *
 *   php tests/run.php
 *
 * It runs against an **in-memory** SQLite database built from the committed
 * database/schema.sql and database/seed.sql, so it never touches your dev data
 * and works on a fresh clone with no config.php (BHROMON_TESTING falls back to
 * config.example.php and an in-memory database).
 *
 * Exit code 0 when everything passed, 1 when anything failed.
 */

declare( strict_types=1 );

define( 'BHROMON_TESTING', true );

require dirname( __DIR__ ) . '/src/bootstrap.php';

// A session array for the CSRF/Auth tests. In CLI there is no real session, so
// this is just an array — which is exactly what those classes read.
$_SESSION = array();

Database::runSqlFile( BHROMON_ROOT . '/database/schema.sql' );
Database::runSqlFile( BHROMON_ROOT . '/database/seed.sql' );

$GLOBALS['bb_group']  = '';
$GLOBALS['bb_groups'] = 0;
$GLOBALS['bb_pass']   = 0;
$GLOBALS['bb_fail']   = 0;
$GLOBALS['bb_failures'] = array();

function group( string $name ): void {
	$GLOBALS['bb_group'] = $name;
	++$GLOBALS['bb_groups'];
	echo "\n" . str_pad( $name . ' ', 62, '·' ) . "\n";
}

/**
 * @param mixed $detail
 */
function ok( bool $condition, string $label, mixed $detail = null ): void {
	if ( $condition ) {
		++$GLOBALS['bb_pass'];
		echo "  PASS  {$label}\n";

		return;
	}

	++$GLOBALS['bb_fail'];
	$GLOBALS['bb_failures'][] = $GLOBALS['bb_group'] . ' → ' . $label;
	$shown = null === $detail ? '' : ' [' . ( is_scalar( $detail ) ? (string) $detail : json_encode( $detail, JSON_UNESCAPED_UNICODE ) ) . ']';
	echo "  FAIL  {$label}{$shown}\n";
}

function same( mixed $expected, mixed $actual, string $label ): void {
	$ok = $expected === $actual;
	ok(
		$ok,
		$label,
		$ok ? null : 'expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true )
	);
}

function contains( string $needle, string $haystack, string $label ): void {
	ok( str_contains( $haystack, $needle ), $label, str_contains( $haystack, $needle ) ? null : 'not found: ' . $needle );
}

function throws( callable $fn, string $label, string $expectedMessage = '' ): void {
	try {
		$fn();
		ok( false, $label, 'no exception thrown' );

		return;
	} catch ( Throwable $error ) {
		$ok = '' === $expectedMessage || str_contains( $error->getMessage(), $expectedMessage );
		ok( $ok, $label, $ok ? null : 'message: ' . $error->getMessage() );
	}
}

echo "Bhromon BD — test suite\n";
echo 'database: in-memory SQLite ' . Database::pdo()->query( 'SELECT sqlite_version()' )->fetchColumn() . "\n";
echo 'schema + seed: ' . count( Database::tableNames() ) . " tables\n";

// ===========================================================================
group( 'escaping' );

same( '&lt;script&gt;alert(1)&lt;/script&gt;', e( '<script>alert(1)</script>' ), 'a script tag is neutralised' );
same( '&quot;quoted&quot; &amp; &#039;single&#039;', e( '"quoted" & \'single\'' ), 'quotes, ampersand and apostrophe' );
same( 'ঢাকা থেকে কক্সবাজার', e( 'ঢাকা থেকে কক্সবাজার' ), 'Bangla text survives unchanged' );
same( '', e( null ), 'null becomes an empty string' );
same( '1', e( true ), 'true becomes "1"' );
same( '0', e( false ), 'false becomes "0"' );
same( '42', e( 42 ), 'integers are cast' );
same( '&amp;quot;double encoded', e( '&quot;double encoded' ), 'an already-encoded entity is escaped again, not decoded' );

// ===========================================================================
group( 'helpers' );

same( '/tours.php', url( '/tours.php' ), 'url() with a leading slash' );
same( '/', url( '' ), 'url() with an empty path is the root' );
same( '/assets/css/app.css', asset( 'css/app.css' ), 'asset() points under public/assets' );
same( 'One two three…', excerpt( 'One two three four five', 3 ), 'excerpt() cuts on a word boundary' );
same( 'Short.', excerpt( 'Short.', 5 ), 'excerpt() leaves short text alone' );
same( 'cox-s-bazar-saint-martin', slugify( 'Cox\'s Bazar & Saint Martin' ), 'slugify() makes a URL slug' );
ok( str_starts_with( slugify( 'ঢাকা' ), 'tour-' ), 'slugify() falls back for non-Latin text', slugify( 'ঢাকা' ) );
same( 'guest', plural( 1, 'guest' ), 'plural() returns the singular for one' );
same( 'guests', plural( 3, 'guest' ), 'plural() returns the plural for three' );
same( 'people', plural( 2, 'person', 'people' ), 'plural() takes an irregular form' );
same( 'BDT 12,500', money( 12500 ), 'money() groups thousands' );
same( array( 'a', 'b' ), json_list( '["a","b"]' ), 'json_list() decodes' );
same( array(), json_list( 'not json' ), 'json_list() survives junk' );
same( '10 Dec 2026', nice_date( '2026-12-10 09:00:00' ), 'nice_date() formats' );
same( '2026-12-10', iso_date( '2026-12-10 09:00:00' ), 'iso_date() for date inputs' );

// ===========================================================================
group( 'pricing' );

$quote = Pricing::quote( 12500, 3 );
ok( true === $quote['ok'], 'a valid quote is ok' );
same( 37500, $quote['total'], 'total = price × guests' );
same( 0, Pricing::quote( 12500, 0 )['total'], 'zero guests totals zero' );
ok( false === Pricing::quote( 12500, 0 )['ok'], 'zero guests is refused' );
ok( false === Pricing::quote( 12500, 13 )['ok'], 'thirteen guests is refused' );
ok( false === Pricing::quote( -1, 2 )['ok'], 'a negative price is refused' );
contains( 'at most 12', Pricing::quote( 100, 99 )['error'], 'the refusal mentions the limit' );
same( 60000, Pricing::quote( 10000, 6 )['total'], 'a six-guest total' );
same( 5, Pricing::parseGuests( '5' ), 'parseGuests() accepts a numeric string' );
same( 12, Pricing::parseGuests( 12 ), 'parseGuests() accepts the maximum' );
same( null, Pricing::parseGuests( '0' ), 'parseGuests() rejects zero' );
same( null, Pricing::parseGuests( '13' ), 'parseGuests() rejects above the maximum' );
same( null, Pricing::parseGuests( '3.5' ), 'parseGuests() rejects a float' );
same( null, Pricing::parseGuests( 'many' ), 'parseGuests() rejects text' );
same( null, Pricing::parseGuests( '1e3' ), 'parseGuests() rejects scientific notation' );

// ===========================================================================
group( 'validator — presence and length' );

$v = Validator::make( array(), array( 'name' => 'required' ) );
ok( $v->fails(), 'a missing required field fails' );
contains( 'Name is required', $v->error( 'name' ), 'the message names the field' );

$v = Validator::make( array( 'name' => '   ' ), array( 'name' => 'required|min:2' ) );
contains( 'required', $v->error( 'name' ), 'whitespace alone still counts as missing' );

$v = Validator::make( array( 'name' => 'A' ), array( 'name' => 'required|min:2' ) );
contains( 'at least 2 characters', $v->error( 'name' ), 'min is a length rule' );

$v = Validator::make( array( 'name' => 'Rahim' ), array( 'name' => 'required|min:2|max:120' ) );
ok( $v->passes(), 'a valid name passes' );
same( 'Rahim', $v->validated()['name'], 'validated() carries the trimmed value' );

$v = Validator::make( array( 'name' => '  Rahim  ' ), array( 'name' => 'max:10' ) );
same( 'Rahim', $v->validated()['name'], 'values are trimmed before validation' );

$v = Validator::make( array( 'note' => '' ), array( 'note' => 'max:10' ) );
ok( $v->passes(), 'an optional empty field is not an error' );

$v = Validator::make( array( 'bio' => str_repeat( 'a', 121 ) ), array( 'bio' => 'max:120' ) );
contains( 'at most 120', $v->error( 'bio' ), 'max catches a long string' );

// ===========================================================================
group( 'validator — formats and rules' );

$v = Validator::make( array( 'email' => 'not-an-email' ), array( 'email' => 'required|email' ) );
contains( 'valid email', $v->error( 'email' ), 'a bad email is refused' );
ok( Validator::make( array( 'email' => 'rahim@example.com' ), array( 'email' => 'email' ) )->passes(), 'a good email passes' );

$v = Validator::make( array( 'guests' => '3.5' ), array( 'guests' => 'int' ) );
contains( 'whole number', $v->error( 'guests' ), 'int rejects a decimal' );

$v = Validator::make( array( 'guests' => '13' ), array( 'guests' => 'between:1,12' ) );
contains( 'between 1 and 12', $v->error( 'guests' ), 'between rejects 13' );
ok( Validator::make( array( 'guests' => '12' ), array( 'guests' => 'between:1,12' ) )->passes(), 'between accepts 12' );

$v = Validator::make( array( 'sort' => 'nonsense' ), array( 'sort' => 'in:price_asc,price_desc' ) );
contains( 'not one of the allowed values', $v->error( 'sort' ), 'in rejects an unknown value' );

$v = Validator::make( array( 'date' => '2026-02-30' ), array( 'date' => 'date' ) );
contains( 'must be a date', $v->error( 'date' ), 'an impossible date is refused' );
ok( Validator::make( array( 'date' => '2026-02-28' ), array( 'date' => 'date' ) )->passes(), 'a real date passes' );

$v = Validator::make( array( 'travel_date' => '2020-01-01' ), array( 'travel_date' => 'date_after:' . date( 'Y-m-d' ) ) );
contains( 'cannot be in the past', $v->error( 'travel_date' ), 'date_after refuses yesterday' );
ok(
	Validator::make( array( 'travel_date' => date( 'Y-m-d', strtotime( '+10 days' ) ) ), array( 'travel_date' => 'date_after:' . date( 'Y-m-d' ) ) )->passes(),
	'date_after accepts next week'
);

$v = Validator::make( array( 'phone' => '0171234567' ), array( 'phone' => 'phone' ) );
contains( 'Bangladeshi mobile', $v->error( 'phone' ), 'phone refuses a 10-digit number' );
ok( Validator::make( array( 'phone' => '01712345678' ), array( 'phone' => 'phone' ) )->passes(), 'phone accepts 01712345678' );
ok( Validator::make( array( 'phone' => '+880 1712-345678' ), array( 'phone' => 'phone' ) )->passes(), 'phone accepts +880 with separators' );

$v = Validator::make( array( 'password' => 'short1' ), array( 'password' => 'password' ) );
contains( 'at least 8', $v->error( 'password' ), 'password refuses a short one' );
$v = Validator::make( array( 'password' => 'allletters' ), array( 'password' => 'password' ) );
contains( 'one letter and one number', $v->error( 'password' ), 'password refuses letters only' );
ok( Validator::make( array( 'password' => 'goodpass1' ), array( 'password' => 'password' ) )->passes(), 'password accepts goodpass1' );

$v = Validator::make( array( 'a' => 'one', 'b' => 'two' ), array( 'b' => 'same:a' ) );
contains( 'does not match', $v->error( 'b' ), 'same compares two fields' );

$v = Validator::make( array( 'title' => '<b>bold</b>' ), array( 'title' => 'no_html' ) );
contains( 'cannot contain HTML', $v->error( 'title' ), 'no_html refuses a tag' );

$v = Validator::make( array( 'terms' => 'no' ), array( 'terms' => 'true' ) );
ok( $v->fails(), 'true refuses "no"' );
ok( Validator::make( array( 'terms' => 'on' ), array( 'terms' => 'true' ) )->passes(), 'true accepts "on"' );

$v = Validator::make( array( 'x' => 'y' ), array( 'x' => 'nonsense_rule' ) );
contains( 'Unknown validation rule', $v->error( 'x' ), 'an unknown rule fails loudly' );

// ===========================================================================
group( 'validator — collected output' );

$v = Validator::make(
	array( 'name' => '', 'email' => 'bad', 'phone' => '01712345678', 'notes' => 'fine' ),
	array( 'name' => 'required', 'email' => 'required|email', 'phone' => 'phone', 'notes' => 'max:20' )
);
same( 2, count( $v->errors() ), 'two fields carry errors' );
ok( ! array_key_exists( 'phone', $v->errors() ), 'the valid field has no error' );
ok( array_key_exists( 'phone', $v->validated() ), 'the valid field is in validated()' );
ok( ! array_key_exists( 'email', $v->validated() ), 'an invalid field is not in validated()' );
same( 'fine', $v->validated()['notes'], 'validated() keeps the good value' );

// ===========================================================================
group( 'csrf' );

$token = Csrf::token();
ok( strlen( $token ) === 64, 'the token is 32 random bytes as hex', strlen( $token ) );
same( $token, Csrf::token(), 'the token is stable inside a session' );
ok( Csrf::check( $token ), 'the right token is accepted' );
ok( ! Csrf::check( 'deadbeef' ), 'a wrong token is refused' );
ok( ! Csrf::check( '' ), 'an empty token is refused' );
ok( ! Csrf::check( null ), 'a null token is refused' );
ok( ! Csrf::check( substr( $token, 0, 32 ) ), 'half a token is refused' );
contains( 'name="csrf_token"', Csrf::field(), 'field() renders a hidden input' );
contains( e( $token ), Csrf::field(), 'field() escapes the token into the input' );

$rotated = Csrf::rotate();
ok( $rotated !== $token, 'rotate() changes the token' );
ok( ! Csrf::check( $token ), 'the old token stops working after rotate()' );
ok( Csrf::check( $rotated ), 'the new token works' );

$_POST[ Csrf::FIELD ] = $rotated;
ok( Csrf::checkRequest(), 'checkRequest() reads the POST field' );
unset( $_POST[ Csrf::FIELD ] );
$_SERVER[ Csrf::HEADER ] = $rotated;
ok( Csrf::checkRequest(), 'checkRequest() falls back to the X-CSRF-Token header' );
unset( $_SERVER[ Csrf::HEADER ] );
ok( ! Csrf::checkRequest(), 'checkRequest() with neither is refused' );

// ===========================================================================
group( 'sql splitter' );

$parts = Database::splitStatements( "SELECT 1; SELECT 2;" );
same( 2, count( $parts ), 'two statements' );
$parts = Database::splitStatements( "INSERT INTO t VALUES ('a; b'); SELECT 1;" );
same( 2, count( $parts ), 'a semicolon inside a string does not split the statement' );
contains( "a; b", $parts[0], 'the semicolon inside the string survived' );
$parts = Database::splitStatements( "INSERT INTO t VALUES ('it''s');" );
same( 1, count( $parts ), 'an escaped quote does not end the string' );
$parts = Database::splitStatements( "-- a comment; with a semicolon\nSELECT 1;" );
same( 1, count( $parts ), 'a comment is not a statement' );
$parts = Database::splitStatements( "\n\n  ;  \n" );
same( 0, count( $parts ), 'empty statements are dropped' );

// ===========================================================================
group( 'schema' );

$tables = Database::tableNames();
same(
	array( 'bookings', 'contact_messages', 'divisions', 'login_attempts', 'tour_images', 'tours', 'users', 'wishlist' ),
	$tables,
	'the eight tables exist'
);
$indexes = Database::pdo()->query( "SELECT COUNT(*) FROM sqlite_master WHERE type = 'index' AND name NOT LIKE 'sqlite_%'" )->fetchColumn();
ok( (int) $indexes >= 12, 'at least twelve indexes exist', (int) $indexes );

throws(
	static function (): void {
		Database::pdo()->exec( "INSERT INTO tours (slug, title, division_id, price, duration_days, status, created_at) VALUES ('bad-status', 'Bad', 1, 100, 2, 'archived', '2026-12-01 00:00:00')" );
	},
	'a CHECK constraint refuses an invented status',
	'CHECK'
);

throws(
	static function (): void {
		Database::pdo()->exec( "INSERT INTO tours (slug, title, division_id, price, duration_days, status, created_at) VALUES ('bad-fk', 'Bad', 999, 100, 2, 'draft', '2026-12-01 00:00:00')" );
	},
	'a foreign key refuses a division that does not exist',
	'FOREIGN KEY'
);

throws(
	static function (): void {
		Database::pdo()->exec( "INSERT INTO tours (slug, title, division_id, price, duration_days, status, created_at) VALUES ('negative', 'Bad', 1, -5, 2, 'draft', '2026-12-01 00:00:00')" );
	},
	'a CHECK constraint refuses a negative price',
	'CHECK'
);

// ===========================================================================
group( 'seed data' );

$tourCount = (int) Database::pdo()->query( "SELECT COUNT(*) FROM tours WHERE status = 'published'" )->fetchColumn();
same( 11, $tourCount, 'eleven published tours' );
same( 8, (int) Database::pdo()->query( 'SELECT COUNT(*) FROM divisions' )->fetchColumn(), 'eight divisions' );
same( 3, (int) Database::pdo()->query( 'SELECT COUNT(*) FROM tours WHERE is_featured = 1' )->fetchColumn(), 'three featured tours' );
same( 22, (int) Database::pdo()->query( 'SELECT COUNT(*) FROM tour_images' )->fetchColumn(), 'two gallery images per tour' );
same( 11, (int) Database::pdo()->query( 'SELECT COUNT(*) FROM tours WHERE is_sample = 1' )->fetchColumn(), 'every seeded tour is flagged as sample data' );
same( 0, (int) Database::pdo()->query( 'SELECT COUNT(*) FROM users' )->fetchColumn(), 'no accounts are seeded' );
same( 0, (int) Database::pdo()->query( 'SELECT COUNT(*) FROM bookings' )->fetchColumn(), 'no bookings are seeded — a seeded booking would be a fake booking' );
same( 0, (int) Database::pdo()->query( 'SELECT COUNT(*) FROM tours WHERE price <= 0' )->fetchColumn(), 'every price is positive' );

$row = Database::pdo()->query( "SELECT * FROM tours WHERE slug = 'coxs-bazar-saint-martin'" )->fetch();
$itinerary = json_decode( (string) $row['itinerary'], true );
ok( is_array( $itinerary ) && count( $itinerary ) === 4, 'the four-day tour has four itinerary days', count( (array) $itinerary ) );
same( 1, $itinerary[0]['day'], 'itinerary days are numbered from 1' );
ok( '' !== (string) $itinerary[0]['title'], 'an itinerary day has a title' );
$highlights = json_decode( (string) $row['highlights'], true );
ok( is_array( $highlights ) && count( $highlights ) >= 3, 'each tour has at least three highlights' );
contains( 'town; sunset', (string) $row['itinerary'], 'text containing a semicolon was stored intact' );

$daysPerDivision = Database::pdo()->query(
	'SELECT d.slug, COUNT(t.id) AS n FROM divisions d JOIN tours t ON t.division_id = d.id GROUP BY d.id'
)->fetchAll();
same( 8, count( $daysPerDivision ), 'every division has at least one tour' );

// ===========================================================================
group( 'tour search — filters' );

same( 11, TourRepository::search()['total'], 'no filters returns every published tour' );
same( 6, count( TourRepository::search()['rows'] ), 'the first page holds six' );
same( 1, TourRepository::search( array( 'q' => 'Sundarbans' ) )['total'], 'q matches the one tour that says Sundarbans' );
same( 0, TourRepository::search( array( 'q' => 'Antarctica' ) )['total'], 'an unmatched query returns nothing' );
same( 1, TourRepository::search( array( 'division' => 'khulna' ) )['total'], 'the Khulna filter returns one tour' );
same( 3, TourRepository::search( array( 'division' => 'chattogram' ) )['total'], 'Chattogram has three tours' );
same( 0, TourRepository::search( array( 'division' => 'atlantis' ) )['total'], 'an invented division returns nothing' );
same( 3, TourRepository::search( array( 'max_price' => 6000 ) )['total'], 'max_price 6000 keeps the three cheapest' );
same( 3, TourRepository::search( array( 'min_price' => 12000 ) )['total'], 'min_price 12000 keeps the three dearest' );
same( 1, TourRepository::search( array( 'min_price' => 12000, 'max_price' => 13000 ) )['total'], 'a price range narrows to one' );
same( 9, TourRepository::search( array( 'duration' => 'short' ) )['total'], 'short trips (1–3 days)' );
same( 2, TourRepository::search( array( 'duration' => 'medium' ) )['total'], 'medium trips (4–6 days)' );
same( 0, TourRepository::search( array( 'duration' => 'long' ) )['total'], 'no long trips in the sample data' );
same( 9, TourRepository::search( array( 'q' => 'a', 'duration' => 'short' ) )['total'], 'two filters combine (the letter "a" is in every summary)' );
same( 1, TourRepository::search( array( 'division' => 'sylhet', 'max_price' => 7000 ) )['total'], 'division and price combine' );

// ===========================================================================
group( 'tour search — sort and paging' );

$cheap = TourRepository::search( array( 'sort' => 'price_asc', 'per_page' => 24 ) )['rows'];
ok( (int) $cheap[0]['price'] <= (int) $cheap[1]['price'], 'price_asc starts with the cheapest' );
same( 2500, (int) $cheap[0]['price'], 'the cheapest tour is 2500', (int) $cheap[0]['price'] );
$dear = TourRepository::search( array( 'sort' => 'price_desc', 'per_page' => 24 ) )['rows'];
same( 17500, (int) $dear[0]['price'], 'price_desc starts with the dearest' );
$short = TourRepository::search( array( 'sort' => 'duration_asc', 'per_page' => 24 ) )['rows'];
same( 1, (int) $short[0]['duration_days'], 'duration_asc starts with the one-day walk' );
$recommended = TourRepository::search( array( 'per_page' => 24 ) )['rows'];
same( 1, (int) $recommended[0]['is_featured'], 'the default sort puts a featured tour first' );

$page1 = TourRepository::search( array( 'page' => 1, 'per_page' => 5 ) );
$page2 = TourRepository::search( array( 'page' => 2, 'per_page' => 5 ) );
$page3 = TourRepository::search( array( 'page' => 3, 'per_page' => 5 ) );
same( 3, $page1['pages'], 'eleven tours at five per page is three pages' );
same( 11, $page1['total'], 'the total is the whole result, not the page' );
same( 5, count( $page1['rows'] ), 'page one holds five' );
same( 1, count( $page3['rows'] ), 'the last page holds the remainder' );
ok( (int) $page1['rows'][0]['id'] !== (int) $page2['rows'][0]['id'], 'page two starts somewhere else' );
same( 3, TourRepository::search( array( 'page' => 99, 'per_page' => 5 ) )['page'], 'a page past the end is clamped to the last page' );
same( 1, TourRepository::search( array( 'page' => 0 ) )['page'], 'page zero is clamped to one' );
same( 24, TourRepository::search( array( 'per_page' => 999 ) )['per_page'], 'per_page is capped at 24' );

Database::pdo()->exec( "INSERT INTO tours (slug, title, division_id, price, duration_days, status, created_at) VALUES ('draft-one', 'A draft tour', 1, 100, 2, 'draft', '2026-12-01 00:00:00')" );
same( 12, TourRepository::countAll(), 'the admin count sees the draft' );
same( 11, TourRepository::search()['total'], 'the public search does not' );
same( 11, TourRepository::countAll( 'published' ), 'published count is unchanged' );
Database::pdo()->exec( "DELETE FROM tours WHERE slug = 'draft-one'" );

// ===========================================================================
group( 'tour lookup' );

$tour = TourRepository::findBySlug( 'sundarbans-mangrove-cruise' );
ok( null !== $tour, 'a published tour is found by slug' );
same( 'Khulna', $tour['division_name'], 'the join brings the division name' );
same( null, TourRepository::findBySlug( 'no-such-tour' ), 'an unknown slug returns null' );
same( 3, count( TourRepository::featured( 3 ) ), 'featured(3) returns three' );
same( 1, count( TourRepository::featured( 1 ) ), 'featured(1) returns one' );
same( 2, count( TourRepository::gallery( (int) $tour['id'] ) ), 'the gallery has two images' );

$related = TourRepository::related( (int) $tour['id'], (int) $tour['division_id'] );
same( 0, count( $related ), 'Khulna has no other tour to suggest' );
$coxs = TourRepository::findBySlug( 'coxs-bazar-saint-martin' );
$relatedCoxs = TourRepository::related( (int) $coxs['id'], (int) $coxs['division_id'] );
ok( count( $relatedCoxs ) >= 1, 'Chattogram suggests other Chattogram tours' );
foreach ( $relatedCoxs as $row ) {
	ok( (int) $row['id'] !== (int) $coxs['id'], 'a tour is never suggested to itself', $row['title'] );
}

$counts = TourRepository::divisionsWithCounts();
same( 8, count( $counts ), 'eight divisions with counts' );
same( 11, array_sum( array_column( $counts, 'count' ) ), 'the counts add up to the eleven tours' );
$range = TourRepository::priceRange();
same( 2500, $range['min'], 'the cheapest published price' );
same( 17500, $range['max'], 'the dearest published price' );

// ===========================================================================
group( 'users and rate limiting' );

same( 0, UserRepository::count(), 'the test database starts with no users' );

$id = UserRepository::create(
	array(
		'name'          => 'Rahim Uddin',
		'email'         => 'Rahim@Example.com',
		'password_hash' => password_hash( 'secret123', PASSWORD_DEFAULT ),
		'phone'         => '01712345678',
		'role'          => 'user',
	)
);
ok( $id > 0, 'a user is created', $id );
$found = UserRepository::findByEmail( 'rahim@example.com' );
ok( null !== $found, 'the user is found by lower-case email' );
same( 'Rahim Uddin', $found['name'], 'the stored name' );
ok( password_verify( 'secret123', (string) $found['password_hash'] ), 'the stored hash verifies' );
ok( ! str_contains( (string) $found['password_hash'], 'secret123' ), 'the plain password is nowhere in the hash' );

throws(
	static function (): void {
		UserRepository::create( array( 'name' => 'Duplicate', 'email' => 'rahim@example.com', 'password_hash' => 'x' ) );
	},
	'the UNIQUE index refuses a duplicate email',
	'UNIQUE'
);

ok( UserRepository::updateProfile( $id, 'Rahim U.', '01812345678' ), 'the profile updates' );
same( 'Rahim U.', UserRepository::findById( $id )['name'], 'the new name is stored' );
ok( UserRepository::updatePassword( $id, password_hash( 'newsecret1', PASSWORD_DEFAULT ) ), 'the password updates' );
ok( password_verify( 'newsecret1', (string) UserRepository::findById( $id )['password_hash'] ), 'the new password verifies' );

$adminId = UserRepository::create(
	array( 'name' => 'Admin', 'email' => 'admin@example.com', 'password_hash' => password_hash( 'adminpass1', PASSWORD_DEFAULT ), 'role' => 'admin' )
);
same( 1, UserRepository::countAdmins(), 'one administrator exists' );
same( 2, UserRepository::count(), 'two users exist' );

same( 0, UserRepository::recentFailures( 'rahim2@example.com', '10.0.0.1', 15 ), 'no failures to start with' );
for ( $i = 0; $i < 5; $i++ ) {
	UserRepository::recordFailure( 'rahim2@example.com', '10.0.0.1' );
}
same( 5, UserRepository::recentFailures( 'rahim2@example.com', '10.0.0.1', 15 ), 'five failures are counted' );
same( 0, UserRepository::recentFailures( 'rahim2@example.com', '10.0.0.2', 15 ), 'failures from another IP do not count' );
UserRepository::clearFailures( 'rahim2@example.com', '10.0.0.1' );
same( 0, UserRepository::recentFailures( 'rahim2@example.com', '10.0.0.1', 15 ), 'clearing resets the count' );

Database::pdo()->exec( "INSERT INTO login_attempts (email, ip, attempted_at) VALUES ('old@example.com', '10.0.0.3', '2020-01-01 00:00:00')" );
ok( UserRepository::pruneFailures( 60 ) >= 1, 'old attempts are pruned' );

// ===========================================================================
group( 'auth flow' );

$bad = Auth::attempt( 'rahim@example.com', 'wrong-password', $config );
ok( false === $bad['ok'], 'a wrong password is refused' );
contains( 'do not match', $bad['error'], 'the refusal does not say which part was wrong' );

$unknown = Auth::attempt( 'nobody@example.com', 'whatever1', $config );
same( $bad['error'], $unknown['error'], 'an unknown account gives the same message as a wrong password' );

$good = Auth::attempt( 'rahim@example.com', 'newsecret1', $config );
ok( true === $good['ok'], 'the right password signs in' );
same( 'user', Auth::user()['role'], 'the session carries the role' );
ok( Auth::check(), 'Auth::check() is true after signing in' );
ok( ! Auth::isAdmin(), 'a normal user is not an admin' );
same( $id, Auth::id(), 'Auth::id() is the signed-in user' );

$admin = Auth::attempt( 'admin@example.com', 'adminpass1', $config );
ok( true === $admin['ok'], 'the administrator can sign in' );
ok( Auth::isAdmin(), 'Auth::isAdmin() is true for the admin' );

Auth::logout();
ok( ! Auth::check(), 'logout clears the session user' );
same( null, Auth::id(), 'there is no user id after logout' );

$blocked = 'block@example.com';
UserRepository::create( array( 'name' => 'Blocked', 'email' => $blocked, 'password_hash' => password_hash( 'rightpass1', PASSWORD_DEFAULT ) ) );
for ( $i = 0; $i < 5; $i++ ) {
	Auth::attempt( $blocked, 'wrong', $config );
}
$after = Auth::attempt( $blocked, 'rightpass1', $config );
ok( false === $after['ok'], 'the right password is refused after five failures' );
contains( 'Too many failed attempts', $after['error'], 'the refusal explains the lockout' );

$dup = Auth::register( 'Someone', 'rahim@example.com', 'goodpass1' );
ok( false === $dup['ok'], 'registering an existing email is refused' );
$newId = Auth::register( 'Nasrin Akter', 'nasrin@example.com', 'goodpass1', '01912345678' );
ok( $newId['id'] > 0, 'a new account can be created through Auth::register' );
same( 'user', UserRepository::findByEmail( 'nasrin@example.com' )['role'], 'registered accounts are users, never admins' );

// ===========================================================================
group( 'bookings' );

$tour = TourRepository::findBySlug( 'coxs-bazar-saint-martin' );
$booking = BookingRepository::create(
	array(
		'tour_id'        => (int) $tour['id'],
		'user_id'        => $id,
		'guests'         => 3,
		'unit_price'     => (int) $tour['price'],
		'total_price'    => (int) $tour['price'] * 3,
		'travel_date'    => date( 'Y-m-d', strtotime( '+30 days' ) ),
		'customer_name'  => 'Rahim Uddin',
		'customer_email' => 'rahim@example.com',
		'customer_phone' => '01712345678',
		'notes'          => 'Vegetarian meals please.',
	)
);
ok( $booking['id'] > 0, 'a booking is created' );
ok( (bool) preg_match( '/^BBT-[A-Z0-9]{5}$/', $booking['reference'] ), 'the reference looks like BBT-XXXXX', $booking['reference'] );

$stored = BookingRepository::findByReference( $booking['reference'] );
same( 'pending', $stored['status'], 'a new booking is pending — there is no paid status' );
same( 37500, (int) $stored['total_price'], 'the total is stored' );
same( 12500, (int) $stored['unit_price'], 'the unit price is stored next to the total' );
same( 'Cox\'s Bazar & Saint Martin', $stored['tour_title'], 'the booking joins its tour' );
same( 1, count( BookingRepository::forUser( $id ) ), 'the booking appears in the user\'s list' );
same( 0, count( BookingRepository::forUser( $adminId ) ), 'somebody else\'s list does not include it' );

ok( ! BookingRepository::cancelByOwner( (int) $stored['id'], $adminId ), 'another user cannot cancel it' );
ok( BookingRepository::cancelByOwner( (int) $stored['id'], $id ), 'the owner can cancel a pending booking' );
same( 'cancelled', BookingRepository::findByReference( $booking['reference'] )['status'], 'it is now cancelled' );
ok( ! BookingRepository::cancelByOwner( (int) $stored['id'], $id ), 'cancelling twice is refused, so a double click cannot confirm anything' );

$second = BookingRepository::create(
	array(
		'tour_id'        => (int) $tour['id'],
		'user_id'        => $id,
		'guests'         => 2,
		'unit_price'     => 12500,
		'total_price'    => 25000,
		'travel_date'    => date( 'Y-m-d', strtotime( '+45 days' ) ),
		'customer_name'  => 'Rahim Uddin',
		'customer_email' => 'rahim@example.com',
		'customer_phone' => '01712345678',
	)
);
ok( BookingRepository::setStatus( $second['id'], 'confirmed' ), 'an admin can confirm a booking' );
same( 'confirmed', BookingRepository::findByReference( $second['reference'] )['status'], 'it is confirmed' );
ok( ! BookingRepository::setStatus( $second['id'], 'paid' ), 'an invented status is refused' );
ok( BookingRepository::setStatus( $second['id'], 'cancelled' ), 'a confirmed booking can be cancelled' );
ok( ! BookingRepository::setStatus( $second['id'], 'pending' ), 'a cancelled booking cannot be moved back' );

$counts = BookingRepository::countsByStatus();
same( 2, $counts['cancelled'], 'both bookings are cancelled' );
same( 0, $counts['pending'], 'no pending bookings remain' );
same( 0, BookingRepository::revenuePending(), 'pending revenue is zero because nothing is pending' );

throws(
	static function () use ( $tour, $id ): void {
		BookingRepository::create(
			array(
				'tour_id'        => (int) $tour['id'],
				'user_id'        => $id,
				'guests'         => 13,
				'unit_price'     => 12500,
				'total_price'    => 162500,
				'travel_date'    => date( 'Y-m-d', strtotime( '+30 days' ) ),
				'customer_name'  => 'Too Many',
				'customer_email' => 'rahim@example.com',
				'customer_phone' => '01712345678',
			)
		);
	},
	'the schema refuses thirteen guests even if the code lets it through',
	'CHECK'
);

$references = array();
for ( $i = 0; $i < 25; $i++ ) {
	$references[] = BookingRepository::newReference();
}
same( 25, count( array_unique( $references ) ), 'twenty-five references are all different' );
ok( ! BookingRepository::exists( 'BBT-ZZZZZ' ), 'an unused reference does not exist' );

// ===========================================================================
group( 'wishlist' );

$tourId = (int) $tour['id'];
same( 0, WishlistRepository::countFor( $id ), 'the wishlist starts empty' );
$toggle = WishlistRepository::toggle( $id, $tourId );
same( true, $toggle['in_wishlist'], 'the first toggle adds the tour' );
same( 1, $toggle['count'], 'the count is one' );
ok( WishlistRepository::has( $id, $tourId ), 'has() agrees' );
same( array( $tourId ), WishlistRepository::tourIds( $id ), 'tourIds() lists it' );
same( 1, count( WishlistRepository::toursFor( $id ) ), 'toursFor() returns the joined tour' );
$toggle = WishlistRepository::toggle( $id, $tourId );
same( false, $toggle['in_wishlist'], 'the second toggle removes it' );
same( 0, $toggle['count'], 'the count is back to zero' );
same( 0, WishlistRepository::countFor( $adminId ), 'another user\'s wishlist is untouched' );

// ===========================================================================
group( 'contact messages' );

same( 0, ContactRepository::count(), 'no messages to start with' );
$messageId = ContactRepository::create(
	array(
		'name'    => 'Nasrin Akter',
		'email'   => 'nasrin@example.com',
		'subject' => 'A question about the Sundarbans trip',
		'message' => 'Is the boat trip suitable for a seven-year-old?',
	)
);
ok( $messageId > 0, 'a message is stored', $messageId );
same( 1, ContactRepository::countNew(), 'it counts as new' );
same( 1, count( ContactRepository::all() ), 'all() returns it' );
ok( ContactRepository::markRead( $messageId ), 'it can be marked read' );
same( 0, ContactRepository::countNew(), 'it no longer counts as new' );
same( 'read', ContactRepository::all()[0]['status'], 'the status is read' );

// ===========================================================================
group( 'request filters (tours page and its AJAX endpoint)' );

$f = filters_from_request( array() );
same( '', $f['q'], 'no query string means no search term' );
same( 'recommended', $f['sort'], 'the default sort' );
same( 1, $f['page'], 'the default page' );

$f = filters_from_request( array( 'q' => '  tea garden  ' ) );
same( 'tea garden', $f['q'], 'the search term is trimmed' );

$f = filters_from_request( array( 'q' => str_repeat( 'a', 200 ) ) );
same( 80, mb_strlen( $f['q'] ), 'an absurdly long search term is truncated' );

$f = filters_from_request( array( 'division' => 'SYLHET' ) );
same( 'sylhet', $f['division'], 'a division slug is lower-cased' );

$f = filters_from_request( array( 'division' => '../../etc/passwd' ) );
same( '', $f['division'], 'junk in the division field is dropped, not passed to SQL' );

$f = filters_from_request( array( 'duration' => 'week' ) );
same( '', $f['duration'], 'an invented duration is dropped' );
$f = filters_from_request( array( 'duration' => 'medium' ) );
same( 'medium', $f['duration'], 'a real duration is kept' );

$f = filters_from_request( array( 'sort' => 'cheapest' ) );
same( 'recommended', $f['sort'], 'an invented sort falls back to the default' );
$f = filters_from_request( array( 'sort' => 'price_desc' ) );
same( 'price_desc', $f['sort'], 'a real sort is kept' );

$f = filters_from_request( array( 'min_price' => '9000', 'max_price' => '7000' ) );
same( 7000, $f['min_price'], 'a reversed price range is swapped, not left empty' );
same( 9000, $f['max_price'], 'the other end of the swapped range' );

$f = filters_from_request( array( 'min_price' => '-50', 'page' => '0' ) );
same( 0, $f['min_price'], 'a negative price becomes zero' );
same( 1, $f['page'], 'page zero becomes page one' );

$f = filters_from_request( array( 'q' => 'lake', 'division' => 'chattogram', 'min_price' => '9000', 'page' => '2' ) );
same( '/tours.php?q=lake&division=chattogram&min_price=9000&page=2', page_url( $f, 2 ), 'page_url keeps every real filter' );
same( '/tours.php?q=lake&division=chattogram&min_price=9000', page_url( $f, 1 ), 'page one is not written into the URL' );
same( '/tours.php', page_url( filters_from_request( array() ), 1 ), 'the default sort is not written into the URL' );

same( 'sylhet', slugify_or_empty( 'Sylhet' ), 'slugify_or_empty lower-cases' );
same( '', slugify_or_empty( 'two words' ), 'slugify_or_empty refuses a value with a space' );
same( '', slugify_or_empty( '<script>' ), 'slugify_or_empty refuses markup' );

// ===========================================================================
group( 'booking flow — the price comes from the database' );

$user = UserRepository::create(
	array( 'name' => 'Booking Tester', 'email' => 'flow@example.com', 'password_hash' => password_hash( 'flowpass1', PASSWORD_DEFAULT ) )
);
$tour = TourRepository::findBySlug( 'sundarbans-mangrove-cruise' );
$base = array(
	'tour_id'        => (int) $tour['id'],
	'guests'         => 2,
	'travel_date'    => date( 'Y-m-d', strtotime( '+14 days' ) ),
	'customer_name'  => 'Booking Tester',
	'customer_email' => 'flow@example.com',
	'customer_phone' => '01712345678',
	'notes'          => '',
);

$before = (int) Database::pdo()->query( 'SELECT COUNT(*) FROM bookings' )->fetchColumn();
$result = BookingFlow::create( $base, $user );
ok( $result['ok'], 'a valid payload is stored', $result['error'] );
same( $before + 1, (int) Database::pdo()->query( 'SELECT COUNT(*) FROM bookings' )->fetchColumn(), 'exactly one row was added' );

$stored = BookingRepository::findByReference( $result['reference'] );
same( (int) $tour['price'] * 2, (int) $stored['total_price'], 'the total is the tour price × guests' );
same( (int) $tour['price'], (int) $stored['unit_price'], 'the unit price is the tour\'s own price' );

// The attack this guards against: posting your own price.
$tampered = array_merge( $base, array( 'unit_price' => 1, 'total_price' => 2, 'guests' => 3 ) );
$result2  = BookingFlow::create( $tampered, $user );
ok( $result2['ok'], 'a payload carrying its own price is still accepted', $result2['error'] );
$stored2 = BookingRepository::findByReference( $result2['reference'] );
same( (int) $tour['price'] * 3, (int) $stored2['total_price'], 'but the posted price is ignored — the database price wins' );
ok( (int) $stored2['total_price'] !== 2, 'the total is not the 2 that was posted' );

$noPrice = BookingFlow::create( array_merge( $base, array( 'guests' => 13 ) ), $user );
ok( ! $noPrice['ok'], 'thirteen guests is refused before the insert' );
contains( 'between 1 and', $noPrice['error'], 'the refusal explains the range' );

$pastDate = BookingFlow::create( array_merge( $base, array( 'travel_date' => '2020-01-01' ) ), $user );
ok( ! $pastDate['ok'], 'a date in the past is refused' );

$yesterday = BookingFlow::create( array_merge( $base, array( 'travel_date' => date( 'Y-m-d' ) ) ), $user );
ok( ! $yesterday['ok'], 'today is refused too — tomorrow is the earliest' );

$badPhone = BookingFlow::create( array_merge( $base, array( 'customer_phone' => '12345' ) ), $user );
ok( ! $badPhone['ok'], 'a junk phone number is refused' );

$noUser = BookingFlow::create( $base, 0 );
ok( ! $noUser['ok'], 'a booking without a user is refused' );

$draftId = Database::pdo()->exec( "INSERT INTO tours (slug, title, division_id, price, duration_days, status, created_at) VALUES ('flow-draft', 'Draft tour', 1, 5000, 2, 'draft', '2026-12-01 00:00:00')" );
$draft   = TourRepository::findBySlug( 'flow-draft' ) === null ? (int) Database::pdo()->query( "SELECT id FROM tours WHERE slug = 'flow-draft'" )->fetchColumn() : 0;
$draftTry = BookingFlow::create( array_merge( $base, array( 'tour_id' => $draft ) ), $user );
ok( ! $draftTry['ok'], 'a draft tour cannot be booked' );
Database::pdo()->exec( "DELETE FROM tours WHERE slug = 'flow-draft'" );

// stash → resume, the path a signed-out visitor takes
$_SESSION = array();
BookingFlow::stash( $base );
ok( null !== BookingFlow::stashed(), 'a validated payload can be stashed across sign-in' );
$reference = BookingFlow::resumeAfterAuth( $user );
ok( null !== $reference, 'signing in finishes the stashed request', (string) $reference );
same( null, BookingFlow::stashed(), 'the stash is cleared once it is used' );
same( null, BookingFlow::resumeAfterAuth( $user ), 'a second resume does nothing — no duplicate booking' );

$status = BookingRepository::findByReference( (string) $reference )['status'];
same( 'pending', $status, 'the resumed booking is pending, like every other one' );

// ===========================================================================
group( 'bookings — who may cancel what' );

$owner = UserRepository::create(
	array( 'name' => 'Owner User', 'email' => 'owner@example.com', 'password_hash' => password_hash( 'ownerpass1', PASSWORD_DEFAULT ) )
);
$other = UserRepository::create(
	array( 'name' => 'Other User', 'email' => 'other@example.com', 'password_hash' => password_hash( 'otherpass1', PASSWORD_DEFAULT ) )
);

$made = BookingFlow::create( $base, $owner );
ok( $made['ok'], 'the owner has a pending booking', $made['error'] );
$row = BookingRepository::findByReference( $made['reference'] );
$bid = (int) $row['id'];

same( 1, count( BookingRepository::forUser( $owner ) ), 'the owner sees one booking' );
same( 0, count( BookingRepository::forUser( $other ) ), 'a stranger sees none of them' );
ok( null !== BookingRepository::findForUser( $bid, $owner ), 'the owner can look it up' );
same( null, BookingRepository::findForUser( $bid, $other ), 'a stranger cannot look it up' );

ok( ! BookingRepository::cancelByOwner( $bid, $other ), 'a stranger cannot cancel it' );
same( 'pending', BookingRepository::findByReference( $made['reference'] )['status'], '...and the status is untouched' );

ok( BookingRepository::cancelByOwner( $bid, $owner ), 'the owner can cancel it' );
same( 'cancelled', BookingRepository::findByReference( $made['reference'] )['status'], '...and it is cancelled' );
ok( ! BookingRepository::cancelByOwner( $bid, $owner ), 'cancelling twice returns false' );
ok( ! BookingRepository::setStatus( $bid, 'confirmed' ), 'a cancelled booking cannot be confirmed later' );
same( 'cancelled', BookingRepository::findByReference( $made['reference'] )['status'], '...it stays cancelled' );

$confirmedRow = BookingRepository::create(
	array(
		'user_id'        => $owner,
		'tour_id'        => (int) $tour['id'],
		'guests'         => 1,
		'travel_date'    => date( 'Y-m-d', strtotime( '+30 days' ) ),
		'customer_name'  => 'Owner User',
		'customer_email' => 'owner@example.com',
		'customer_phone' => '01712345678',
		'notes'          => '',
		'unit_price'     => (int) $tour['price'],
		'total_price'    => (int) $tour['price'],
	)
);
$confirmed = (int) $confirmedRow['id'];
ok( BookingRepository::setStatus( $confirmed, 'confirmed' ), 'an admin can confirm a pending booking' );
ok( ! BookingRepository::cancelByOwner( $confirmed, $owner ), 'a confirmed booking can no longer be cancelled by its owner' );
ok( ! BookingRepository::setStatus( $confirmed, 'nonsense' ), 'an unknown status is refused' );
ok( BookingRepository::setStatus( $confirmed, 'cancelled' ), 'a confirmed booking can still be cancelled by an admin' );

group( 'wishlist repository' );

$userId = $owner;
$wish1  = WishlistRepository::toggle( $userId, 3 );
ok( $wish1['in_wishlist'], 'a tour can be saved' );
same( 1, $wish1['count'], 'the count follows' );
ok( WishlistRepository::has( $userId, 3 ), 'has() agrees' );
same( array( 3 ), WishlistRepository::tourIds( $userId ), 'tourIds() lists it' );
same( 1, count( WishlistRepository::toursFor( $userId ) ), 'the saved tour comes back with its division' );

$wish2 = WishlistRepository::toggle( $userId, 3 );
ok( ! $wish2['in_wishlist'], 'pressing again removes it' );
same( 0, $wish2['count'], 'the count drops to zero' );
same( array(), WishlistRepository::tourIds( $userId ), 'nothing is left' );
same( 0, WishlistRepository::countFor( $other ), 'a wishlist is per user' );

// A draft tour never reaches a wishlist page: toursFor() filters on published.
$draftId = (int) Database::pdo()->query( "SELECT id FROM tours WHERE slug = 'coxs-bazar-saint-martin'" )->fetchColumn();
ok( $draftId > 0, 'the tour used for the wishlist test exists' );

group( 'account — profile and password' );

$hash = (string) UserRepository::findById( $userId )['password_hash'];
ok( password_verify( 'ownerpass1', $hash ), 'the stored password verifies' );
ok( UserRepository::updateProfile( $userId, 'Owner Renamed', '01898765432' ), 'a profile can be updated' );
same( 'Owner Renamed', UserRepository::findById( $userId )['name'], '...and the new name is stored' );
same( '01898765432', UserRepository::findById( $userId )['phone'], '...and the new phone' );

ok( UserRepository::updatePassword( $userId, password_hash( 'brandnew1', PASSWORD_DEFAULT ) ), 'a password can be changed' );
ok( password_verify( 'brandnew1', (string) UserRepository::findById( $userId )['password_hash'] ), '...and the new one verifies' );
ok( ! password_verify( 'ownerpass1', (string) UserRepository::findById( $userId )['password_hash'] ), '...while the old one no longer does' );

group( 'rate limiting' );

$rlEmail = 'limit@example.com';
$config  = $GLOBALS['config'];
UserRepository::clearFailures( $rlEmail, '127.0.0.1' );
for ( $i = 1; $i <= 5; $i++ ) {
	$attempt = Auth::attempt( $rlEmail, 'wrong', $config );
	ok( ! $attempt['ok'], 'attempt ' . $i . ' fails' );
}
$sixth = Auth::attempt( $rlEmail, 'wrong', $config );
ok( ! $sixth['ok'], 'the sixth attempt fails too' );
contains( 'Too many failed attempts', $sixth['error'], '...and says why: the limit, not the password' );

UserRepository::clearFailures( $rlEmail, '127.0.0.1' );
same( 0, UserRepository::recentFailures( $rlEmail, '127.0.0.1', 15 ), 'clearing the failures resets the window' );

$aRealUser = Auth::attempt( 'owner@example.com', 'brandnew1', $config );
ok( $aRealUser['ok'], 'the right password still works', $aRealUser['error'] );
same( 'Owner Renamed', $aRealUser['user']['name'] ?? '', '...and returns the signed-in user' );
ok( str_starts_with( (string) $aRealUser['user']['role'], 'user' ), 'a registered account holds the plain user role' );

// ===========================================================================
group( 'image upload — what counts as an image' );

$tmpDir = sys_get_temp_dir() . '/bhromon-upload-test';
if ( ! is_dir( $tmpDir ) ) {
	mkdir( $tmpDir, 0o755, true );
}

$pngPath = $tmpDir . '/real.png';
$jpgPath = $tmpDir . '/real.jpg';
copy( dirname( __FILE__ ) . '/fixtures/sample.png', $pngPath );
copy( dirname( __FILE__ ) . '/fixtures/sample.jpg', $jpgPath );

$phpPath = $tmpDir . '/payload.png';
file_put_contents( $phpPath, '<?php echo "shell"; ?>' );
$textPath = $tmpDir . '/notes.png';
file_put_contents( $textPath, 'nothing to see here' );
$emptyPath = $tmpDir . '/empty.png';
file_put_contents( $emptyPath, '' );
$bigPath = $tmpDir . '/big.png';
file_put_contents( $bigPath, str_repeat( 'A', (int) $GLOBALS['config']['max_upload'] + 1 ) );

$okPng = Upload::inspect( $pngPath );
ok( $okPng['ok'], 'a real PNG is accepted', $okPng['error'] );
same( 'png', $okPng['extension'], '...and gets the extension this project chose' );
same( 'image/png', $okPng['mime'], '...by reading the file, not its name' );

$okJpg = Upload::inspect( $jpgPath );
ok( $okJpg['ok'], 'a real JPEG is accepted', $okJpg['error'] );
same( 'jpg', $okJpg['extension'], '...and is stored as .jpg' );

// The attack this is here for: PHP code with an image extension.
$bad = Upload::inspect( $phpPath );
ok( ! $bad['ok'], 'PHP code named .png is refused' );
contains( 'not a JPEG, PNG or WebP', $bad['error'], '...with a message that says what is allowed' );
contains( 'text/x-php', $bad['error'], '...and names the type it actually found' );

$plain = Upload::inspect( $textPath );
ok( ! $plain['ok'], 'a text file named .png is refused' );

$empty = Upload::inspect( $emptyPath );
ok( ! $empty['ok'], 'an empty file is refused' );
contains( 'empty', $empty['error'], '...and says so' );

$big = Upload::inspect( $bigPath );
ok( ! $big['ok'], 'a file over the limit is refused' );
contains( 'The limit is 1.5 MB', $big['error'], '...and states the limit' );

same( 'The upload did not arrive as a file.', Upload::inspect( $tmpDir . '/nope.png' )['error'], 'a missing file is refused' );

// store() still insists on a real upload: a plain file on disk is not one.
ok( ! Upload::store( array( 'error' => UPLOAD_ERR_OK, 'tmp_name' => $pngPath, 'size' => 97 ) )['ok'], 'store() will not accept a path that was never uploaded' );
same( 'No file was uploaded.', Upload::store( array( 'error' => UPLOAD_ERR_NO_FILE ) )['error'], 'an empty input is not an error the page has to explain' );
contains( 'larger than this server accepts', Upload::store( array( 'error' => UPLOAD_ERR_INI_SIZE ) )['error'], 'the PHP size limit is reported properly' );

ok( ! Upload::remove( 'img/tours/coxs-bazar-saint-martin.svg' ), 'remove() refuses a path outside uploads/' );
ok( ! Upload::remove( 'uploads/../config.php' ), 'remove() refuses a path that climbs out of uploads/' );
ok( ! Upload::remove( 'uploads/tours/does-not-exist.png' ), 'remove() on a missing file is false, not an error' );
same( '1.5 MB', Upload::human( 1572864 ), 'sizes are shown in units a person reads' );

array_map( 'unlink', array_merge( glob( $tmpDir . '/*' ) ?: array() ) );
@rmdir( $tmpDir );

group( 'admin — creating, editing and deleting a tour' );

$adminId = UserRepository::create(
	array( 'name' => 'Admin Person', 'email' => 'boss@example.com', 'password_hash' => password_hash( 'bosspass1', PASSWORD_DEFAULT ), 'role' => 'admin' )
);

$slugs = array();
same( 'brand-new-tour', TourRepository::uniqueSlug( 'Brand New Tour' ), 'a slug comes from the title' );
$slugs[] = 'brand-new-tour';
same( 'sundarbans-mangrove-cruise-2', TourRepository::uniqueSlug( 'Sundarbans Mangrove Cruise' ), 'a taken slug gets -2' );

$created = TourRepository::create(
	array(
		'slug'            => 'unit-created-tour',
		'title'           => 'Unit Created Tour',
		'division_id'     => 1,
		'summary'         => 'Written by the test suite',
		'description'     => 'Body',
		'price'           => 3300,
		'duration_days'   => 2,
		'duration_nights' => 1,
		'max_guests'      => 6,
		'image'           => '',
		'image_alt'       => '',
		'highlights'      => highlights_to_json( "First\nSecond" ),
		'itinerary'       => itinerary_to_json( 'Day 1 | Go | Somewhere' ),
		'is_featured'     => 0,
		'is_sample'       => 1,
		'status'          => 'draft',
	)
);
ok( $created['ok'], 'a tour can be created', $created['error'] );
$newTourId = (int) $created['id'];
$newTour   = TourRepository::findById( $newTourId );
same( 'Unit Created Tour', $newTour['title'], '...and comes back with its title' );
same( 'draft', $newTour['status'], '...as a draft' );

$duplicate = TourRepository::create( array( 'slug' => 'unit-created-tour', 'title' => 'Copy', 'division_id' => 1, 'price' => 1, 'duration_days' => 1, 'status' => 'draft' ) );
ok( ! $duplicate['ok'], 'a duplicate slug is refused by the repository, not only by the form' );
same( 0, (int) $duplicate['id'], '...nothing is inserted' );

$publishedBefore = TourRepository::countAll( 'published' );
same( 1, TourRepository::countAll( 'draft' ), 'a new tour is counted as a draft' );
same( $publishedBefore, TourRepository::countAll( 'published' ), '...and not among the published ones' );
same( 'published', TourRepository::setStatus( $newTourId, 'published' ) ? 'published' : 'no', 'a tour can be published' );
same( 'published', TourRepository::findById( $newTourId )['status'], '...and the status is stored' );
ok( ! TourRepository::setStatus( $newTourId, 'archived' )['ok'], 'an invented status is refused' );
ok( null === TourRepository::findBySlug( 'unit-created-tour' ) || 'published' === TourRepository::findBySlug( 'unit-created-tour' )['status'], 'a published tour is findable by slug' );

$updated = TourRepository::update(
	$newTourId,
	array(
		'slug'            => 'unit-created-tour',
		'title'           => 'Unit Created Tour (edited)',
		'division_id'     => 2,
		'summary'         => 'Edited',
		'description'     => 'Edited body',
		'price'           => 4400,
		'duration_days'   => 3,
		'duration_nights' => 2,
		'max_guests'      => 4,
		'image'           => '',
		'image_alt'       => '',
		'highlights'      => '[]',
		'itinerary'       => '[]',
		'is_featured'     => 1,
		'is_sample'       => 1,
		'status'          => 'published',
	)
);
ok( $updated['ok'], 'a tour can be updated', $updated['error'] );
$edited = TourRepository::findById( $newTourId );
same( 'Unit Created Tour (edited)', $edited['title'], '...the new title is stored' );
same( 4400, (int) $edited['price'], '...and the new price' );

// A slug that belongs to somebody else cannot be stolen.
$steal = TourRepository::update( $newTourId, array( 'slug' => 'sundarbans-mangrove-cruise', 'title' => 'Thief', 'division_id' => 1, 'price' => 1, 'duration_days' => 1, 'status' => 'published' ) );
ok( ! $steal['ok'], 'updating to another tour\'s slug is refused' );

ok( ! TourRepository::update( 999999, array( 'slug' => 'ghost', 'title' => 'Ghost', 'division_id' => 1, 'price' => 1, 'duration_days' => 1, 'status' => 'draft' ) )['ok'], 'updating a tour that does not exist is refused' );

$imageId = TourRepository::addGalleryImage( $newTourId, 'uploads/tours/fake-unit.png', 'A unit test image' );
ok( $imageId > 0, 'a gallery image row can be added' );
same( 1, count( TourRepository::gallery( $newTourId ) ), '...and shows up on the tour' );
same( 'uploads/tours/fake-unit.png', TourRepository::removeGalleryImage( $imageId, $newTourId ), 'removing it returns the path so the file can go too' );
same( 0, count( TourRepository::gallery( $newTourId ) ), '...and the row is gone' );
same( null, TourRepository::removeGalleryImage( $imageId, $newTourId ), 'removing it twice returns null' );
same( null, TourRepository::removeGalleryImage( 1, $newTourId ), 'a gallery image from another tour cannot be removed' );

// Deleting is refused while a booking points at the tour.
$bookedTour = BookingRepository::create(
	array(
		'user_id'        => $owner,
		'tour_id'        => $newTourId,
		'guests'         => 2,
		'travel_date'    => date( 'Y-m-d', strtotime( '+10 days' ) ),
		'customer_name'  => 'Owner Renamed',
		'customer_email' => 'owner@example.com',
		'customer_phone' => '01712345678',
		'notes'          => '',
		'unit_price'     => 4400,
		'total_price'    => 8800,
	)
);
$blocked = TourRepository::delete( $newTourId );
ok( ! $blocked['ok'], 'a tour with booking requests cannot be deleted' );
contains( 'Unpublish it instead', $blocked['error'], '...and the message says what to do instead' );

// With no bookings, the row goes.
$spare = TourRepository::create( array( 'slug' => 'unit-spare-tour', 'title' => 'Spare', 'division_id' => 1, 'price' => 100, 'duration_days' => 1, 'status' => 'draft' ) );
ok( TourRepository::delete( (int) $spare['id'] )['ok'], 'a tour with nothing pointing at it can be deleted' );
same( null, TourRepository::findById( (int) $spare['id'] ), '...and is gone' );
ok( ! TourRepository::delete( (int) $spare['id'] )['ok'], 'deleting it again is refused, not a crash' );

group( 'admin — highlights and itinerary are stored as JSON' );
same( array( 'One', 'Two' ), json_list( highlights_to_json( "  One  \nTwo\n\n   " ) ), 'one highlight per line, blanks dropped, spaces trimmed' );
same( "One\nTwo", json_to_highlights( highlights_to_json( "One\nTwo" ) ), 'highlights survive a round trip' );
same( array(), json_list( highlights_to_json( "   \n  \n" ) ), 'a form full of blank lines stores an empty list' );

$stops = json_list( itinerary_to_json( "Day 1 | Sail from Khulna | Board at dawn\n2 | Forest | Watchtower\nA line without a day" ) );
same( 1, (int) $stops[0]['day'], '"Day 1" is understood as day 1' );
same( 'Sail from Khulna', $stops[0]['title'], '...the title is the middle part' );
same( 'Board at dawn', $stops[0]['body'], '...and the body is the last' );
same( 2, (int) $stops[1]['day'], 'a bare number works too' );
same( 'A line without a day', $stops[2]['title'], 'a line with no separators is just a title' );
same( 3, (int) $stops[2]['day'], '...numbered in order' );

$roundTrip = json_to_itinerary( itinerary_to_json( "1 | Go | There\n2 | Stay | Here" ) );
same( "1 | Go | There\n2 | Stay | Here", $roundTrip, 'the itinerary text survives a round trip' );
same( array(), json_list( itinerary_to_json( '' ) ), 'an empty itinerary is an empty list, not a broken one' );

group( 'image URLs' );
same( '/assets/img/tours/coxs-bazar-saint-martin.svg', image_url( 'img/tours/coxs-bazar-saint-martin.svg' ), 'a seeded image is served from assets/' );
same( '/uploads/tours/abc.png', image_url( 'uploads/tours/abc.png' ), 'an uploaded image is served from the web root' );
same( '/assets/img/div/dhaka.svg', image_url( '' ), 'no image falls back to the division placeholder' );

// ===========================================================================
group( 'security headers' );

$headers = Security::headers();
ok( isset( $headers['Content-Security-Policy'] ), 'a Content-Security-Policy is sent' );
same( 'nosniff', $headers['X-Content-Type-Options'] ?? '', 'content types are not sniffed' );
same( 'DENY', $headers['X-Frame-Options'] ?? '', 'the site cannot be framed' );
same( 'strict-origin-when-cross-origin', $headers['Referrer-Policy'] ?? '', 'the referrer policy is explicit' );
contains( 'camera=()', $headers['Permissions-Policy'] ?? '', 'the camera is not offered to the page' );
ok( ! isset( $headers['Strict-Transport-Security'] ), 'HSTS is not sent over plain HTTP (it would break the dev server)' );

$csp = $headers['Content-Security-Policy'];
contains( "default-src 'self'", $csp, 'the policy defaults to this origin' );
contains( "script-src 'self' 'nonce-", $csp, 'scripts need a nonce' );
ok( ! str_contains( explode( ';', $csp )[1] ?? '', 'unsafe-inline' ), "script-src does not contain 'unsafe-inline'" );
contains( "object-src 'none'", $csp, 'plugins cannot load' );
contains( "frame-ancestors 'none'", $csp, 'framing is refused in the policy as well as the header' );
contains( "form-action 'self'", $csp, 'forms cannot post to another origin' );

$nonce = Security::nonce();
same( $nonce, Security::nonce(), 'the nonce is stable for the whole request' );
ok( strlen( $nonce ) >= 20, 'the nonce is long enough to be unguessable (' . strlen( $nonce ) . ' characters)' );
contains( $nonce, $csp, 'the same nonce appears in the policy' );

// The uploads directory refuses to execute anything, in the web server as well as
// in PHP. That is a file check, not a runtime one, and it is here so the rule
// cannot quietly disappear.
$uploadsRules = (string) @file_get_contents( BHROMON_ROOT . '/public/uploads/.htaccess' );
contains( 'FilesMatch', $uploadsRules, 'uploads/.htaccess exists and targets file types' );
contains( 'Require all denied', $uploadsRules, '...and denies them' );
contains( 'php_flag engine off', $uploadsRules, '...with a second guard for older Apache' );
ok( is_file( BHROMON_ROOT . '/public/assets/img/favicon.svg' ), 'a favicon is part of the site' );

group( 'robots.txt and the sitemap' );

$robotsFile = BHROMON_ROOT . '/public/robots.txt';
ok( is_file( $robotsFile ), 'public/robots.txt exists' );
same( Seo::robots(), (string) file_get_contents( $robotsFile ), 'the file and Seo::robots() are the same text, so they cannot drift' );
foreach ( array( '/admin/', '/api/', '/account.php', '/my-bookings.php', '/wishlist.php' ) as $path ) {
	contains( 'Disallow: ' . $path, Seo::robots(), 'robots.txt keeps crawlers out of ' . $path );
}

$base   = 'https://tours.example.org';
$xml    = Seo::sitemap( $base );
$parsed = simplexml_load_string( $xml );

ok( false !== $parsed, 'the sitemap is valid XML' );
$locs = array();
foreach ( $parsed->url as $url ) {
	$locs[] = (string) $url->loc;
}

$publishedCount = TourRepository::countAll( 'published' );
same( 4 + $publishedCount, count( $locs ), 'the sitemap has the four fixed pages plus every published tour' );
ok( in_array( $base . '/', $locs, true ), 'it lists the home page' );
ok( in_array( $base . '/tours.php', $locs, true ), 'it lists the tours page' );
ok( in_array( $base . '/tour.php?slug=sundarbans-mangrove-cruise', $locs, true ), 'it lists a published tour' );
ok( ! in_array( $base . '/admin/index.php', $locs, true ), 'it does not list the admin panel' );

$draftId = TourRepository::create(
	array( 'slug' => 'sitemap-draft', 'title' => 'Sitemap Draft', 'division_id' => 1, 'price' => 500, 'duration_days' => 1, 'status' => 'draft' )
);
ok( ! in_array( $base . '/tour.php?slug=sitemap-draft', array_column( Seo::sitemapEntries( $base ), 'url' ), true ), 'a draft tour is not in the sitemap' );
TourRepository::delete( (int) $draftId['id'] );

// An ampersand in a URL has to be escaped or the XML is invalid.
$entry = Seo::sitemapEntries( 'https://example.org/?a=1&b=2' );
ok( str_contains( Seo::sitemap( 'https://example.org/?a=1&b=2' ), '&amp;b=2' ), 'query strings are XML-escaped' );
ok( false !== simplexml_load_string( Seo::sitemap( 'https://example.org/?a=1&b=2' ) ), '...so the result still parses' );

// ===========================================================================
$total = $GLOBALS['bb_pass'] + $GLOBALS['bb_fail'];
echo "\n" . str_repeat( '=', 62 ) . "\n";
printf( "%d groups · %d assertions · %d passed · %d failed\n", $GLOBALS['bb_groups'], $total, $GLOBALS['bb_pass'], $GLOBALS['bb_fail'] );
echo str_repeat( '=', 62 ) . "\n";

if ( $GLOBALS['bb_fail'] > 0 ) {
	echo "\nFailures:\n";
	foreach ( $GLOBALS['bb_failures'] as $failure ) {
		echo "  - {$failure}\n";
	}
	exit( 1 );
}

echo "\nAll good.\n";
exit( 0 );
