<?php
/**
 * Package facts, and the two "repeater" fields.
 *
 * There is no JS row builder here. The itinerary and the departure calendar are
 * each ONE meta value written in a strict line format:
 *
 *     Day 1 | Launch to Kotka | Three hours down the Passur, then the watchtower.
 *     2027-01-15 | 12 | 0        ← date | seats | price difference per person
 *
 * The parser is the source of truth, not the textarea: on save the value is
 * re-written in canonical form, so a hand-typed mess comes back tidy or is
 * refused with a message. That keeps the data queryable, keeps the admin honest,
 * and means a package can be created by a script or by an import as easily as by
 * a human.
 *
 * @package Ghuraghuri_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The scalar package fields and their sanitisers. */
function ghuraghuri_package_fields(): array {
	return array(
		'days'              => array(
			'label'   => __( 'Days', 'ghuraghuri-core' ),
			'type'    => 'number',
			'default' => 3,
			'min'     => 1,
			'max'     => 21,
			'help'    => __( 'How many days the trip runs, counting the first morning.', 'ghuraghuri-core' ),
		),
		'nights'            => array(
			'label'   => __( 'Nights', 'ghuraghuri-core' ),
			'type'    => 'number',
			'default' => 2,
			'min'     => 0,
			'max'     => 20,
		),
		'base_price'        => array(
			'label'   => __( 'Base price per adult (৳)', 'ghuraghuri-core' ),
			'type'    => 'number',
			'default' => 12000,
			'min'     => 0,
			'max'     => 1000000,
			'help'    => __( 'Twin share, before seasonal adjustment, group discount and extras.', 'ghuraghuri-core' ),
		),
		'deposit_pct'       => array(
			'label'   => __( 'Deposit (%)', 'ghuraghuri-core' ),
			'type'    => 'number',
			'default' => 30,
			'min'     => 10,
			'max'     => 100,
		),
		'child_pct'         => array(
			'label'   => __( 'Child fare (% of adult)', 'ghuraghuri-core' ),
			'type'    => 'number',
			'default' => 60,
			'min'     => 0,
			'max'     => 100,
			'help'    => __( 'Applies to ages 3–11. Under 3 travel free.', 'ghuraghuri-core' ),
		),
		'single_supplement' => array(
			'label'   => __( 'Single supplement (৳)', 'ghuraghuri-core' ),
			'type'    => 'number',
			'default' => 6000,
			'min'     => 0,
			'max'     => 200000,
		),
		'min_group'         => array(
			'label'   => __( 'Minimum travellers', 'ghuraghuri-core' ),
			'type'    => 'number',
			'default' => 2,
			'min'     => 1,
			'max'     => 30,
		),
		'max_group'         => array(
			'label'   => __( 'Maximum travellers', 'ghuraghuri-core' ),
			'type'    => 'number',
			'default' => 16,
			'min'     => 1,
			'max'     => 40,
		),
		'starts_city'       => array(
			'label'   => __( 'Starts from', 'ghuraghuri-core' ),
			'type'    => 'text',
			'default' => 'Chattogram',
		),
		'summary'           => array(
			'label'   => __( 'One-line summary', 'ghuraghuri-core' ),
			'type'    => 'text',
			'default' => '',
			'help'    => __( 'Shown on cards. Keep it under 140 characters.', 'ghuraghuri-core' ),
		),
	);
}

/** Sanitise one scalar field. */
function ghuraghuri_sanitise_field( string $key, $value ) {
	$fields = ghuraghuri_package_fields();

	if ( ! isset( $fields[ $key ] ) ) {
		return '';
	}

	$field = $fields[ $key ];

	if ( 'number' === $field['type'] ) {
		$number = max( 0, (int) $value );

		if ( isset( $field['min'] ) ) {
			$number = max( (int) $field['min'], $number );
		}

		if ( isset( $field['max'] ) ) {
			$number = min( (int) $field['max'], $number );
		}

		return $number;
	}

	$text = sanitize_text_field( wp_unslash( (string) $value ) );

	return mb_substr( $text, 0, 140 );
}

/**
 * Parse the itinerary block.
 *
 * Accepts "Day n | Title | Detail" or "n | Title | Detail". Returns the rows it
 * could read plus the lines it could not, so the meta box can explain itself.
 *
 * @return array{rows: array<int,array{day:int,title:string,detail:string}>, bad: array<int,string>}
 */
