<?php
/**
 * Reservations: schema, defaults, capacity maths and every read/write.
 *
 * Why a custom table? A booking is a row with a date, a time, a party size and
 * a status. The menu page asks "how many covers are left at 19:30 on Friday?"
 * — that is a SUM over one slot, not a WP_Query over meta. And two guests
 * booking the last table at the same second must not both succeed.
 *
 * The capacity rule lives in swad_core_slot_remaining() so the form, the admin
 * screen and the tests all agree on one number.
 *
 * @package SwadCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Covers we can seat per service slot. Filterable so a client can tune it. */
function swad_core_slot_capacity_total(): int {
	return (int) apply_filters( 'swad_core_slot_capacity', 20 );
}

/** Bookings further ahead than this are refused. */
function swad_core_max_days_ahead(): int {
	return (int) apply_filters( 'swad_core_max_days_ahead', 60 );
}

/** Largest party we take online; bigger parties must phone. */
function swad_core_max_party(): int {
	return (int) apply_filters( 'swad_core_max_party', 12 );
}

/** Statuses a booking may have. Anything else is refused by the setter. */
function swad_core_statuses(): array {
	return array(
		'pending'   => __( 'Pending', 'swad-core' ),
		'confirmed' => __( 'Confirmed', 'swad-core' ),
		'cancelled' => __( 'Cancelled', 'swad-core' ),
		'seated'    => __( 'Seated', 'swad-core' ),
	);
}

/** Table name from the site prefix — never from input. */
function swad_core_table(): string {
	global $wpdb;

	return $wpdb->prefix . 'swad_reservations';
}

/**
 * Create or upgrade the table. dbDelta diffs the schema, so this is safe to run
 * on every activation and every version bump.
 */
function swad_core_install_table(): void {
	global $wpdb;

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$table   = swad_core_table();
	$collate = $wpdb->get_charset_collate();

	/*
	 * booking_time is VARCHAR(5) on purpose — a slot is 'HH:MM' from a fixed
	 * list, not a time to do arithmetic on. A TIME column stores '19:30:00',
	 * and the capacity SUM compares against '19:30': MySQL coerces that,
	 * SQLite does not, so the same code would count seats on one engine and
	 * silently count none on the other.
	 */
	$sql = "CREATE TABLE {$table} (
		id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
		code VARCHAR(20) NOT NULL,
		guest_name VARCHAR(120) NOT NULL,
		phone VARCHAR(15) NOT NULL,
		email VARCHAR(190) NOT NULL DEFAULT '',
		booking_date DATE NOT NULL,
		booking_time VARCHAR(5) NOT NULL DEFAULT '00:00',
		party_size SMALLINT(3) UNSIGNED NOT NULL DEFAULT 2,
		slot_label VARCHAR(30) NOT NULL DEFAULT '',
		notes TEXT NULL,
		status VARCHAR(20) NOT NULL DEFAULT 'pending',
		created_at DATETIME NOT NULL DEFAULT '1970-01-01 00:00:00',
		updated_at DATETIME NOT NULL DEFAULT '1970-01-01 00:00:00',
		PRIMARY KEY  (id),
		UNIQUE KEY code (code),
		KEY slot (booking_date, booking_time),
		KEY status (status),
		KEY phone (phone)
	) {$collate};";

	dbDelta( $sql );
}

/**
 * Default opening hours, written once. Shape: day index (0=Sunday) => array.
 * A closed day has open/close set to '' and 'closed' => true.
 */
function swad_core_default_hours(): array {
	$weekday = array(
		'open'   => '11:30',
		'close'  => '22:30',
		'closed' => false,
	);

	return array(
		0 => array(
			'open'   => '12:00',
			'close'  => '22:00',
			'closed' => false,
		), // Sunday
		1 => $weekday,
		2 => $weekday,
		3 => $weekday,
		4 => array(
			'open'   => '11:30',
			'close'  => '23:00',
			'closed' => false,
		), // Thursday
		5 => array(
			'open'   => '11:30',
			'close'  => '23:00',
			'closed' => false,
		), // Friday
		6 => $weekday,
	);
}

