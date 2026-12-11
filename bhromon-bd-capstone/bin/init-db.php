<?php

/**
 * Create the SQLite database from database/schema.sql and load database/seed.sql.
 *
 *   php bin/init-db.php            # create if missing, seed if empty
 *   php bin/init-db.php --fresh    # delete the file and start again
 *   php bin/init-db.php --no-seed  # structure only, no sample data
 *
 * Safe to run twice: schema.sql uses CREATE TABLE IF NOT EXISTS, and the seed is
 * only loaded when --fresh is given or the database has no divisions yet.
 */

declare( strict_types=1 );

if ( PHP_SAPI !== 'cli' ) {
	http_response_code( 404 );
	exit;
}

require dirname( __DIR__ ) . '/src/bootstrap.php';

$fresh  = in_array( '--fresh', $argv, true );
$seed   = ! in_array( '--no-seed', $argv, true );
$dbPath = (string) $config['database'];

echo "database: {$dbPath}\n";

if ( $fresh && is_file( $dbPath ) ) {
	// bootstrap already opened a connection to this file, so deleting it leaves
	// that handle pointing at a deleted inode and the next write fails with
	// "disk I/O error". Re-open on the new, empty file.
	unlink( $dbPath );
	Database::usePdo( Database::make( 'sqlite:' . $dbPath ) );
	echo "  deleted the old file (--fresh)\n";
}

try {
	$statements = Database::runSqlFile( BHROMON_ROOT . '/database/schema.sql' );
	echo "  schema: {$statements} statements\n";
} catch ( Throwable $error ) {
	fwrite( STDERR, '  schema failed: ' . $error->getMessage() . "\n" );
	exit( 1 );
}

// "Is this a new database?" is decided by the data, not by the file: opening a
// SQLite path creates the file, and bootstrap.php has already opened it by the
// time this runs — so is_file() would always say yes and a fresh clone would get
// an empty database with no seed. Divisions are never deleted by the application,
// so an empty divisions table is a reliable "nothing here yet".
$isEmpty = (int) Database::pdo()->query( 'SELECT COUNT(*) FROM divisions' )->fetchColumn() === 0;

if ( $seed && ( $fresh || $isEmpty ) ) {
	try {
		$statements = Database::runSqlFile( BHROMON_ROOT . '/database/seed.sql' );
		echo "  seed: {$statements} statements (SAMPLE DATA — see database/seed.sql)\n";
	} catch ( Throwable $error ) {
		fwrite( STDERR, '  seed failed: ' . $error->getMessage() . "\n" );
		exit( 1 );
	}
} elseif ( $seed ) {
	echo "  seed skipped: this database already has data. Use --fresh to rebuild it from scratch.\n";
}

$tables = Database::tableNames();
echo '  tables: ' . implode( ', ', $tables ) . "\n";
printf(
	"  tours: %d (%d published, %d featured) · divisions: %d · users: %d\n",
	(int) Database::pdo()->query( 'SELECT COUNT(*) FROM tours' )->fetchColumn(),
	(int) Database::pdo()->query( "SELECT COUNT(*) FROM tours WHERE status = 'published'" )->fetchColumn(),
	(int) Database::pdo()->query( 'SELECT COUNT(*) FROM tours WHERE is_featured = 1' )->fetchColumn(),
	(int) Database::pdo()->query( 'SELECT COUNT(*) FROM divisions' )->fetchColumn(),
	(int) Database::pdo()->query( 'SELECT COUNT(*) FROM users' )->fetchColumn()
);

if ( 0 === UserRepository::countAdmins() ) {
	echo "\nNo administrator yet. Create one with:\n  php bin/create-admin.php\n";
}
