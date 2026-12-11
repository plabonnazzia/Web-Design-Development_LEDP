<?php

/**
 * Bookings. A booking is created as `pending` and nothing else: there is no
 * payment step anywhere in this project, so no other status is reachable by a
 * public request. An owner may cancel their own pending booking; an admin may
 * confirm or cancel.
 */

declare( strict_types=1 );

final class BookingRepository {

	public const STATUSES = array( 'pending', 'confirmed', 'cancelled' );

	/**
	 * A reference a person can read out over the phone: BBT-<5 chars>.
	 * Redrawn until it is unique, which the UNIQUE index also enforces.
	 */
	public static function newReference(): string {
		$alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // no I/O/0/1
		for ( $attempt = 0; $attempt < 20; $attempt++ ) {
			$code = '';
			for ( $i = 0; $i < 5; $i++ ) {
				$code .= $alphabet[ random_int( 0, strlen( $alphabet ) - 1 ) ];
			}
			$reference = 'BBT-' . $code;
			if ( ! self::exists( $reference ) ) {
				return $reference;
			}
		}

		throw new RuntimeException( 'Could not allocate a booking reference.' );
	}

	public static function exists( string $reference ): bool {
		$statement = Database::pdo()->prepare( 'SELECT COUNT(*) FROM bookings WHERE reference = :reference' );
		$statement->execute( array( ':reference' => $reference ) );

		return (int) $statement->fetchColumn() > 0;
	}

	/**
	 * @param array{tour_id:int,user_id:int,guests:int,unit_price:int,total_price:int,travel_date:string,customer_name:string,customer_email:string,customer_phone:string,notes?:string} $data
	 * @return array{reference:string,id:int}
	 */
	public static function create( array $data ): array {
		$reference = self::newReference();

		$statement = Database::pdo()->prepare(
			'INSERT INTO bookings
			 (reference, tour_id, user_id, guests, unit_price, total_price, travel_date,
			  customer_name, customer_email, customer_phone, notes, status, created_at, updated_at)
			 VALUES
			 (:reference, :tour_id, :user_id, :guests, :unit_price, :total_price, :travel_date,
			  :customer_name, :customer_email, :customer_phone, :notes, :status, :created_at, :updated_at)'
		);

		$timestamp = now();
		$statement->execute(
			array(
				':reference'      => $reference,
				':tour_id'        => $data['tour_id'],
				':user_id'        => $data['user_id'],
				':guests'         => $data['guests'],
				':unit_price'     => $data['unit_price'],
				':total_price'    => $data['total_price'],
				':travel_date'    => $data['travel_date'],
				':customer_name'  => $data['customer_name'],
				':customer_email' => strtolower( $data['customer_email'] ),
				':customer_phone' => $data['customer_phone'],
				':notes'          => $data['notes'] ?? '',
				':status'         => 'pending',
				':created_at'     => $timestamp,
				':updated_at'     => $timestamp,
			)
		);

		return array( 'reference' => $reference, 'id' => (int) Database::pdo()->lastInsertId() );
	}

	/**
	 * @return array<string,mixed>|null
	 */
	public static function findByReference( string $reference ): ?array {
		$statement = Database::pdo()->prepare(
			'SELECT b.*, t.title AS tour_title, t.slug AS tour_slug
			 FROM bookings b JOIN tours t ON t.id = b.tour_id
			 WHERE b.reference = :reference LIMIT 1'
		);
		$statement->execute( array( ':reference' => strtoupper( trim( $reference ) ) ) );
		$row = $statement->fetch();

		return is_array( $row ) ? $row : null;
	}

	/**
	 * @return list<array<string,mixed>>
	 */
	public static function forUser( int $userId ): array {
		$statement = Database::pdo()->prepare(
			'SELECT b.*, t.title AS tour_title, t.slug AS tour_slug, t.duration_days
			 FROM bookings b JOIN tours t ON t.id = b.tour_id
			 WHERE b.user_id = :user_id
			 ORDER BY b.created_at DESC, b.id DESC'
		);
		$statement->execute( array( ':user_id' => $userId ) );

		return $statement->fetchAll() ?: array();
	}

