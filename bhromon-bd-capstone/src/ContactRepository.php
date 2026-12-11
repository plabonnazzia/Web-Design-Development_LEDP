<?php

/**
 * Contact messages. Stored so the admin panel has something to read; nothing is
 * emailed anywhere, because this project has no mail setup and no wish to
 * pretend otherwise.
 */

declare( strict_types=1 );

final class ContactRepository {

	/**
	 * @param array{name:string,email:string,subject:string,message:string} $data
	 */
	public static function create( array $data ): int {
		$statement = Database::pdo()->prepare(
			'INSERT INTO contact_messages (name, email, subject, message, status, created_at)
			 VALUES (:name, :email, :subject, :message, :status, :created_at)'
		);

		$statement->execute(
			array(
				':name'       => $data['name'],
				':email'      => strtolower( $data['email'] ),
				':subject'    => $data['subject'],
				':message'    => $data['message'],
				':status'     => 'new',
				':created_at' => now(),
			)
		);

		return (int) Database::pdo()->lastInsertId();
	}

	/**
	 * @return list<array<string,mixed>>
	 */
	public static function all( int $limit = 200 ): array {
		$statement = Database::pdo()->prepare(
			'SELECT * FROM contact_messages ORDER BY created_at DESC, id DESC LIMIT :limit'
		);
		$statement->bindValue( ':limit', max( 1, $limit ), PDO::PARAM_INT );
		$statement->execute();

		return $statement->fetchAll() ?: array();
	}

	public static function markRead( int $id, string $status = 'read' ): bool {
		$status    = in_array( $status, array( 'new', 'read', 'archived' ), true ) ? $status : 'read';
		$statement = Database::pdo()->prepare( 'UPDATE contact_messages SET status = :status WHERE id = :id' );
		$statement->execute( array( ':status' => $status, ':id' => $id ) );

		return $statement->rowCount() === 1;
	}

	public static function countNew(): int {
		return (int) Database::pdo()->query( "SELECT COUNT(*) FROM contact_messages WHERE status = 'new'" )->fetchColumn();
	}

	public static function count(): int {
		return (int) Database::pdo()->query( 'SELECT COUNT(*) FROM contact_messages' )->fetchColumn();
	}
}
