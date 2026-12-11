<?php
/**
 * Appointments: the table, slot generation, conflict detection, and every
 * read/write.
 *
 * ── The idea that makes this project different ──────────────────────────────
 * Projects 01–03 counted *capacity* ("20 covers per slot"). A clinic is not
 * like that: one doctor sees one patient at 09:30. So instead of a number, the
 * slot itself is the resource, and the database enforces it:
 *
 *     slot_key VARCHAR(64) NULL,  UNIQUE KEY slot_key (slot_key)
 *     slot_key = 'd12-2026-12-10-09:30' while the appointment is live
 *     slot_key = NULL                    when it is cancelled
 *
 * A UNIQUE index treats NULLs as distinct, so cancelling frees the slot while a
 * second live insert for the same slot fails at the *database*, not just in PHP.
 * Two people clicking "book" in the same second cannot both win — the second
 * insert returns a duplicate-key error and is shown "that slot just went".
 *
 * @package ShebaCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Statuses and which of them hold a slot. */
function sheba_core_statuses(): array {
	return array(
		'pending'   => __( 'Pending', 'sheba-core' ),
		'confirmed' => __( 'Confirmed', 'sheba-core' ),
		'completed' => __( 'Completed', 'sheba-core' ),
		'cancelled' => __( 'Cancelled', 'sheba-core' ),
		'no_show'   => __( 'No-show', 'sheba-core' ),
	);
}

/** Statuses that occupy the slot. Everything else releases it. */
function sheba_core_holding_statuses(): array {
	return array( 'pending', 'confirmed' );
}

/** How far ahead a patient may book. */
function sheba_core_max_days_ahead(): int {
	return (int) apply_filters( 'sheba_core_max_days_ahead', 45 );
}

/** Minimum notice: a slot starting sooner than this cannot be booked. */
function sheba_core_lead_minutes(): int {
	return (int) apply_filters( 'sheba_core_lead_minutes', 60 );
}

/** Table name from the prefix. */
function sheba_core_table(): string {
	global $wpdb;

	return $wpdb->prefix . 'sheba_appointments';
}

/** Create or upgrade the table. */
function sheba_core_install_table(): void {
	global $wpdb;

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$table   = sheba_core_table();
	$collate = $wpdb->get_charset_collate();

	/*
	 * appointment_time and slot_key are strings on purpose:
	 *  - a TIME column stores '09:30:00' and every comparison against '09:30'
	 *    then depends on the engine's coercion (learned the hard way in
	 *    project 02);
	 *  - slot_key carries the uniqueness rule, so it must be an exact string.
	 */
	$sql = "CREATE TABLE {$table} (
		id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
		reference VARCHAR(20) NOT NULL,
		doctor_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
		doctor_name VARCHAR(150) NOT NULL DEFAULT '',
		department VARCHAR(150) NOT NULL DEFAULT '',
		patient_name VARCHAR(120) NOT NULL,
		phone VARCHAR(15) NOT NULL,
		email VARCHAR(190) NOT NULL DEFAULT '',
		appointment_date DATE NOT NULL,
		appointment_time VARCHAR(5) NOT NULL DEFAULT '00:00',
		slot_key VARCHAR(64) NULL DEFAULT NULL,
		reason TEXT NULL,
		status VARCHAR(20) NOT NULL DEFAULT 'pending',
		created_at DATETIME NOT NULL DEFAULT '1970-01-01 00:00:00',
		updated_at DATETIME NOT NULL DEFAULT '1970-01-01 00:00:00',
		PRIMARY KEY  (id),
		UNIQUE KEY reference (reference),
		UNIQUE KEY slot_key (slot_key),
		KEY doctor_date (doctor_id, appointment_date),
		KEY status (status),
		KEY phone (phone)
	) {$collate};";

	dbDelta( $sql );
}

/** "09:30" → 570 and back. */
function sheba_core_to_minutes( string $clock ): int {
	$parts = explode( ':', $clock );

	return ( 2 === count( $parts ) ) ? ( (int) $parts[0] * 60 ) + (int) $parts[1] : 0;
}

function sheba_core_to_clock( int $minutes ): string {
	return sprintf( '%02d:%02d', intdiv( $minutes, 60 ), $minutes % 60 );
}

/** Format a slot for display in the site's locale. */
function sheba_core_format_time( string $clock ): string {
	$tz    = wp_timezone();
	$today = new DateTimeImmutable( 'today', $tz );

	return wp_date( get_option( 'time_format' ), $today->getTimestamp() + ( sheba_core_to_minutes( $clock ) * 60 ), $tz );
}