/** Write the option only if it is missing — never overwrite a client's hours. */
function swad_core_install_defaults(): void {
	if ( false === get_option( 'swad_core_hours', false ) ) {
		add_option( 'swad_core_hours', swad_core_default_hours(), '', false );
	}

	if ( false === get_option( 'swad_core_slot_minutes', false ) ) {
		add_option( 'swad_core_slot_minutes', 30, '', false );
	}
}

/**
 * The service slots a guest may pick: every N minutes inside the two service
 * windows (lunch 12:00–15:00, dinner 18:00–22:00).
 *
 * @return string[] e.g. ['12:00','12:30',…,'14:30','18:00',…,'21:30']
 */
function swad_core_service_slots(): array {
	$step    = max( 15, (int) get_option( 'swad_core_slot_minutes', 30 ) );
	$windows = array(
		array( '12:00', '15:00' ),
		array( '18:00', '22:00' ),
	);

	$slots = array();

	foreach ( $windows as $window ) {
		list( $start, $end ) = $window;

		$cursor = swad_core_to_minutes( $start );
		$limit  = swad_core_to_minutes( $end );

		// The last bookable slot is one step before the window closes.
		while ( $cursor < $limit ) {
			$slots[] = swad_core_to_clock( $cursor );
			$cursor += $step;
		}
	}

	return apply_filters( 'swad_core_service_slots', $slots );
}

/** "19:30" → 1170. */
function swad_core_to_minutes( string $clock ): int {
	$parts = explode( ':', $clock );

	if ( 2 !== count( $parts ) ) {
		return 0;
	}

	return ( (int) $parts[0] * 60 ) + (int) $parts[1];
}

/** 1170 → "19:30". */
function swad_core_to_clock( int $minutes ): string {
	return sprintf( '%02d:%02d', intdiv( $minutes, 60 ), $minutes % 60 );
}

/**
 * Format a time the way the site's locale wants it, but keep HH:MM for storage.
 * Stored times are always 24h so string comparison in SQL works.
 */
function swad_core_format_time( string $clock ): string {
	$minutes  = swad_core_to_minutes( $clock );
	$timezone = wp_timezone();
	$today    = new DateTimeImmutable( 'today', $timezone );

	return wp_date( get_option( 'time_format' ), $today->getTimestamp() + ( $minutes * 60 ), $timezone );
}

/**
 * How many covers are already booked in one slot. Only pending and confirmed
 * bookings consume seats — cancelled and seated ones have released the table.
 */
function swad_core_slot_booked( string $date, string $time ): int {
	global $wpdb;

	$table = swad_core_table();
	$time  = substr( $time, 0, 5 ); // tolerate '19:30:00' from an older schema

	$total = $wpdb->get_var(
		$wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the interpolated value is the table name, built from $wpdb->prefix
			"SELECT COALESCE(SUM(party_size), 0) FROM {$table}
			 WHERE booking_date = %s AND booking_time = %s AND status IN ('pending','confirmed')",
			$date,
			$time
		)
	);

	return (int) $total;
}

/** Covers still available in one slot. Never negative. */
function swad_core_slot_remaining( string $date, string $time ): int {
	return max( 0, swad_core_slot_capacity_total() - swad_core_slot_booked( $date, $time ) );
}

/**
 * Validate raw form input. Returns [ 'clean' => array, 'errors' => array ].
 *
 * This is the only place that decides what a valid booking is. The handler
 * stores what comes out of here and nothing else.
 */
