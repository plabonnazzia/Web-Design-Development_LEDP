<?php
/**
 * Enquiries: schema, settings defaults, validation and every read/write.
 *
 * An enquiry is a lead. It has a lifecycle (new → read → replied, or spam),
 * it is listed and paginated in the admin, and it must never be lost. That is a
 * table, not a post type — same reasoning as project 01's admissions and
 * project 02's reservations, and the third time the pattern earns it.
 *
 * @package FolioCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Statuses, in the order they happen. */
function folio_core_statuses(): array {
	return array(
		'new'     => __( 'New', 'folio-core' ),
		'read'    => __( 'Read', 'folio-core' ),
		'replied' => __( 'Replied', 'folio-core' ),
		'spam'    => __( 'Spam', 'folio-core' ),
	);
}

/** Budget bands offered on the form. Slugs are stored; labels are translated. */
function folio_core_budgets(): array {
	return apply_filters(
		'folio_core_budgets',
		array(
			'under-25k' => __( 'Under ৳25,000', 'folio-core' ),
			'25k-50k'   => __( '৳25,000 – ৳50,000', 'folio-core' ),
			'50k-100k'  => __( '৳50,000 – ৳100,000', 'folio-core' ),
			'over-100k' => __( 'Over ৳100,000', 'folio-core' ),
			'not-sure'  => __( 'Not sure yet', 'folio-core' ),
		)
	);
}

/**
 * Default settings, written once on activation.
 *
 * The Settings API stores these as ONE option (folio_core_settings) rather than
 * one option per field. One row, one autoload, one place to look — and it makes
 * a settings import/export a single array.
 */
function folio_core_install_defaults(): void {
	if ( false !== get_option( 'folio_core_settings', false ) ) {
		return;
	}

	add_option(
		'folio_core_settings',
		array(
			'recipient'      => get_option( 'admin_email' ),
			'min_length'     => 30,
			'enquiries_open' => '1',
			'thank_you_text' => __( 'Thanks — your message is in. I reply to every enquiry within two working days.', 'folio-core' ),
			'available'      => '1',
			'availability'   => __( 'Taking new projects from January', 'folio-core' ),
		),
		'',
		false
	);
}

/**
 * Read one setting with a sane fallback. Every caller goes through this, so a
 * missing key can never produce an undefined-index notice.
 */
function folio_core_setting( string $key, $fallback = '' ) {
	$settings = get_option( 'folio_core_settings', array() );

	if ( ! is_array( $settings ) || ! array_key_exists( $key, $settings ) ) {
		return $fallback;
	}

	return $settings[ $key ];
}

/** Table name from the prefix. */
function folio_core_table(): string {
	global $wpdb;

	return $wpdb->prefix . 'folio_enquiries';
}

/**
 * Create or upgrade the enquiries table.
 */
function folio_core_install_table(): void {
	global $wpdb;

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$table   = folio_core_table();
	$collate = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE {$table} (
		id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
		reference VARCHAR(20) NOT NULL,
		name VARCHAR(120) NOT NULL,
		email VARCHAR(190) NOT NULL,
		company VARCHAR(120) NOT NULL DEFAULT '',
		budget VARCHAR(20) NOT NULL DEFAULT '',
		message TEXT NULL,
		source VARCHAR(190) NOT NULL DEFAULT '',
		status VARCHAR(20) NOT NULL DEFAULT 'new',
		created_at DATETIME NOT NULL DEFAULT '1970-01-01 00:00:00',
		updated_at DATETIME NOT NULL DEFAULT '1970-01-01 00:00:00',
		PRIMARY KEY  (id),
		UNIQUE KEY reference (reference),
		KEY status (status),
		KEY created_at (created_at),
		KEY email (email)
	) {$collate};";

	dbDelta( $sql );
}

/** A short reference a human can quote back: FL-XXXXXX. */
function folio_core_generate_reference(): string {
	$alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
	$out      = '';

	for ( $i = 0; $i < 6; $i++ ) {
		$out .= $alphabet[ random_int( 0, strlen( $alphabet ) - 1 ) ];
	}

	return 'FL-' . $out;
}