function ghuraghuri_parse_itinerary( string $raw ): array {
	$rows = array();
	$bad  = array();
	$seen = array();

	$lines = preg_split( '/\r\n|\r|\n/', $raw );
	$lines = is_array( $lines ) ? $lines : array();

	foreach ( $lines as $index => $line ) {
		$line = trim( (string) $line );

		if ( '' === $line ) {
			continue;
		}

		if ( count( $rows ) >= 21 ) {
			$bad[] = sprintf(
				/* translators: %d: line number. */
				__( 'Line %d: a trip cannot have more than 21 stops.', 'ghuraghuri-core' ),
				$index + 1
			);
			break;
		}

		$parts = array_map( 'trim', explode( '|', $line ) );

		if ( count( $parts ) < 2 ) {
			$bad[] = sprintf(
				/* translators: %d: line number. */
				__( 'Line %d: use "Day 1 | Title | Detail".', 'ghuraghuri-core' ),
				$index + 1
			);
			continue;
		}

		$day = (int) preg_replace( '/\D+/', '', $parts[0] );

		if ( $day < 1 || $day > 21 ) {
			$bad[] = sprintf(
				/* translators: %d: line number. */
				__( 'Line %d: the day number must be between 1 and 21.', 'ghuraghuri-core' ),
				$index + 1
			);
			continue;
		}

		if ( isset( $seen[ $day ] ) ) {
			$bad[] = sprintf(
				/* translators: %d: day number. */
				__( 'Day %d appears twice.', 'ghuraghuri-core' ),
				$day
			);
			continue;
		}

		$title  = sanitize_text_field( $parts[1] );
		$detail = isset( $parts[2] ) ? sanitize_textarea_field( implode( ' | ', array_slice( $parts, 2 ) ) ) : '';

		if ( '' === $title ) {
			$bad[] = sprintf(
				/* translators: %d: line number. */
				__( 'Line %d: the stop needs a title.', 'ghuraghuri-core' ),
				$index + 1
			);
			continue;
		}

		$seen[ $day ] = true;
		$rows[]       = array(
			'day'    => $day,
			'title'  => mb_substr( $title, 0, 90 ),
			'detail' => mb_substr( $detail, 0, 600 ),
		);
	}

	usort( $rows, static fn( $a, $b ) => $a['day'] <=> $b['day'] );

	return array(
		'rows' => $rows,
		'bad'  => $bad,
	);
}

/** Write itinerary rows back in canonical form. */
function ghuraghuri_itinerary_to_text( array $rows ): string {
	$lines = array();

	foreach ( $rows as $row ) {
		$lines[] = trim( 'Day ' . (int) $row['day'] . ' | ' . $row['title'] . ' | ' . $row['detail'] );
	}

	return implode( "\n", $lines );
}

/**
 * Parse the departure calendar.
 *
 * "2027-01-15 | 12 | 0" — date, seats, optional price difference per person.
 * Past dates are dropped: a calendar that offers yesterday is a bug, not a
 * feature, and the booking form must not accept it either.
 *
 * @return array{rows: array<int,array{date:string,seats:int,delta:int}>, bad: array<int,string>}
 */
