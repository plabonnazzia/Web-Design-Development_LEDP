<?php
/**
 * The custom table: schema, migration, and every read/write.
 *
 * Why a custom table instead of a CPT + meta?
 *   Admissions are transactional rows with a status workflow and a unique
 *   reference — they are queried by phone+reference on the front end and
 *   paginated/filtered in the admin. That is a table, not content. Notices,
 *   courses and teachers stay as CPTs because they ARE content.
 *
 * Every value below goes through $wpdb->insert()/prepare() with explicit formats.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Table name, built from the site's own prefix (never from input).
 */
function shikkha_core_table(): string {
	global $wpdb;

	return $wpdb->prefix . 'shikkha_admissions';
}

/**
 * Create or upgrade the table. Safe to run repeatedly (dbDelta diffs the schema).
 */
function shikkha_core_install_table(): void {
	global $wpdb;

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$table   = shikkha_core_table();
	$collate = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE {$table} (
		id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
		reference VARCHAR(20) NOT NULL,
		student_name VARCHAR(120) NOT NULL,
		email VARCHAR(190) NOT NULL,
		phone VARCHAR(15) NOT NULL,
		course_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
		course_title VARCHAR(150) NOT NULL DEFAULT '',
		message TEXT NULL,
		status VARCHAR(20) NOT NULL DEFAULT 'pending',
		created_at DATETIME NOT NULL DEFAULT '1970-01-01 00:00:00',
		updated_at DATETIME NOT NULL DEFAULT '1970-01-01 00:00:00',
		PRIMARY KEY  (id),
		UNIQUE KEY reference (reference),
		KEY phone (phone),
		KEY status (status),
		KEY created_at (created_at)
	) {$collate};";

	dbDelta( $sql );
}

/**
 * Generate a human-readable, non-sequential application reference.
 *
 * Format: SHK-XXXXXX (6 letters/digits). Random, not a row id, so it does not
 * leak how many applications exist.
 */
function shikkha_core_generate_reference(): string {
	$alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // no I/O/0/1 — avoids dictation errors
	$code     = '';

	for ( $i = 0; $i < 6; $i++ ) {
		$code .= $alphabet[ random_int( 0, strlen( $alphabet ) - 1 ) ];
	}

	return 'SHK-' . $code;
}

/**
 * Insert one application.
 *
 * @param array $data Sanitised values: student_name, email, phone, course_id,
 *                    course_title, message.
 * @return array{ok:bool,reference:string,id:int}
 */
function shikkha_core_insert_admission( array $data ): array {
	global $wpdb;

	$reference = shikkha_core_generate_reference();
	$now       = current_time( 'mysql' );

	// Retry on the (very unlikely) unique-key collision
	for ( $attempt = 0; $attempt < 3; $attempt++ ) {
		$inserted = $wpdb->insert(
			shikkha_core_table(),
			array(
				'reference'    => $reference,
				'student_name' => $data['student_name'],
				'email'        => $data['email'],
				'phone'        => $data['phone'],
				'course_id'    => (int) $data['course_id'],
				'course_title' => $data['course_title'],
				'message'      => $data['message'],
				'status'       => 'pending',
				'created_at'   => $now,
				'updated_at'   => $now,
			),
			array( '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s' )
		);

		if ( false !== $inserted ) {
			return array(
				'ok'        => true,
				'reference' => $reference,
				'id'        => (int) $wpdb->insert_id,
			);
		}

		$reference = shikkha_core_generate_reference();
	}

	return array(
		'ok'        => false,
		'reference' => '',
		'id'        => 0,
	);
}

/**
 * Find one application by phone + reference (the result checker's query).
 *
 * Both values are required: a reference alone must not reveal a record.
 *
 * @param string $phone     Sanitised phone number.
 * @param string $reference Sanitised reference.
 * @return array|null
 */
function shikkha_core_find_admission( string $phone, string $reference ): ?array {
	global $wpdb;

	if ( '' === $phone || '' === $reference ) {
		return null;
	}

	$table = shikkha_core_table();

	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- the interpolated value is the table name from $wpdb->prefix; the phone and the reference are placeholders.
	$sql = $wpdb->prepare( "SELECT student_name, course_title, status, created_at FROM {$table} WHERE phone = %s AND reference = %s LIMIT 1", $phone, $reference );

	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql was built with $wpdb->prepare() immediately above.
	$row = $wpdb->get_row( $sql, ARRAY_A );

	return is_array( $row ) ? $row : null;
}

/**
 * Paginated list for the admin screen.
 *
 * @param string $status 'all' or a status slug.
 * @param int    $limit  Rows per page.
 * @param int    $offset Offset.
 * @return array<int,array>
 */
function shikkha_core_get_admissions( string $status = 'all', int $limit = 20, int $offset = 0 ): array {
	global $wpdb;

	$table  = shikkha_core_table();
	$limit  = max( 1, min( 100, $limit ) );   // LIMIT cannot be a placeholder → clamp it
	$offset = max( 0, $offset );

	if ( 'all' === $status ) {
		$sql = $wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the interpolated value is the table name, built from $wpdb->prefix
			"SELECT * FROM {$table} ORDER BY created_at DESC LIMIT %d OFFSET %d",
			$limit,
			$offset
		);
	} else {
		$sql = $wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the interpolated value is the table name, built from $wpdb->prefix
			"SELECT * FROM {$table} WHERE status = %s ORDER BY created_at DESC LIMIT %d OFFSET %d",
			sanitize_key( $status ),
			$limit,
			$offset
		);
	}

	$rows = $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- built with prepare() above

	return is_array( $rows ) ? $rows : array();
}

/**
 * Total rows, for pagination.
 *
 * @param string $status 'all' or a status slug.
 * @return int
 */
function shikkha_core_count_admissions( string $status = 'all' ): int {
	global $wpdb;

	$table = shikkha_core_table();

	if ( 'all' === $status ) {
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- only the table name is interpolated and it comes from $wpdb->prefix; no user input in this query.
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
	}

	return (int) $wpdb->get_var(
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- the interpolated value is the table name from $wpdb->prefix; the status is a placeholder.
		$wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE status = %s", sanitize_key( $status ) )
	);
}

/**
 * Update one application's status.
 *
 * @param int    $id     Row id.
 * @param string $status One of pending|approved|rejected.
 * @return bool True when a row changed.
 */
function shikkha_core_set_status( int $id, string $status ): bool {
	global $wpdb;

	$allowed = array( 'pending', 'approved', 'rejected' );

	if ( $id < 1 || ! in_array( $status, $allowed, true ) ) {
		return false;
	}

	$updated = $wpdb->update(
		shikkha_core_table(),
		array(
			'status'     => $status,
			'updated_at' => current_time( 'mysql' ),
		),
		array( 'id' => $id ),
		array( '%s', '%s' ),
		array( '%d' )
	);

	return false !== $updated && $updated > 0;
}

/**
 * Delete one application.
 *
 * @param int $id Row id.
 * @return bool
 */
function shikkha_core_delete_admission( int $id ): bool {
	global $wpdb;

	if ( $id < 1 ) {
		return false;
	}

	$deleted = $wpdb->delete( shikkha_core_table(), array( 'id' => $id ), array( '%d' ) );

	return false !== $deleted && $deleted > 0;
}

/**
 * Statuses and their labels, in one place for the admin and the front end.
 *
 * @return array<string,string>
 */
function shikkha_core_statuses(): array {
	return array(
		'pending'  => __( 'Pending', 'shikkha-core' ),
		'approved' => __( 'Approved', 'shikkha-core' ),
		'rejected' => __( 'Rejected', 'shikkha-core' ),
	);
}