/**
 * A doctor's working days as an array of weekday indexes (0 = Sunday).
 * Stored as a comma list in meta; anything invalid falls back to Sat–Thu.
 */
function sheba_core_doctor_days( int $doctor_id ): array {
	$raw = (string) get_post_meta( $doctor_id, '_sheba_days', true );

	if ( '' === $raw ) {
		return array( 0, 1, 2, 3, 4, 6 ); // Friday off — the local weekend.
	}

	$days = array_filter(
		array_map( 'intval', explode( ',', $raw ) ),
		static fn( $d ) => $d >= 0 && $d <= 6
	);

	return $days ? array_values( array_unique( $days ) ) : array( 0, 1, 2, 3, 4, 6 );
}

/** A doctor's chamber start, end, and slot length. */
function sheba_core_doctor_hours( int $doctor_id ): array {
	$start = (string) get_post_meta( $doctor_id, '_sheba_start', true );
	$end   = (string) get_post_meta( $doctor_id, '_sheba_end', true );
	$step  = (int) get_post_meta( $doctor_id, '_sheba_slot_minutes', true );

	$valid = static fn( string $c ): bool => (bool) preg_match( '/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $c );

	return array(
		'start' => $valid( $start ) ? $start : '09:00',
		'end'   => $valid( $end ) ? $end : '13:00',
		'step'  => in_array( $step, array( 10, 15, 20, 30, 45 ), true ) ? $step : 15,
	);
}

/** The slot_key for a doctor/date/time. Empty when any part is invalid. */
function sheba_core_slot_key( int $doctor_id, string $date, string $time ): string {
	if ( $doctor_id <= 0 || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || ! preg_match( '/^\d{2}:\d{2}$/', $time ) ) {
		return '';
	}

	return 'd' . $doctor_id . '-' . $date . '-' . $time;
}

/**
 * All slots for one doctor on one date.
 *
 * Each slot: ['time' => '09:30', 'state' => 'free|booked|past|closed']
 * The theme renders this; the validator re-checks it. One function, one truth.
 */
function sheba_core_slots( int $doctor_id, string $date ): array {
	global $wpdb;

	$doctor = get_post( $doctor_id );

	if ( ! $doctor || 'sheba_doctor' !== $doctor->post_type || 'publish' !== $doctor->post_status ) {
		return array();
	}

	$weekday = (int) ( new DateTimeImmutable( $date, wp_timezone() ) )->format( 'w' );

	if ( ! in_array( $weekday, sheba_core_doctor_days( $doctor_id ), true ) ) {
		return array(); // Doctor does not sit that day.
	}

	$hours = sheba_core_doctor_hours( $doctor_id );
	$start = sheba_core_to_minutes( $hours['start'] );
	$end   = sheba_core_to_minutes( $hours['end'] );
	$step  = $hours['step'];
	$table = sheba_core_table();

	// Everything already taken for that doctor/date, in one query.
	$taken = $wpdb->get_col(
		$wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the interpolated value is the table name, built from $wpdb->prefix
			"SELECT appointment_time FROM {$table}
			 WHERE doctor_id = %d AND appointment_date = %s AND slot_key IS NOT NULL",
			$doctor_id,
			$date
		)
	);

	$taken = array_flip( array_map( 'strval', (array) $taken ) );

	// "Past" is relative to the clinic's timezone, not the server's.
	$tz       = wp_timezone();
	$now      = new DateTimeImmutable( 'now', $tz );
	$cutoff   = $now->modify( '+' . sheba_core_lead_minutes() . ' minutes' );
	$is_today = $now->format( 'Y-m-d' ) === $date;

	$slots = array();

	for ( $cursor = $start; $cursor < $end; $cursor += $step ) {
		$clock = sheba_core_to_clock( $cursor );

		if ( isset( $taken[ $clock ] ) ) {
			$state = 'booked';
		} elseif ( $date < $now->format( 'Y-m-d' ) ) {
			$state = 'past';
		} elseif ( $is_today && $cutoff->getTimestamp() > ( new DateTimeImmutable( $date . ' ' . $clock, $tz ) )->getTimestamp() ) {
			$state = 'past';
		} else {
			$state = 'free';
		}

		$slots[] = array(
			'time'  => $clock,
			'state' => $state,
		);
	}

	return $slots;
}