	/**
	 * @return array<string,mixed>|null
	 */
	public static function findForUser( int $id, int $userId ): ?array {
		$statement = Database::pdo()->prepare(
			'SELECT b.*, t.title AS tour_title, t.slug AS tour_slug
			 FROM bookings b JOIN tours t ON t.id = b.tour_id
			 WHERE b.id = :id AND b.user_id = :user_id LIMIT 1'
		);
		$statement->execute( array( ':id' => $id, ':user_id' => $userId ) );
		$row = $statement->fetch();

		return is_array( $row ) ? $row : null;
	}

	/**
	 * Cancel, but only from `pending` — and only the owner's own row. The status
	 * is in the WHERE clause, so a double click cannot cancel a confirmed booking.
	 */
	public static function cancelByOwner( int $id, int $userId ): bool {
		$statement = Database::pdo()->prepare(
			"UPDATE bookings SET status = 'cancelled', updated_at = :updated_at
			 WHERE id = :id AND user_id = :user_id AND status = 'pending'"
		);
		$statement->execute(
			array(
				':updated_at' => now(),
				':id'         => $id,
				':user_id'    => $userId,
			)
		);

		return $statement->rowCount() === 1;
	}

	/**
	 * Admin transition. Only the moves the UI offers are allowed, and `cancelled`
	 * is terminal.
	 */
	public static function setStatus( int $id, string $status ): bool {
		if ( ! in_array( $status, self::STATUSES, true ) ) {
			return false;
		}

		$statement = Database::pdo()->prepare(
			'UPDATE bookings SET status = :status, updated_at = :updated_at
			 WHERE id = :id AND status != :cancelled'
		);
		$statement->execute(
			array(
				':status'     => $status,
				':updated_at' => now(),
				':id'         => $id,
				':cancelled'  => 'cancelled',
			)
		);

		return $statement->rowCount() === 1;
	}

	/**
	 * @param array{status?:string} $filters
	 * @return list<array<string,mixed>>
	 */
	public static function all( array $filters = array(), int $limit = 100 ): array {
		$where  = array( '1 = 1' );
		$params = array();

		$status = (string) ( $filters['status'] ?? '' );
		if ( '' !== $status && in_array( $status, self::STATUSES, true ) ) {
			$where[]          = 'b.status = :status';
			$params[':status'] = $status;
		}

		$sql = 'SELECT b.*, t.title AS tour_title, u.name AS user_name
		        FROM bookings b
		        JOIN tours t ON t.id = b.tour_id
		        LEFT JOIN users u ON u.id = b.user_id
		        WHERE ' . implode( ' AND ', $where ) . '
		        ORDER BY b.created_at DESC, b.id DESC LIMIT :limit';

		$statement = Database::pdo()->prepare( $sql );
		foreach ( $params as $key => $value ) {
			$statement->bindValue( $key, $value );
		}
		$statement->bindValue( ':limit', max( 1, $limit ), PDO::PARAM_INT );
		$statement->execute();

		return $statement->fetchAll() ?: array();
	}

	/**
	 * @return array<string,int>
	 */
	public static function countsByStatus(): array {
		$counts = array( 'pending' => 0, 'confirmed' => 0, 'cancelled' => 0 );
		$rows   = Database::pdo()->query( 'SELECT status, COUNT(*) AS n FROM bookings GROUP BY status' )->fetchAll() ?: array();

		foreach ( $rows as $row ) {
			$status = (string) $row['status'];
			if ( isset( $counts[ $status ] ) ) {
				$counts[ $status ] = (int) $row['n'];
			}
		}

		return $counts;
	}

	public static function revenuePending(): int {
		return (int) Database::pdo()->query(
			"SELECT COALESCE(SUM(total_price), 0) FROM bookings WHERE status = 'pending'"
		)->fetchColumn();
	}
}
