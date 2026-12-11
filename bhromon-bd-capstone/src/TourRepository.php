<?php

/**
 * Tours, divisions and the gallery images. The search method is the one the
 * AJAX endpoint calls, so it does the filtering, sorting and pagination in SQL
 * rather than in PHP — one query for the page, one for the count.
 */

declare( strict_types=1 );

final class TourRepository {

	public const PER_PAGE = 6;

	public const SORTS = array(
		'recommended'   => 'Featured first, then newest',
		'price_asc'     => 'Price: low to high',
		'price_desc'    => 'Price: high to low',
		'duration_asc'  => 'Duration: shortest first',
		'duration_desc' => 'Duration: longest first',
	);

	public const DURATIONS = array(
		'short'  => array( 'label' => '1–3 days', 'min' => 1, 'max' => 3 ),
		'medium' => array( 'label' => '4–6 days', 'min' => 4, 'max' => 6 ),
		'long'   => array( 'label' => '7+ days', 'min' => 7, 'max' => 999 ),
	);

	/**
	 * The one query behind the tours page and its AJAX endpoint.
	 *
	 * @param array{q?:string,division?:string,min_price?:int,max_price?:int,duration?:string,sort?:string,page?:int,per_page?:int} $filters
	 * @return array{rows:list<array<string,mixed>>,total:int,page:int,pages:int,per_page:int}
	 */
	public static function search( array $filters = array() ): array {
		$where  = array( "t.status = 'published'" );
		$params = array();

		$q = trim( (string) ( $filters['q'] ?? '' ) );
		if ( '' !== $q ) {
			$where[]        = '(t.title LIKE :q OR t.summary LIKE :q OR t.description LIKE :q)';
			$params[':q']   = '%' . $q . '%';
		}

		$division = trim( (string) ( $filters['division'] ?? '' ) );
		if ( '' !== $division ) {
			$where[]             = 'd.slug = :division';
			$params[':division'] = $division;
		}

		$minPrice = isset( $filters['min_price'] ) ? (int) $filters['min_price'] : null;
		if ( null !== $minPrice && $minPrice > 0 ) {
			$where[]           = 't.price >= :min_price';
			$params[':min_price'] = $minPrice;
		}

		$maxPrice = isset( $filters['max_price'] ) ? (int) $filters['max_price'] : null;
		if ( null !== $maxPrice && $maxPrice > 0 ) {
			$where[]              = 't.price <= :max_price';
			$params[':max_price'] = $maxPrice;
		}

		$duration = (string) ( $filters['duration'] ?? '' );
		if ( isset( self::DURATIONS[ $duration ] ) ) {
			$where[]              = 't.duration_days BETWEEN :dur_min AND :dur_max';
			$params[':dur_min']   = self::DURATIONS[ $duration ]['min'];
			$params[':dur_max']   = self::DURATIONS[ $duration ]['max'];
		}

		$sort = (string) ( $filters['sort'] ?? 'recommended' );
		$order = match ( true ) {
			'price_asc' === $sort     => 't.price ASC, t.title ASC',
			'price_desc' === $sort    => 't.price DESC, t.title ASC',
			'duration_asc' === $sort  => 't.duration_days ASC, t.price ASC',
			'duration_desc' === $sort => 't.duration_days DESC, t.price ASC',
			default                   => 't.is_featured DESC, t.created_at DESC',
		};

		$perPage = max( 1, min( 24, (int) ( $filters['per_page'] ?? self::PER_PAGE ) ) );
		$page    = max( 1, (int) ( $filters['page'] ?? 1 ) );

		$whereSql = implode( ' AND ', $where );

		$countSql = "SELECT COUNT(*) FROM tours t JOIN divisions d ON d.id = t.division_id WHERE {$whereSql}";
		$countStmt = Database::pdo()->prepare( $countSql );
		$countStmt->execute( $params );
		$total = (int) $countStmt->fetchColumn();

		$pages = max( 1, (int) ceil( $total / $perPage ) );
		$page  = min( $page, $pages );

		$sql = "SELECT t.*, d.name AS division_name, d.slug AS division_slug
		        FROM tours t
		        JOIN divisions d ON d.id = t.division_id
		        WHERE {$whereSql}
		        ORDER BY {$order}
		        LIMIT :limit OFFSET :offset";

		$statement = Database::pdo()->prepare( $sql );
		foreach ( $params as $key => $value ) {
			$statement->bindValue( $key, $value );
		}
		$statement->bindValue( ':limit', $perPage, PDO::PARAM_INT );
		$statement->bindValue( ':offset', ( $page - 1 ) * $perPage, PDO::PARAM_INT );
		$statement->execute();

		return array(
			'rows'     => $statement->fetchAll() ?: array(),
			'total'    => $total,
			'page'     => $page,
			'pages'    => $pages,
			'per_page' => $perPage,
		);
	}