/**
 * The next free slot for a doctor, searching forward. Used for the "next
 * available" line on doctor cards — and for the inevitable "when can I be seen?"
 * question at the front desk.
 *
 * @return array{date:string,time:string}|null
 */
function sheba_core_next_free( int $doctor_id, int $days_ahead = 14 ): ?array {
	$tz    = wp_timezone();
	$start = new DateTimeImmutable( 'now', $tz );

	for ( $i = 0; $i < $days_ahead; $i++ ) {
		$date = $start->modify( '+' . $i . ' days' )->format( 'Y-m-d' );

		foreach ( sheba_core_slots( $doctor_id, $date ) as $slot ) {
			if ( 'free' === $slot['state'] ) {
				return array(
					'date' => $date,
					'time' => $slot['time'],
				);
			}
		}
	}

	return null;
}

/**
 * Validate a booking request.
 *
 * @return array{clean:array,errors:array,slot_taken:bool}
 */
function sheba_core_validate_booking( array $input ): array {
	$errors = array();
	$clean  = array();

	// --- doctor -----------------------------------------------------------
	$doctor_id = (int) ( $input['doctor_id'] ?? 0 );
	$doctor    = $doctor_id ? get_post( $doctor_id ) : null;

	if ( ! $doctor || 'sheba_doctor' !== $doctor->post_type || 'publish' !== $doctor->post_status ) {
		$errors['doctor_id'] = __( 'Choose a doctor from the list.', 'sheba-core' );
	} else {
		$clean['doctor_id']   = $doctor_id;
		$clean['doctor_name'] = get_the_title( $doctor );
		$terms                = get_the_terms( $doctor, 'sheba_department' );
		$clean['department']  = ( is_array( $terms ) && $terms ) ? $terms[0]->name : '';
	}

	// --- date -------------------------------------------------------------
	$today  = wp_date( 'Y-m-d' );
	$last   = wp_date( 'Y-m-d', time() + ( sheba_core_max_days_ahead() * DAY_IN_SECONDS ) );
	$date   = sanitize_text_field( wp_unslash( (string) ( $input['appointment_date'] ?? '' ) ) );
	$parsed = DateTimeImmutable::createFromFormat( 'Y-m-d', $date, wp_timezone() );

	if ( ! $parsed || $parsed->format( 'Y-m-d' ) !== $date ) {
		$errors['appointment_date'] = __( 'Choose a date.', 'sheba-core' );
	} elseif ( $date < $today ) {
		$errors['appointment_date'] = __( 'That date has passed.', 'sheba-core' );
	} elseif ( $date > $last ) {
		$errors['appointment_date'] = sprintf(
			/* translators: %d: days ahead. */
			__( 'Appointments can be booked up to %d days ahead.', 'sheba-core' ),
			sheba_core_max_days_ahead()
		);
	} else {
		$clean['appointment_date'] = $date;
	}

	// --- time -------------------------------------------------------------
	$time       = sanitize_text_field( wp_unslash( (string) ( $input['appointment_time'] ?? '' ) ) );
	$slot_taken = false;

	if ( ! isset( $errors['doctor_id'] ) && ! isset( $errors['appointment_date'] ) ) {
		$slots = sheba_core_slots( $clean['doctor_id'], $clean['appointment_date'] );
		$found = null;

		foreach ( $slots as $slot ) {
			if ( $slot['time'] === $time ) {
				$found = $slot;
				break;
			}
		}

		if ( null === $found ) {
			// No slots at all means the doctor does not sit that day.
			$errors['appointment_time'] = $slots
				? __( 'Choose one of the available times.', 'sheba-core' )
				: __( 'This doctor does not hold a clinic on that day. Please pick another date.', 'sheba-core' );
		} elseif ( 'booked' === $found['state'] ) {
			$slot_taken                 = true;
			$errors['appointment_time'] = __( 'That slot was just booked. Please choose another.', 'sheba-core' );
		} elseif ( 'past' === $found['state'] ) {
			$errors['appointment_time'] = sprintf(
				/* translators: %d: minutes of notice. */
				__( 'That time is too soon — we need %d minutes notice.', 'sheba-core' ),
				sheba_core_lead_minutes()
			);
		} else {
			$clean['appointment_time'] = $time;
		}
	}

	// --- patient ----------------------------------------------------------
	$name = trim( preg_replace( '/\s+/', ' ', sanitize_text_field( wp_unslash( (string) ( $input['patient_name'] ?? '' ) ) ) ) );

	if ( mb_strlen( $name ) < 2 ) {
		$errors['patient_name'] = __( 'Please give the patient’s name.', 'sheba-core' );
	} elseif ( mb_strlen( $name ) > 120 ) {
		$errors['patient_name'] = __( 'That name is too long.', 'sheba-core' );
	} else {
		$clean['patient_name'] = $name;
	}

	$phone = preg_replace( '/\D+/', '', (string) ( $input['phone'] ?? '' ) );

	if ( ! preg_match( '/^01[3-9][0-9]{8}$/', $phone ) ) {
		$errors['phone'] = __( 'Enter an 11-digit mobile number, for example 01712345678.', 'sheba-core' );
	} else {
		$clean['phone'] = $phone;
	}

	$email_raw = trim( wp_unslash( (string) ( $input['email'] ?? '' ) ) );

	if ( '' === $email_raw ) {
		$clean['email'] = '';
	} elseif ( ! is_email( $email_raw ) ) {
		$errors['email'] = __( 'That email looks wrong — leave it empty if you prefer.', 'sheba-core' );
	} else {
		$clean['email'] = (string) sanitize_email( $email_raw );
	}

	$reason          = sanitize_textarea_field( wp_unslash( (string) ( $input['reason'] ?? '' ) ) );
	$clean['reason'] = mb_substr( $reason, 0, 500 );

	return array(
		'clean'      => $clean,
		'errors'     => $errors,
		'slot_taken' => $slot_taken,
	);
}