function swad_core_validate_booking( array $input ): array {
	$errors = array();
	$clean  = array();

	// --- name -------------------------------------------------------------
	$name = sanitize_text_field( wp_unslash( (string) ( $input['guest_name'] ?? '' ) ) );
	$name = trim( preg_replace( '/\s+/', ' ', $name ) );

	if ( mb_strlen( $name ) < 2 ) {
		$errors['guest_name'] = __( 'Please tell us your name (at least 2 characters).', 'swad-core' );
	} elseif ( mb_strlen( $name ) > 120 ) {
		$errors['guest_name'] = __( 'That name is too long.', 'swad-core' );
	} else {
		$clean['guest_name'] = $name;
	}

	// --- phone (Bangladesh mobile) ---------------------------------------
	$phone = preg_replace( '/\D+/', '', (string) ( $input['phone'] ?? '' ) );

	if ( ! preg_match( '/^01[3-9][0-9]{8}$/', $phone ) ) {
		$errors['phone'] = __( 'Enter an 11-digit mobile number, for example 01712345678.', 'swad-core' );
	} else {
		$clean['phone'] = $phone;
	}

	// --- email (optional) -------------------------------------------------
	// Validate what the guest typed, then sanitise. Doing it the other way
	// round is a silent-data-loss bug: sanitize_email( 'not-an-email' ) returns
	// an empty string, which the old code read as "no email given".
	$email_raw = trim( wp_unslash( (string) ( $input['email'] ?? '' ) ) );

	if ( '' === $email_raw ) {
		$clean['email'] = '';
	} elseif ( ! is_email( $email_raw ) ) {
		$errors['email'] = __( 'That email address looks wrong — leave it empty if you prefer.', 'swad-core' );
	} else {
		$clean['email'] = (string) sanitize_email( $email_raw );
	}

	// --- date -------------------------------------------------------------
	$today    = wp_date( 'Y-m-d' );
	$last_day = wp_date( 'Y-m-d', time() + ( swad_core_max_days_ahead() * DAY_IN_SECONDS ) );
	$date     = sanitize_text_field( wp_unslash( (string) ( $input['booking_date'] ?? '' ) ) );

	$parsed = DateTimeImmutable::createFromFormat( 'Y-m-d', $date, wp_timezone() );

	// createFromFormat is forgiving ("2026-02-31" rolls over), so re-compare.
	if ( ! $parsed || $parsed->format( 'Y-m-d' ) !== $date ) {
		$errors['booking_date'] = __( 'Pick a date from the calendar.', 'swad-core' );
	} elseif ( $date < $today ) {
		$errors['booking_date'] = __( 'That date has passed. Pick today or later.', 'swad-core' );
	} elseif ( $date > $last_day ) {
		$errors['booking_date'] = sprintf(
			/* translators: %d: number of days. */
			__( 'We take bookings up to %d days ahead.', 'swad-core' ),
			swad_core_max_days_ahead()
		);
	} else {
		$clean['booking_date'] = $date;
	}

	// --- time -------------------------------------------------------------
	$time  = sanitize_text_field( wp_unslash( (string) ( $input['booking_time'] ?? '' ) ) );
	$slots = swad_core_service_slots();

	if ( ! in_array( $time, $slots, true ) ) {
		$errors['booking_time'] = __( 'Choose one of the available times.', 'swad-core' );
	} else {
		$clean['booking_time'] = $time;
	}

	// --- party size -------------------------------------------------------
	$party = (int) ( $input['party_size'] ?? 0 );

	if ( $party < 1 || $party > swad_core_max_party() ) {
		$errors['party_size'] = sprintf(
			/* translators: %d: maximum party size. */
			__( 'Party size must be between 1 and %d. For larger groups please call us.', 'swad-core' ),
			swad_core_max_party()
		);
	} else {
		$clean['party_size'] = $party;
	}

	// --- notes (optional) -------------------------------------------------
	$notes = sanitize_textarea_field( wp_unslash( (string) ( $input['notes'] ?? '' ) ) );

	if ( mb_strlen( $notes ) > 500 ) {
		$errors['notes'] = __( 'Please keep notes under 500 characters.', 'swad-core' );
	} else {
		$clean['notes'] = $notes;
	}

	// --- capacity: only checked when the slot itself is valid -------------
	$is_capacity = false;

	if ( ! isset( $errors['booking_date'] ) && ! isset( $errors['booking_time'] ) && ! isset( $errors['party_size'] ) ) {
		$remaining = swad_core_slot_remaining( $clean['booking_date'], $clean['booking_time'] );

		if ( $clean['party_size'] > $remaining ) {
			$is_capacity = true;

			$errors['party_size'] = 0 === $remaining
				? __( 'That time is fully booked. Please try another slot.', 'swad-core' )
				: sprintf(
					/* translators: %d: number of covers left. */
					__( 'Only %d covers left at that time — reduce the party size or pick another slot.', 'swad-core' ),
					$remaining
				);
		}
	}

	// --- closed day check -------------------------------------------------
	if ( ! isset( $errors['booking_date'] ) ) {
		$weekday = (int) $parsed->format( 'w' );
		$hours   = swad_core_hours();

		if ( ! empty( $hours[ $weekday ]['closed'] ) ) {
			$errors['booking_date'] = __( 'We are closed that day. Please pick another date.', 'swad-core' );
		}
	}

	return array(
		'clean'    => $clean,
		'errors'   => $errors,
		// A flag, not a guess: the handler must not sniff message text to
		// decide which notice the guest sees.
		'capacity' => $is_capacity,
	);
}