	/**
	 * @return array<string,mixed>|null
	 */
	public static function findBySlug( string $slug ): ?array {
		$statement = Database::pdo()->prepare(
			"SELECT t.*, d.name AS division_name, d.slug AS division_slug
			 FROM tours t JOIN divisions d ON d.id = t.division_id
			 WHERE t.slug = :slug AND t.status = 'published' LIMIT 1"
		);
		$statement->execute( array( ':slug' => $slug ) );
		$row = $statement->fetch();

		return is_array( $row ) ? $row : null;
	}

	/**
	 * Same as findBySlug but ignores status — the admin edit screen needs it.
	 *
	 * @return array<string,mixed>|null
	 */
	public static function findById( int $id, bool $publishedOnly = false ): ?array {
		$sql = "SELECT t.*, d.name AS division_name, d.slug AS division_slug
		        FROM tours t JOIN divisions d ON d.id = t.division_id WHERE t.id = :id";
		if ( $publishedOnly ) {
			$sql .= " AND t.status = 'published'";
		}
		$sql .= ' LIMIT 1';

		$statement = Database::pdo()->prepare( $sql );
		$statement->execute( array( ':id' => $id ) );
		$row = $statement->fetch();

		return is_array( $row ) ? $row : null;
	}

	/**
	 * @return list<array<string,mixed>>
	 */
	public static function featured( int $limit = 3 ): array {
		$statement = Database::pdo()->prepare(
			"SELECT t.*, d.name AS division_name, d.slug AS division_slug
			 FROM tours t JOIN divisions d ON d.id = t.division_id
			 WHERE t.status = 'published' AND t.is_featured = 1
			 ORDER BY t.price ASC LIMIT :limit"
		);
		$statement->bindValue( ':limit', max( 1, $limit ), PDO::PARAM_INT );
		$statement->execute();

		return $statement->fetchAll() ?: array();
	}

	/**
	 * @return list<array<string,mixed>>
	 */
	public static function gallery( int $tourId ): array {
		$statement = Database::pdo()->prepare(
			'SELECT * FROM tour_images WHERE tour_id = :id ORDER BY sort_order ASC, id ASC'
		);
		$statement->execute( array( ':id' => $tourId ) );

		return $statement->fetchAll() ?: array();
	}

	/**
	 * @return list<array{slug:string,name:string,count:int}>
	 */
	public static function divisionsWithCounts(): array {
		$rows = Database::pdo()->query(
			"SELECT d.slug, d.name, COUNT(t.id) AS n
			 FROM divisions d
			 LEFT JOIN tours t ON t.division_id = d.id AND t.status = 'published'
			 GROUP BY d.id
			 ORDER BY d.sort_order ASC, d.name ASC"
		)->fetchAll() ?: array();

		return array_map(
			static fn( array $row ): array => array(
				'slug'  => (string) $row['slug'],
				'name'  => (string) $row['name'],
				'count' => (int) $row['n'],
			),
			$rows
		);
	}

	/**
	 * @return list<array<string,mixed>>
	 */
	public static function divisions(): array {
		return Database::pdo()->query( 'SELECT * FROM divisions ORDER BY sort_order ASC, name ASC' )->fetchAll() ?: array();
	}