function ghuraghuri_parse_departures( string $raw ): array {
	$rows  = array();
	$bad   = array();
	$seen  = array();
	$today = current_time( 'Y-m-d' );

	$lines = preg_split( '/\r\n|\r|\n/', $raw );
	$lines = is_array( $lines ) ? $lines : array();

	foreach ( $lines as $index => $line ) {
		$line = trim( (string) $line );

		if ( '' === $line ) {
			continue;
		}

		if ( count( $rows ) >= 24 ) {
			$bad[] = __( 'A tour cannot have more than 24 departure dates.', 'ghuraghuri-core' );
			break;
		}

		$parts = array_map( 'trim', explode( '|', $line ) );
		$date  = $parts[0] ?? '';

		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || ! strtotime( $date ) ) {
			$bad[] = sprintf(
				/* translators: %d: line number. */
				__( 'Line %d: the date must be written as 2027-01-15.', 'ghuraghuri-core' ),
				$index + 1
			);
			continue;
		}

		if ( $date < $today ) {
			$bad[] = sprintf(
				/* translators: %s: date. */
				__( '%s is in the past and was dropped.', 'ghuraghuri-core' ),
				$date
			);
			continue;
		}

		if ( isset( $seen[ $date ] ) ) {
			$bad[] = sprintf(
				/* translators: %s: date. */
				__( '%s is listed twice.', 'ghuraghuri-core' ),
				$date
			);
			continue;
		}

		$seats = isset( $parts[1] ) ? max( 0, min( 60, (int) $parts[1] ) ) : 0;
		$delta = isset( $parts[2] ) ? (int) $parts[2] : 0;
		$delta = max( -100000, min( 100000, $delta ) );

		$seen[ $date ] = true;
		$rows[]        = array(
			'date'  => $date,
			'seats' => $seats,
			'delta' => $delta,
		);
	}

	usort( $rows, static fn( $a, $b ) => strcmp( $a['date'], $b['date'] ) );

	return array(
		'rows' => $rows,
		'bad'  => $bad,
	);
}

/** Write departures back in canonical form. */
function ghuraghuri_departures_to_text( array $rows ): string {
	$lines = array();

	foreach ( $rows as $row ) {
		$lines[] = $row['date'] . ' | ' . (int) $row['seats'] . ' | ' . (int) $row['delta'];
	}

	return implode( "\n", $lines );
}

/** The itinerary as rows. */
function ghuraghuri_get_itinerary( int $package_id ): array {
	$raw = (string) get_post_meta( $package_id, '_ghuraghuri_itinerary', true );

	return '' === $raw ? array() : ghuraghuri_parse_itinerary( $raw )['rows'];
}

/** Future departures, sorted. */
function ghuraghuri_get_departures( int $package_id ): array {
	$raw = (string) get_post_meta( $package_id, '_ghuraghuri_departures', true );

	if ( '' === $raw ) {
		return array();
	}

	$parsed = ghuraghuri_parse_departures( $raw );

	return $parsed['rows'];
}

/** One departure, or null. */
function ghuraghuri_get_departure( int $package_id, string $date ): ?array {
	foreach ( ghuraghuri_get_departures( $package_id ) as $row ) {
		if ( $row['date'] === $date ) {
			return $row;
		}
	}

	return null;
}

/** A scalar fact, with the field default as a fallback. */
function ghuraghuri_fact( int $package_id, string $key ) {
	$fields = ghuraghuri_package_fields();
	$value  = get_post_meta( $package_id, '_ghuraghuri_' . $key, true );

	if ( '' === $value || null === $value ) {
		return $fields[ $key ]['default'] ?? '';
	}

	return $value;
}

/** The cheapest adult price across future departures (base + delta). */
function ghuraghuri_from_price( int $package_id ): int {
	$base  = (int) ghuraghuri_fact( $package_id, 'base_price' );
	$dates = ghuraghuri_get_departures( $package_id );

	if ( ! $dates ) {
		return $base;
	}

	$prices = array_map( static fn( $row ) => $base + (int) $row['delta'], $dates );

	return (int) min( $prices );
}

/** Next departure date, or ''. */
function ghuraghuri_next_departure( int $package_id ): string {
	$dates = ghuraghuri_get_departures( $package_id );

	return $dates ? $dates[0]['date'] : '';
}

/** Includes / excludes: one item per line, at most 12 each. */
function ghuraghuri_parse_list( string $raw ): array {
	$lines = preg_split( '/\r\n|\r|\n/', $raw );
	$lines = is_array( $lines ) ? $lines : array();
	$out   = array();

	foreach ( $lines as $line ) {
		$line = trim( wp_strip_all_tags( (string) $line ) );

		if ( '' === $line ) {
			continue;
		}

		$out[] = mb_substr( $line, 0, 160 );

		if ( count( $out ) >= 12 ) {
			break;
		}
	}

	return $out;
}

/** Include and exclude lists for a package. */
function ghuraghuri_get_lists( int $package_id ): array {
	return array(
		'includes' => ghuraghuri_parse_list( (string) get_post_meta( $package_id, '_ghuraghuri_includes', true ) ),
		'excludes' => ghuraghuri_parse_list( (string) get_post_meta( $package_id, '_ghuraghuri_excludes', true ) ),
	);
}