/**
 * Generate a short, unambiguous confirmation code: SWD- then 6 characters from
 * an alphabet without I, O, 0 and 1 so it can be read over the phone.
 */
function swad_core_generate_code(): string {
	$alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
	$code     = '';

	for ( $i = 0; $i < 6; $i++ ) {
		$code .= $alphabet[ random_int( 0, strlen( $alphabet ) - 1 ) ];
	}

	return 'SWD-' . $code;
}

/**
 * Insert a validated booking.
 *
 * @param array $clean Output of swad_core_validate_booking()['clean'].
 * @return array{ok:bool,code:string,id:int,error:string}
 */
function swad_core_insert_reservation( array $clean ): array {
	global $wpdb;

	$fail = static function ( string $message ): array {
		return array(
			'ok'    => false,
			'code'  => '',
			'id'    => 0,
			'error' => $message,
		);
	};

	$required = array( 'guest_name', 'phone', 'booking_date', 'booking_time', 'party_size' );

	foreach ( $required as $key ) {
		if ( empty( $clean[ $key ] ) ) {
			return $fail( 'missing_' . $key );
		}
	}

	$now = current_time( 'mysql' );

	// Retry a couple of times in the (very unlikely) event of a code collision.
	for ( $attempt = 0; $attempt < 3; $attempt++ ) {
		$code = swad_core_generate_code();

		$inserted = $wpdb->insert(
			swad_core_table(),
			array(
				'code'         => $code,
				'guest_name'   => $clean['guest_name'],
				'phone'        => $clean['phone'],
				'email'        => $clean['email'] ?? '',
				'booking_date' => $clean['booking_date'],
				'booking_time' => $clean['booking_time'],
				'party_size'   => (int) $clean['party_size'],
				'slot_label'   => swad_core_format_time( $clean['booking_time'] ),
				'notes'        => $clean['notes'] ?? '',
				'status'       => 'pending',
				'created_at'   => $now,
				'updated_at'   => $now,
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s' )
		);

		if ( false !== $inserted ) {
			return array(
				'ok'    => true,
				'code'  => $code,
				'id'    => (int) $wpdb->insert_id,
				'error' => '',
			);
		}

		// Duplicate code → try again. Any other error → give up now.
		if ( ! str_contains( (string) $wpdb->last_error, 'Duplicate' ) ) {
			break;
		}
	}

	if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		error_log( 'swad-core: reservation insert failed — ' . $wpdb->last_error ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
	}

	return $fail( 'db_error' );
}

/** One booking by confirmation code, or null. Code is compared exactly. */
function swad_core_find_reservation( string $code ): ?object {
	global $wpdb;

	$code = strtoupper( trim( $code ) );

	if ( '' === $code ) {
		return null;
	}

	$table = swad_core_table();

	$row = $wpdb->get_row(
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the interpolated value is the table name, built from $wpdb->prefix
		$wpdb->prepare( "SELECT * FROM {$table} WHERE code = %s LIMIT 1", $code )
	);

	// phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it
	return $row ?: null;
}

/**
 * Move a booking to another status. Unknown statuses are refused, so a crafted
 * request cannot write "approved" or an empty string into the column.
 */
function swad_core_set_status( int $id, string $status ): bool {
	global $wpdb;

	if ( ! array_key_exists( $status, swad_core_statuses() ) ) {
		return false;
	}

	$updated = $wpdb->update(
		swad_core_table(),
		array(
			'status'     => $status,
			'updated_at' => current_time( 'mysql' ),
		),
		array( 'id' => $id ),
		array( '%s', '%s' ),
		array( '%d' )
	);

	return false !== $updated;
}

/** Delete one booking. Returns true when a row really went away. */
function swad_core_delete_reservation( int $id ): bool {
	global $wpdb;

	return (bool) $wpdb->delete( swad_core_table(), array( 'id' => $id ), array( '%d' ) );
}

/**
 * A page of bookings, newest booking date first, with optional filters.
 *
 * @param array{status?:string,date?:string,per_page?:int,page?:int} $args
 * @return array{rows:object[],total:int}
 */
function swad_core_get_reservations( array $args = array() ): array {
	global $wpdb;

	$defaults = array(
		'status'   => '',
		'date'     => '',
		'per_page' => 20,
		'page'     => 1,
	);

	$args = wp_parse_args( $args, $defaults );

	$where  = array( '1=1' );
	$params = array();

	if ( '' !== $args['status'] && array_key_exists( $args['status'], swad_core_statuses() ) ) {
		$where[]  = 'status = %s';
		$params[] = $args['status'];
	}

	if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $args['date'] ) ) {
		$where[]  = 'booking_date = %s';
		$params[] = $args['date'];
	}

	$table     = swad_core_table();
	$where_sql = implode( ' AND ', $where );

	$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}";
	$total     = (int) ( $params
		? $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) ) // phpcs:ignore WordPress.DB.PreparedSQL
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- the SQL is assembled from a placeholder list and passed to $wpdb->prepare() on the same line
		: $wpdb->get_var( $count_sql ) );

	// LIMIT/OFFSET cannot be placeholders, so they are cast, never interpolated raw.
	$per_page = max( 1, min( 100, (int) $args['per_page'] ) );
	$offset   = ( max( 1, (int) $args['page'] ) - 1 ) * $per_page;

	$sql = "SELECT * FROM {$table} WHERE {$where_sql}
			ORDER BY booking_date DESC, booking_time ASC
			LIMIT {$per_page} OFFSET {$offset}";

	$rows = $params
		? $wpdb->get_results( $wpdb->prepare( $sql, $params ) ) // phpcs:ignore WordPress.DB.PreparedSQL
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- the SQL is assembled from a placeholder list and passed to $wpdb->prepare() on the same line
		: $wpdb->get_results( $sql );

	return array(
		'rows'  => is_array( $rows ) ? $rows : array(),
		'total' => $total,
	);
}

/**
 * Covers booked per slot for one date — powers the admin day view and is the
 * function the runtime test asserts against.
 *
 * @return array<string,int> ['12:00' => 4, …] only slots with a booking.
 */
function swad_core_day_load( string $date ): array {
	global $wpdb;

	$table = swad_core_table();

	$rows = $wpdb->get_results(
		$wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the interpolated value is the table name, built from $wpdb->prefix
			"SELECT booking_time, SUM(party_size) AS covers FROM {$table}
			 WHERE booking_date = %s AND status IN ('pending','confirmed')
			 GROUP BY booking_time ORDER BY booking_time ASC",
			$date
		)
	);

	$load = array();

	foreach ( (array) $rows as $row ) {
		$load[ substr( (string) $row->booking_time, 0, 5 ) ] = (int) $row->covers;
	}

	return $load;
}