	public static function countAll( ?string $status = null ): int {
		if ( null === $status ) {
			return (int) Database::pdo()->query( 'SELECT COUNT(*) FROM tours' )->fetchColumn();
		}
		$statement = Database::pdo()->prepare( 'SELECT COUNT(*) FROM tours WHERE status = :status' );
		$statement->execute( array( ':status' => $status ) );

		return (int) $statement->fetchColumn();
	}

	public static function priceRange(): array {
		$row = Database::pdo()->query(
			"SELECT MIN(price) AS lo, MAX(price) AS hi FROM tours WHERE status = 'published'"
		)->fetch() ?: array();

		return array( 'min' => (int) ( $row['lo'] ?? 0 ), 'max' => (int) ( $row['hi'] ?? 0 ) );
	}

	/**
	 * Neighbouring tours, for the "you might also like" row on the detail page.
	 *
	 * @return list<array<string,mixed>>
	 */
	public static function related( int $tourId, int $divisionId, int $limit = 3 ): array {
		$statement = Database::pdo()->prepare(
			"SELECT t.*, d.name AS division_name, d.slug AS division_slug
			 FROM tours t JOIN divisions d ON d.id = t.division_id
			 WHERE t.status = 'published' AND t.division_id = :division AND t.id != :id
			 ORDER BY t.price ASC LIMIT :limit"
		);
		$statement->bindValue( ':division', $divisionId, PDO::PARAM_INT );
		$statement->bindValue( ':id', $tourId, PDO::PARAM_INT );
		$statement->bindValue( ':limit', max( 1, $limit ), PDO::PARAM_INT );
		$statement->execute();

		return $statement->fetchAll() ?: array();
	}

	// -----------------------------------------------------------------------
	// Admin writes. Everything here is called only from public/admin/*, after
	// Auth::requireAdmin() and a CSRF check. The validation lives with the form;
	// these methods decide what goes into the database and what "unique slug"
	// means.
	// -----------------------------------------------------------------------

	/**
	 * All tours, drafts included, newest first — the admin list.
	 *
	 * @return list<array<string,mixed>>
	 */
	public static function allForAdmin(): array {
		return Database::pdo()->query(
			"SELECT t.*, d.name AS division_name,
			        (SELECT COUNT(*) FROM bookings b WHERE b.tour_id = t.id) AS booking_count
			 FROM tours t JOIN divisions d ON d.id = t.division_id
			 ORDER BY t.updated_at DESC, t.id DESC"
		)->fetchAll() ?: array();
	}

	/**
	 * A slug that is close to the title and free. `queue-2`, `queue-3` and so on
	 * when the obvious one is taken, so the URL still says what the page is.
	 */
	public static function uniqueSlug( string $title, int $ignoreId = 0 ): string {
		$base = slugify( $title );
		if ( '' === $base ) {
			$base = 'tour';
		}

		$candidate = $base;
		$suffix    = 1;

		while ( self::slugExists( $candidate, $ignoreId ) ) {
			$suffix++;
			$candidate = $base . '-' . $suffix;
			if ( $suffix > 200 ) {
				$candidate = $base . '-' . bin2hex( random_bytes( 4 ) );
				break;
			}
		}

		return $candidate;
	}

	public static function slugExists( string $slug, int $ignoreId = 0 ): bool {
		$statement = Database::pdo()->prepare(
			'SELECT COUNT(*) FROM tours WHERE slug = :slug AND id != :id'
		);
		$statement->execute( array( ':slug' => $slug, ':id' => $ignoreId ) );

		return (int) $statement->fetchColumn() > 0;
	}

