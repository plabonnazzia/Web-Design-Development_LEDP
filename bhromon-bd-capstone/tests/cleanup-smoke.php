<?php

/**
 * Removes the rows tests/smoke.sh creates in the development database.
 *
 * What it touches, and nothing else:
 *
 *   - accounts whose email ends @test.example, and their rate-limit rows;
 *   - their booking requests and contact messages;
 *   - tours whose slug starts with `smoke-`, the gallery rows pointing at them,
 *     and the image files those rows used.
 *
 * So the smoke test can be run against a database you care about without it
 * destroying data. It prints what it removed.
 *
 *   php tests/cleanup-smoke.php
 */

declare( strict_types=1 );

require dirname( __DIR__ ) . '/src/bootstrap.php';

if ( PHP_SAPI !== 'cli' ) {
	http_response_code( 404 );
	exit;
}

$pdo = Database::pdo();

// The files that belong to the smoke tours, collected before the rows go.
$statement = $pdo->query(
	"SELECT t.image AS path FROM tours t WHERE t.slug LIKE 'smoke-%' AND t.image != ''
	 UNION
	 SELECT gi.path AS path FROM tour_images gi
	 JOIN tours t ON t.id = gi.tour_id
	 WHERE t.slug LIKE 'smoke-%'"
);
$files = $statement === false ? array() : array_map( 'strval', $statement->fetchAll( PDO::FETCH_COLUMN ) );

$users    = (int) $pdo->query( "SELECT COUNT(*) FROM users WHERE email LIKE '%@test.example'" )->fetchColumn();
$bookings = (int) $pdo->query( "SELECT COUNT(*) FROM bookings WHERE customer_email LIKE '%@test.example'" )->fetchColumn();
$tours    = (int) $pdo->query( "SELECT COUNT(*) FROM tours WHERE slug LIKE 'smoke-%'" )->fetchColumn();

// Bookings first: tours are protected by a RESTRICT foreign key, on purpose.
$pdo->exec( "DELETE FROM bookings WHERE customer_email LIKE '%@test.example'" );
$pdo->exec( "DELETE FROM bookings WHERE tour_id IN (SELECT id FROM tours WHERE slug LIKE 'smoke-%')" );
$pdo->exec( "DELETE FROM wishlist WHERE user_id IN (SELECT id FROM users WHERE email LIKE '%@test.example')" );
$pdo->exec( "DELETE FROM tour_images WHERE tour_id IN (SELECT id FROM tours WHERE slug LIKE 'smoke-%')" );
$pdo->exec( "DELETE FROM tours WHERE slug LIKE 'smoke-%'" );
$pdo->exec( "DELETE FROM users WHERE email LIKE '%@test.example'" );
$pdo->exec( "DELETE FROM login_attempts WHERE email LIKE '%@test.example'" );
$pdo->exec( "DELETE FROM contact_messages WHERE email LIKE '%@test.example'" );

$removed = 0;
foreach ( $files as $file ) {
	if ( Upload::remove( $file ) ) {
		$removed++;
	}
}

printf( "  cleaned up: %d account(s), %d booking row(s), %d smoke tour(s), %d image file(s)\n", $users, $bookings, $tours, $removed );
printf(
	"  users now: %d · tours now: %d · bookings now: %d\n",
	UserRepository::count(),
	TourRepository::countAll(),
	(int) $pdo->query( 'SELECT COUNT(*) FROM bookings' )->fetchColumn()
);
