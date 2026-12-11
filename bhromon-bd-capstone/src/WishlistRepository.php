<?php

/**
 * The wishlist is one row per (user, tour). The AJAX heart toggle is the only
 * writer, and it needs both a CSRF token and a signed-in user.
 */

declare( strict_types=1 );

final class WishlistRepository {

	/**
	 * @return array{in_wishlist:bool,count:int}
	 */
	public static function toggle( int $userId, int $tourId ): array {
		if ( self::has( $userId, $tourId ) ) {
			$statement = Database::pdo()->prepare( 'DELETE FROM wishlist WHERE user_id = :user_id AND tour_id = :tour_id' );
			$statement->execute( array( ':user_id' => $userId, ':tour_id' => $tourId ) );
			$inWishlist = false;
		} else {
			$statement = Database::pdo()->prepare(
				'INSERT OR IGNORE INTO wishlist (user_id, tour_id, created_at) VALUES (:user_id, :tour_id, :created_at)'
			);
			$statement->execute(
				array(
					':user_id'    => $userId,
					':tour_id'    => $tourId,
					':created_at' => now(),
				)
			);
			$inWishlist = true;
		}

		return array(
			'in_wishlist' => $inWishlist,
			'count'       => self::countFor( $userId ),
		);
	}

	public static function has( int $userId, int $tourId ): bool {
		$statement = Database::pdo()->prepare(
			'SELECT COUNT(*) FROM wishlist WHERE user_id = :user_id AND tour_id = :tour_id'
		);
		$statement->execute( array( ':user_id' => $userId, ':tour_id' => $tourId ) );

		return (int) $statement->fetchColumn() > 0;
	}

	/**
	 * @return list<int>
	 */
	public static function tourIds( int $userId ): array {
		$statement = Database::pdo()->prepare( 'SELECT tour_id FROM wishlist WHERE user_id = :user_id' );
		$statement->execute( array( ':user_id' => $userId ) );

		return array_map( 'intval', $statement->fetchAll( PDO::FETCH_COLUMN ) ?: array() );
	}

	/**
	 * @return list<array<string,mixed>>
	 */
	public static function toursFor( int $userId ): array {
		$statement = Database::pdo()->prepare(
			"SELECT t.*, d.name AS division_name, d.slug AS division_slug, w.created_at AS saved_at
			 FROM wishlist w
			 JOIN tours t ON t.id = w.tour_id
			 JOIN divisions d ON d.id = t.division_id
			 WHERE w.user_id = :user_id AND t.status = 'published'
			 ORDER BY w.created_at DESC"
		);
		$statement->execute( array( ':user_id' => $userId ) );

		return $statement->fetchAll() ?: array();
	}

	public static function countFor( int $userId ): int {
		$statement = Database::pdo()->prepare( 'SELECT COUNT(*) FROM wishlist WHERE user_id = :user_id' );
		$statement->execute( array( ':user_id' => $userId ) );

		return (int) $statement->fetchColumn();
	}
}