	/**
	 * @param array<string,mixed> $data Already validated by the caller.
	 * @return array{ok:bool,error:string,id:int}
	 */
	public static function create( array $data ): array {
		$slug = (string) ( $data['slug'] ?? '' );
		if ( '' === $slug || self::slugExists( $slug ) ) {
			return array( 'ok' => false, 'error' => 'That URL slug is already in use.', 'id' => 0 );
		}

		$timestamp = now();
		$statement = Database::pdo()->prepare(
			'INSERT INTO tours
			 (slug, title, division_id, summary, description, price, duration_days,
			  duration_nights, max_guests, image, image_alt, highlights, itinerary,
			  is_featured, is_sample, status, created_at, updated_at)
			 VALUES
			 (:slug, :title, :division_id, :summary, :description, :price, :duration_days,
			  :duration_nights, :max_guests, :image, :image_alt, :highlights, :itinerary,
			  :is_featured, :is_sample, :status, :created_at, :updated_at)'
		);

		$statement->execute(
			array(
				':slug'            => $slug,
				':title'           => (string) $data['title'],
				':division_id'     => (int) $data['division_id'],
				':summary'         => (string) ( $data['summary'] ?? '' ),
				':description'     => (string) ( $data['description'] ?? '' ),
				':price'           => (int) $data['price'],
				':duration_days'   => (int) $data['duration_days'],
				':duration_nights' => (int) ( $data['duration_nights'] ?? 0 ),
				':max_guests'      => (int) ( $data['max_guests'] ?? 12 ),
				':image'           => (string) ( $data['image'] ?? '' ),
				':image_alt'       => (string) ( $data['image_alt'] ?? '' ),
				':highlights'      => (string) ( $data['highlights'] ?? '[]' ),
				':itinerary'       => (string) ( $data['itinerary'] ?? '[]' ),
				':is_featured'     => (int) ( $data['is_featured'] ?? 0 ),
				':is_sample'       => (int) ( $data['is_sample'] ?? 1 ),
				':status'          => (string) ( $data['status'] ?? 'draft' ),
				':created_at'      => $timestamp,
				':updated_at'      => $timestamp,
			)
		);

		return array( 'ok' => true, 'error' => '', 'id' => (int) Database::pdo()->lastInsertId() );
	}

	/**
	 * @param array<string,mixed> $data Already validated by the caller.
	 * @return array{ok:bool,error:string}
	 */
	public static function update( int $id, array $data ): array {
		if ( null === self::findById( $id ) ) {
			return array( 'ok' => false, 'error' => 'That tour no longer exists.' );
		}

		$slug = (string) ( $data['slug'] ?? '' );
		if ( '' === $slug || self::slugExists( $slug, $id ) ) {
			return array( 'ok' => false, 'error' => 'That URL slug is already in use by another tour.' );
		}

		$statement = Database::pdo()->prepare(
			'UPDATE tours SET
			 slug = :slug, title = :title, division_id = :division_id,
			 summary = :summary, description = :description, price = :price,
			 duration_days = :duration_days, duration_nights = :duration_nights,
			 max_guests = :max_guests, image = :image, image_alt = :image_alt,
			 highlights = :highlights, itinerary = :itinerary,
			 is_featured = :is_featured, is_sample = :is_sample, status = :status,
			 updated_at = :updated_at
			 WHERE id = :id'
		);

		$statement->execute(
			array(
				':slug'            => $slug,
				':title'           => (string) $data['title'],
				':division_id'     => (int) $data['division_id'],
				':summary'         => (string) ( $data['summary'] ?? '' ),
				':description'     => (string) ( $data['description'] ?? '' ),
				':price'           => (int) $data['price'],
				':duration_days'   => (int) $data['duration_days'],
				':duration_nights' => (int) ( $data['duration_nights'] ?? 0 ),
				':max_guests'      => (int) ( $data['max_guests'] ?? 12 ),
				':image'           => (string) ( $data['image'] ?? '' ),
				':image_alt'       => (string) ( $data['image_alt'] ?? '' ),
				':highlights'      => (string) ( $data['highlights'] ?? '[]' ),
				':itinerary'       => (string) ( $data['itinerary'] ?? '[]' ),
				':is_featured'     => (int) ( $data['is_featured'] ?? 0 ),
				':is_sample'       => (int) ( $data['is_sample'] ?? 1 ),
				':status'          => (string) ( $data['status'] ?? 'draft' ),
				':updated_at'      => now(),
				':id'              => $id,
			)
		);

		return array( 'ok' => true, 'error' => '' );
	}