/** SHB-XXXXXX, no ambiguous characters. */
function sheba_core_generate_reference(): string {
	$alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
	$out      = '';

	for ( $i = 0; $i < 6; $i++ ) {
		$out .= $alphabet[ random_int( 0, strlen( $alphabet ) - 1 ) ];
	}

	return 'SHB-' . $out;
}

/**
 * Store a validated booking.
 *
 * The UNIQUE index on slot_key is the real guard: if a duplicate-key error comes
 * back, someone else took that slot between validation and insert.
 *
 * @return array{ok:bool,id:int,reference:string,error:string}
 */
function sheba_core_insert_booking( array $clean ): array {
	global $wpdb;

	$fail = static fn( string $why ): array => array(
		'ok'        => false,
		'id'        => 0,
		'reference' => '',
		'error'     => $why,
	);

	foreach ( array( 'doctor_id', 'appointment_date', 'appointment_time', 'patient_name', 'phone' ) as $required ) {
		if ( empty( $clean[ $required ] ) ) {
			return $fail( 'missing_' . $required );
		}
	}

	$slot_key = sheba_core_slot_key(
		(int) $clean['doctor_id'],
		(string) $clean['appointment_date'],
		(string) $clean['appointment_time']
	);

	$now = current_time( 'mysql' );

	// Attempt a few references; a duplicate slot_key is NOT retried — that slot is gone.
	for ( $attempt = 0; $attempt < 3; $attempt++ ) {
		$reference = sheba_core_generate_reference();

		$inserted = $wpdb->insert(
			sheba_core_table(),
			array(
				'reference'        => $reference,
				'doctor_id'        => (int) $clean['doctor_id'],
				'doctor_name'      => $clean['doctor_name'] ?? '',
				'department'       => $clean['department'] ?? '',
				'patient_name'     => $clean['patient_name'],
				'phone'            => $clean['phone'],
				'email'            => $clean['email'] ?? '',
				'appointment_date' => $clean['appointment_date'],
				'appointment_time' => $clean['appointment_time'],
				'slot_key'         => $slot_key,
				'reason'           => $clean['reason'] ?? '',
				'status'           => 'pending',
				'created_at'       => $now,
				'updated_at'       => $now,
			),
			array( '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		if ( false !== $inserted ) {
			return array(
				'ok'        => true,
				'id'        => (int) $wpdb->insert_id,
				'reference' => $reference,
				'error'     => '',
			);
		}

		$error = (string) $wpdb->last_error;

		// slot_key collision → the slot went while this patient was typing.
		if ( str_contains( $error, 'slot_key' ) || str_contains( $error, 'Duplicate entry' ) ) {
			if ( str_contains( $error, $slot_key ) ) {
				return $fail( 'slot_taken' );
			}

			continue; // reference collision — try another reference.
		}

		break;
	}

	if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		error_log( 'sheba-core: booking insert failed — ' . $wpdb->last_error ); // phpcs:ignore
	}

	return $fail( 'db_error' );
}

