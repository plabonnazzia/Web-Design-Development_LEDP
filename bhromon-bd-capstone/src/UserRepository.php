<?php

/**
 * Everything that reads or writes the `users` and `login_attempts` tables.
 *
 * Prepared statements throughout, including for values that "cannot" be user
 * input, because the day one of them becomes user input nobody will remember to
 * change it.
 */

declare( strict_types=1 );

final class UserRepository {

	/**
	 * @param array{name:string,email:string,password_hash:string,phone?:string,role?:string} $data
	 */
	public static function create( array $data ): int {
		$statement = Database::pdo()->prepare(
			'INSERT INTO users (name, email, password_hash, phone, role, created_at)
			 VALUES (:name, :email, :password_hash, :phone, :role, :created_at)'
		);

		$statement->execute(
			array(
				':name'          => $data['name'],
				':email'         => strtolower( $data['email'] ),
				':password_hash' => $data['password_hash'],
				':phone'         => $data['phone'] ?? '',
				':role'          => $data['role'] ?? 'user',
				':created_at'    => now(),
			)
		);

		return (int) Database::pdo()->lastInsertId();
	}

	/**
	 * @return array<string,mixed>|null
	 */
	public static function findByEmail( string $email ): ?array {
		$statement = Database::pdo()->prepare( 'SELECT * FROM users WHERE email = :email LIMIT 1' );
		$statement->execute( array( ':email' => strtolower( trim( $email ) ) ) );
		$row = $statement->fetch();

		return is_array( $row ) ? $row : null;
	}

	/**
	 * @return array<string,mixed>|null
	 */
	public static function findById( int $id ): ?array {
		$statement = Database::pdo()->prepare( 'SELECT * FROM users WHERE id = :id LIMIT 1' );
		$statement->execute( array( ':id' => $id ) );
		$row = $statement->fetch();

		return is_array( $row ) ? $row : null;
	}

	public static function updateProfile( int $id, string $name, string $phone ): bool {
		$statement = Database::pdo()->prepare(
			'UPDATE users SET name = :name, phone = :phone, updated_at = :updated_at WHERE id = :id'
		);

		return $statement->execute(
			array(
				':name'       => trim( $name ),
				':phone'      => trim( $phone ),
				':updated_at' => now(),
				':id'         => $id,
			)
		);
	}

	public static function updatePassword( int $id, string $hash ): bool {
		$statement = Database::pdo()->prepare(
			'UPDATE users SET password_hash = :hash, updated_at = :updated_at WHERE id = :id'
		);

		return $statement->execute(
			array(
				':hash'       => $hash,
				':updated_at' => now(),
				':id'         => $id,
			)
		);
	}

	public static function count(): int {
		return (int) Database::pdo()->query( 'SELECT COUNT(*) FROM users' )->fetchColumn();
	}

	public static function countAdmins(): int {
		return (int) Database::pdo()->query( "SELECT COUNT(*) FROM users WHERE role = 'admin'" )->fetchColumn();
	}

	// ---------------------------------------------------------------------
	// Login rate limiting. Rows are pruned by age, not deleted on read, so the
	// window is the only thing that expires them.
	// ---------------------------------------------------------------------

	public static function recordFailure( string $email, string $ip ): void {
		$statement = Database::pdo()->prepare(
			'INSERT INTO login_attempts (email, ip, attempted_at) VALUES (:email, :ip, :attempted_at)'
		);
		$statement->execute(
			array(
				':email'        => strtolower( trim( $email ) ),
				':ip'           => $ip,
				':attempted_at' => now(),
			)
		);
	}

	public static function recentFailures( string $email, string $ip, int $windowMinutes ): int {
		$statement = Database::pdo()->prepare(
			'SELECT COUNT(*) FROM login_attempts
			 WHERE email = :email AND ip = :ip AND attempted_at >= :since'
		);
		$statement->execute(
			array(
				':email' => strtolower( trim( $email ) ),
				':ip'    => $ip,
				':since' => date( 'Y-m-d H:i:s', time() - ( $windowMinutes * 60 ) ),
			)
		);

		return (int) $statement->fetchColumn();
	}

	public static function clearFailures( string $email, string $ip ): void {
		$statement = Database::pdo()->prepare( 'DELETE FROM login_attempts WHERE email = :email AND ip = :ip' );
		$statement->execute(
			array(
				':email' => strtolower( trim( $email ) ),
				':ip'    => $ip,
			)
		);
	}

	public static function pruneFailures( int $olderThanMinutes = 1440 ): int {
		$statement = Database::pdo()->prepare( 'DELETE FROM login_attempts WHERE attempted_at < :before' );
		$statement->execute( array( ':before' => date( 'Y-m-d H:i:s', time() - ( $olderThanMinutes * 60 ) ) ) );

		return $statement->rowCount();
	}
}