	/**
	 * Publishing and unpublishing, from the list page's one-button form.
	 *
	 * @return array{ok:bool,error:string}
	 */
	public static function setStatus( int $id, string $status ): array {
		if ( ! in_array( $status, array( 'draft', 'published' ), true ) ) {
			return array( 'ok' => false, 'error' => 'Unknown status.' );
		}

		$statement = Database::pdo()->prepare(
			'UPDATE tours SET status = :status, updated_at = :updated_at WHERE id = :id'
		);
		$statement->execute( array( ':status' => $status, ':updated_at' => now(), ':id' => $id ) );

		return array(
			'ok'    => $statement->rowCount() > 0,
			'error' => $statement->rowCount() > 0 ? '' : 'That tour no longer exists.',
		);
	}

	/**
	 * A tour can only be deleted while nothing points at it. Bookings are kept
	 * deliberately: deleting a tour is not a way to erase a customer's request.
	 *
	 * @return array{ok:bool,error:string}
	 */
	public static function delete( int $id ): array {
		$statement = Database::pdo()->prepare( 'SELECT COUNT(*) FROM bookings WHERE tour_id = :id' );
		$statement->execute( array( ':id' => $id ) );
		$bookings = (int) $statement->fetchColumn();

		if ( $bookings > 0 ) {
			return array(
				'ok'    => false,
				'error' => 'This tour has ' . plural( $bookings, 'booking request' ) . '. Unpublish it instead of deleting it.',
			);
		}

		$tour    = self::findById( $id );
		$gallery = self::gallery( $id );
		$delete  = Database::pdo()->prepare( 'DELETE FROM tours WHERE id = :id' );
		$delete->execute( array( ':id' => $id ) );

		if ( 0 === $delete->rowCount() ) {
			return array( 'ok' => false, 'error' => 'That tour no longer exists.' );
		}

		// The image files are removed after the row is gone: a failed unlink leaves
		// an orphan file, which is untidy but never a broken page.
		foreach ( $gallery as $image ) {
			Upload::remove( (string) $image['path'] );
		}
		if ( null !== $tour ) {
			Upload::remove( (string) ( $tour['image'] ?? '' ) );
		}

		return array( 'ok' => true, 'error' => '' );
	}

	public static function addGalleryImage( int $tourId, string $path, string $alt = '' ): int {
		$statement = Database::pdo()->prepare(
			'SELECT COALESCE(MAX(sort_order), 0) + 1 FROM tour_images WHERE tour_id = :tour_id'
		);
		$statement->execute( array( ':tour_id' => $tourId ) );
		$next = (int) $statement->fetchColumn();

		$insert = Database::pdo()->prepare(
			'INSERT INTO tour_images (tour_id, path, alt, sort_order) VALUES (:tour_id, :path, :alt, :sort_order)'
		);
		$insert->execute(
			array( ':tour_id' => $tourId, ':path' => $path, ':alt' => $alt, ':sort_order' => $next )
		);

		return (int) Database::pdo()->lastInsertId();
	}

	/**
	 * Removing a gallery row returns the path, so the caller can delete the file.
	 */
	public static function removeGalleryImage( int $imageId, int $tourId ): ?string {
		$statement = Database::pdo()->prepare(
			'SELECT path FROM tour_images WHERE id = :id AND tour_id = :tour_id'
		);
		$statement->execute( array( ':id' => $imageId, ':tour_id' => $tourId ) );
		$path = $statement->fetchColumn();

		if ( false === $path ) {
			return null;
		}

		$delete = Database::pdo()->prepare( 'DELETE FROM tour_images WHERE id = :id AND tour_id = :tour_id' );
		$delete->execute( array( ':id' => $imageId, ':tour_id' => $tourId ) );

		return (string) $path;
	}
}
