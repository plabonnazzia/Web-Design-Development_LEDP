<?php

/**
 * One PDO connection, created in one place, with the flags this project relies
 * on: exceptions on error, associative fetches, and emulated prepares OFF so a
 * prepared statement is really prepared.
 */

declare( strict_types=1 );

final class Database {

	private static ?PDO $pdo = null;

	private function __construct() {
	}

	/**
	 * @param array<string,mixed> $config
	 */
	public static function connect( array $config ): PDO {
		if ( null !== self::$pdo ) {
			return self::$pdo;
		}

		$path = (string) ( $config['database'] ?? '' );
		if ( '' === $path ) {
			throw new RuntimeException( 'No database path in config.' );
		}

		// tests/run.php sets this: a database that lives only for the request.
		if ( 'sqlite::memory:' === $path || ':memory:' === $path ) {
			self::$pdo = self::make( 'sqlite::memory:' );

			return self::$pdo;
		}

		$directory = dirname( $path );
		if ( ! is_dir( $directory ) ) {
			mkdir( $directory, 0o775, true );
		}

		self::$pdo = self::make( 'sqlite:' . $path );

		return self::$pdo;
	}

	/**
	 * Build a fresh connection from a DSN. tests/run.php uses 'sqlite::memory:'
	 * so the whole suite can run against a database that is thrown away.
	 */
	public static function make( string $dsn ): PDO {
		$pdo = new PDO(
			$dsn,
			null,
			null,
			array(
				PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
				PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
				PDO::ATTR_EMULATE_PREPARES   => false,
			)
		);

		// SQLite needs foreign keys switched on per connection.
		$pdo->exec( 'PRAGMA foreign_keys = ON' );
		$pdo->exec( 'PRAGMA busy_timeout = 5000' );

		return $pdo;
	}

	public static function pdo(): PDO {
		if ( null === self::$pdo ) {
			throw new RuntimeException( 'Database::connect() has not run yet.' );
		}

		return self::$pdo;
	}

	/**
	 * Used by the test harness and by bin/init-db.php.
	 */
	public static function usePdo( PDO $pdo ): void {
		self::$pdo = $pdo;
	}

	/**
	 * Run a .sql file (schema.sql, seed.sql) and return how many statements ran.
	 *
	 * Statements are split by a tokeniser rather than by `explode(';')`, because
	 * the seed data genuinely contains semicolons inside text — "A slow day south
	 * of town; sunset from the hill" — and splitting naively truncates the file
	 * halfway through a sentence. The tokeniser tracks single-quoted strings
	 * (including the '' escape) and skips -- comments.
	 */
	public static function runSqlFile( string $path ): int {
		if ( ! is_file( $path ) ) {
			throw new RuntimeException( 'SQL file not found: ' . $path );
		}

		$executed = 0;
		foreach ( self::splitStatements( (string) file_get_contents( $path ) ) as $statement ) {
			self::pdo()->exec( $statement );
			++$executed;
		}

		return $executed;
	}

	/**
	 * Split SQL text into statements, respecting quoted strings and -- comments.
	 *
	 * @return list<string>
	 */
	public static function splitStatements( string $sql ): array {
		$statements = array();
		$current    = '';
		$inString   = false;
		$length     = strlen( $sql );

		for ( $i = 0; $i < $length; $i++ ) {
			$char = $sql[ $i ];
			$next = $i + 1 < $length ? $sql[ $i + 1 ] : '';

			if ( $inString ) {
				$current .= $char;
				if ( "'" === $char ) {
					if ( "'" === $next ) {
						// Escaped quote inside a string: consume both.
						$current .= $next;
						++$i;
					} else {
						$inString = false;
					}
				}
				continue;
			}

			// Outside a string: -- to end of line is a comment.
			if ( '-' === $char && '-' === $next ) {
				while ( $i < $length && "\n" !== $sql[ $i ] ) {
					++$i;
				}
				$current .= "\n";
				continue;
			}

			if ( "'" === $char ) {
				$inString = true;
				$current .= $char;
				continue;
			}

			if ( ';' === $char ) {
				$trimmed = trim( $current );
				if ( '' !== $trimmed ) {
					$statements[] = $trimmed;
				}
				$current = '';
				continue;
			}

			$current .= $char;
		}

		$trimmed = trim( $current );
		if ( '' !== $trimmed ) {
			$statements[] = $trimmed;
		}

		return $statements;
	}

	/**
	 * Does this table exist? Used by bin/init-db.php and by the admin dashboard.
	 */
	public static function hasTable( string $table ): bool {
		$statement = self::pdo()->prepare(
			"SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = :name"
		);
		$statement->execute( array( ':name' => $table ) );

		return (int) $statement->fetchColumn() > 0;
	}

	public static function tableNames(): array {
		return self::pdo()->query(
			"SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name"
		)->fetchAll( PDO::FETCH_COLUMN );
	}
}