/**
 * Validate an enquiry. Returns [ clean, errors, capacity-free ] — the same shape
 * as project 02's validator, deliberately, so the pattern is recognisable.
 */
function folio_core_validate_enquiry( array $input ): array {
	$errors = array();
	$clean  = array();

	// Enquiries can be switched off in Settings without touching the template.
	if ( '1' !== (string) folio_core_setting( 'enquiries_open', '1' ) ) {
		$errors['closed'] = __( 'Enquiries are closed at the moment.', 'folio-core' );

		return array(
			'clean'  => $clean,
			'errors' => $errors,
			'spam'   => false,
		);
	}

	// --- name -------------------------------------------------------------
	$name = trim( preg_replace( '/\s+/', ' ', sanitize_text_field( wp_unslash( (string) ( $input['name'] ?? '' ) ) ) ) );

	if ( mb_strlen( $name ) < 2 ) {
		$errors['name'] = __( 'Please tell me your name.', 'folio-core' );
	} elseif ( mb_strlen( $name ) > 120 ) {
		$errors['name'] = __( 'That name is too long.', 'folio-core' );
	} else {
		$clean['name'] = $name;
	}

	// --- email ------------------------------------------------------------
	$email_raw = trim( wp_unslash( (string) ( $input['email'] ?? '' ) ) );

	if ( ! is_email( $email_raw ) ) {
		$errors['email'] = __( 'I need a working email address to reply to.', 'folio-core' );
	} else {
		$clean['email'] = (string) sanitize_email( $email_raw );
	}

	// --- company (optional) ----------------------------------------------
	$company          = sanitize_text_field( wp_unslash( (string) ( $input['company'] ?? '' ) ) );
	$clean['company'] = mb_substr( $company, 0, 120 );

	// --- budget (optional, must be a known slug) --------------------------
	$budget = sanitize_key( wp_unslash( (string) ( $input['budget'] ?? '' ) ) );

	if ( '' !== $budget && array_key_exists( $budget, folio_core_budgets() ) ) {
		$clean['budget'] = $budget;
	} else {
		$clean['budget'] = '';
	}

	// --- message ----------------------------------------------------------
	$message = trim( sanitize_textarea_field( wp_unslash( (string) ( $input['message'] ?? '' ) ) ) );
	$min     = max( 10, (int) folio_core_setting( 'min_length', 30 ) );

	if ( mb_strlen( $message ) < $min ) {
		$errors['message'] = sprintf(
			/* translators: %d: minimum number of characters. */
			__( 'A little more detail please — at least %d characters.', 'folio-core' ),
			$min
		);
	} elseif ( mb_strlen( $message ) > 4000 ) {
		$errors['message'] = __( 'That is longer than the form accepts — email me directly and I will read it all.', 'folio-core' );
	} else {
		$clean['message'] = $message;
	}

	// --- source page (set by the handler, never by the visitor) -----------
	$clean['source'] = '';

	return array(
		'clean'  => $clean,
		'errors' => $errors,
		'spam'   => false,
	);
}

/**
 * Link-checking spam heuristic.
 *
 * Deliberately dumb and explainable: three or more links in a first message from
 * someone who is not a client is almost always SEO spam. It does NOT drop the
 * enquiry — it files it under 'spam' so nothing is lost and nothing is missed.
 */
function folio_core_has_too_many_links( string $message ): bool {
	return preg_match_all( '#https?://#i', $message ) >= 3;
}

/**
 * Store a validated enquiry.
 *
 * @return array{ok:bool,id:int,reference:string,error:string}
 */