/** Move an appointment to another status, keeping slot_key honest. */
function sheba_core_set_status( int $id, string $status ): bool {
	global $wpdb;

	if ( ! array_key_exists( $status, sheba_core_statuses() ) ) {
		return false;
	}

	$table = sheba_core_table();
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the interpolated value is the table name, built from $wpdb->prefix
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );

	if ( ! $row ) {
		return false;
	}

	// Cancelling or marking no-show frees the slot (slot_key becomes NULL).
	// Confirming, or completing a visit that already happened, keeps it held —
	// that time is spent, so it must never be offered again.
	$keep = in_array( $status, sheba_core_holding_statuses(), true ) || 'completed' === $status;

	$slot_key = $keep ? sheba_core_slot_key( (int) $row->doctor_id, (string) $row->appointment_date, (string) $row->appointment_time ) : null;

	$updated = $wpdb->update(
		$table,
		array(
			'status'     => $status,
			'slot_key'   => $slot_key,
			'updated_at' => current_time( 'mysql' ),
		),
		array( 'id' => $id ),
		array( '%s', '%s', '%s' ),
		array( '%d' )
	);

	return false !== $updated;
}

/** Delete one appointment. */
function sheba_core_delete( int $id ): bool {
	global $wpdb;

	return (bool) $wpdb->delete( sheba_core_table(), array( 'id' => $id ), array( '%d' ) );
}

/** Look an appointment up by reference alone (it is the patient's receipt). */
function sheba_core_find_by_reference( string $reference ): ?object {
	global $wpdb;

	$reference = strtoupper( trim( $reference ) );

	if ( ! preg_match( '/^SHB-[A-Z0-9]{6}$/', $reference ) ) {
		return null;
	}

	$table = sheba_core_table();
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the interpolated value is the table name, built from $wpdb->prefix
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE reference = %s LIMIT 1", $reference ) );

	// phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it
	return $row ?: null;
}

/**
 * Look up by reference AND phone — the pair a patient actually knows.
 * Both must match, so a guessed reference alone reveals nothing.
 */
function sheba_core_find( string $reference, string $phone ): ?object {
	$phone = preg_replace( '/\D+/', '', $phone );
	$row   = sheba_core_find_by_reference( $reference );

	if ( ! $row || $phone !== (string) $row->phone ) {
		return null;
	}

	return $row;
}

/**
 * A page of appointments.
 *
 * @param array{status?:string,date?:string,doctor?:int,per_page?:int,page?:int} $args
 * @return array{rows:object[],total:int}
 */
function sheba_core_get_appointments( array $args = array() ): array {
	global $wpdb;

	$args = wp_parse_args(
		$args,
		array(
			'status'   => '',
			'date'     => '',
			'doctor'   => 0,
			'per_page' => 20,
			'page'     => 1,
		)
	);

	$where  = array( '1=1' );
	$params = array();

	if ( '' !== $args['status'] && array_key_exists( $args['status'], sheba_core_statuses() ) ) {
		$where[]  = 'status = %s';
		$params[] = $args['status'];
	}

	if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $args['date'] ) ) {
		$where[]  = 'appointment_date = %s';
		$params[] = $args['date'];
	}

	if ( (int) $args['doctor'] > 0 ) {
		$where[]  = 'doctor_id = %d';
		$params[] = (int) $args['doctor'];
	}

	$table     = sheba_core_table();
	$where_sql = implode( ' AND ', $where );
	$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}";

	$total = (int) ( $params
		? $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) ) // phpcs:ignore WordPress.DB.PreparedSQL
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- the SQL is assembled from a placeholder list and passed to $wpdb->prepare() on the same line
		: $wpdb->get_var( $count_sql ) );

	$per_page = max( 1, min( 100, (int) $args['per_page'] ) );
	$offset   = ( max( 1, (int) $args['page'] ) - 1 ) * $per_page;

	$sql = "SELECT * FROM {$table} WHERE {$where_sql}
			ORDER BY appointment_date DESC, appointment_time ASC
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
 * How booked a doctor's day is: ['free' => n, 'booked' => n] — the number the
 * admin screen and the runtime test both read.
 */
function sheba_core_day_summary( int $doctor_id, string $date ): array {
	$counts = array(
		'free'   => 0,
		'booked' => 0,
		'past'   => 0,
	);

	foreach ( sheba_core_slots( $doctor_id, $date ) as $slot ) {
		if ( isset( $counts[ $slot['state'] ] ) ) {
			++$counts[ $slot['state'] ];
		}
	}

	return $counts;
}