function folio_core_insert_enquiry( array $clean, string $source = '' ): array {
	global $wpdb;

	$fail = static fn( string $why ): array => array(
		'ok'        => false,
		'id'        => 0,
		'reference' => '',
		'error'     => $why,
	);

	$status = folio_core_has_too_many_links( (string) ( $clean['message'] ?? '' ) ) ? 'spam' : 'new';
	$now    = current_time( 'mysql' );

	for ( $attempt = 0; $attempt < 3; $attempt++ ) {
		$reference = folio_core_generate_reference();

		$inserted = $wpdb->insert(
			folio_core_table(),
			array(
				'reference'  => $reference,
				'name'       => $clean['name'] ?? '',
				'email'      => $clean['email'] ?? '',
				'company'    => $clean['company'] ?? '',
				'budget'     => $clean['budget'] ?? '',
				'message'    => $clean['message'] ?? '',
				'source'     => mb_substr( $source, 0, 190 ),
				'status'     => $status,
				'created_at' => $now,
				'updated_at' => $now,
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		if ( false !== $inserted ) {
			return array(
				'ok'        => true,
				'id'        => (int) $wpdb->insert_id,
				'reference' => $reference,
				'error'     => '',
			);
		}

		if ( ! str_contains( (string) $wpdb->last_error, 'Duplicate' ) ) {
			break;
		}
	}

	if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		error_log( 'folio-core: enquiry insert failed — ' . $wpdb->last_error ); // phpcs:ignore
	}

	return $fail( 'db_error' );
}

/** One enquiry by reference (used by the thank-you panel). */
function folio_core_find_enquiry( string $reference ): ?object {
	global $wpdb;

	$reference = strtoupper( trim( $reference ) );

	if ( '' === $reference ) {
		return null;
	}

	$table = folio_core_table();
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the interpolated value is the table name, built from $wpdb->prefix
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE reference = %s LIMIT 1", $reference ) );

	// phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it
	return $row ?: null;
}

/** Move an enquiry to another status. Unknown values are refused. */
function folio_core_set_status( int $id, string $status ): bool {
	global $wpdb;

	if ( ! array_key_exists( $status, folio_core_statuses() ) ) {
		return false;
	}

	return false !== $wpdb->update(
		folio_core_table(),
		array(
			'status'     => $status,
			'updated_at' => current_time( 'mysql' ),
		),
		array( 'id' => $id ),
		array( '%s', '%s' ),
		array( '%d' )
	);
}

/** Delete an enquiry. */
function folio_core_delete( int $id ): bool {
	global $wpdb;

	return (bool) $wpdb->delete( folio_core_table(), array( 'id' => $id ), array( '%d' ) );
}

/**
 * A page of enquiries.
 *
 * @param array{status?:string,per_page?:int,page?:int} $args
 * @return array{rows:object[],total:int,new:int}
 */
function folio_core_get_enquiries( array $args = array() ): array {
	global $wpdb;

	$args = wp_parse_args(
		$args,
		array(
			'status'   => '',
			'per_page' => 20,
			'page'     => 1,
		)
	);

	$table  = folio_core_table();
	$where  = '1=1';
	$params = array();

	if ( '' !== $args['status'] && array_key_exists( $args['status'], folio_core_statuses() ) ) {
		$where   .= ' AND status = %s';
		$params[] = $args['status'];
	}

	$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where}";
	$total     = (int) ( $params
		? $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) ) // phpcs:ignore WordPress.DB.PreparedSQL
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- the SQL is assembled from a placeholder list and passed to $wpdb->prepare() on the same line
		: $wpdb->get_var( $count_sql ) );

	$per_page = max( 1, min( 100, (int) $args['per_page'] ) );
	$offset   = ( max( 1, (int) $args['page'] ) - 1 ) * $per_page;

	$sql = "SELECT * FROM {$table} WHERE {$where} ORDER BY created_at DESC, id DESC LIMIT {$per_page} OFFSET {$offset}";

	$rows = $params
		? $wpdb->get_results( $wpdb->prepare( $sql, $params ) ) // phpcs:ignore WordPress.DB.PreparedSQL
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- the SQL is assembled from a placeholder list and passed to $wpdb->prepare() on the same line
		: $wpdb->get_results( $sql );

	return array(
		'rows'  => is_array( $rows ) ? $rows : array(),
		'total' => $total,
		'new'   => folio_core_count_new(),
	);
}

/** How many enquiries are still unread — the dashboard widget's number. */
function folio_core_count_new(): int {
	global $wpdb;

	$table = folio_core_table();

	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the interpolated value is the table name, built from $wpdb->prefix
	return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE status = 'new'" );
}
