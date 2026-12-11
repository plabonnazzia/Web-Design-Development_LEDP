<?php
/**
 * Opening hours: the stored option, the "open right now" test, and the
 * formatting used by both the shortcode and the theme's footer.
 *
 * Timezone correctness matters more here than anywhere else in this plugin:
 * "are we open?" must be answered in the *restaurant's* timezone, which
 * wp_timezone() gives us and bare date()/time() does not.
 *
 * @package SwadCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sanitised hours array, always 7 entries keyed 0 (Sunday) … 6 (Saturday).
 *
 * Anything malformed in the option falls back to the default for that day
 * rather than rendering "open – close".
 */
function swad_core_hours(): array {
	$stored   = get_option( 'swad_core_hours', array() );
	$defaults = swad_core_default_hours();
	$hours    = array();

	for ( $day = 0; $day <= 6; $day++ ) {
		$row = is_array( $stored ) && isset( $stored[ $day ] ) && is_array( $stored[ $day ] )
			? $stored[ $day ]
			: $defaults[ $day ];

		$open   = swad_core_valid_clock( (string) ( $row['open'] ?? '' ) );
		$close  = swad_core_valid_clock( (string) ( $row['close'] ?? '' ) );
		$closed = ! empty( $row['closed'] ) || '' === $open || '' === $close;

		$hours[ $day ] = array(
			'open'   => $open,
			'close'  => $close,
			'closed' => $closed,
		);
	}

	return $hours;
}

/** True only for a strict 24-hour HH:MM string. */
function swad_core_valid_clock( string $clock ): string {
	if ( ! preg_match( '/^([01][0-9]|2[0-3]):([0-5][0-9])$/', $clock ) ) {
		return '';
	}

	return $clock;
}

/**
 * Is the restaurant open at a given timestamp? Defaults to now.
 *
 * Handles the case that catches everyone: a closing time after midnight
 * (e.g. 01:00) is treated as the next day's early hours, not as "17 hours
 * before opening".
 */
function swad_core_is_open_now( ?int $timestamp = null ): bool {
	$timestamp = $timestamp ?? time();
	$timezone  = wp_timezone();
	$now       = ( new DateTimeImmutable( '@' . $timestamp ) )->setTimezone( $timezone );

	$weekday = (int) $now->format( 'w' );
	$minutes = ( (int) $now->format( 'G' ) * 60 ) + (int) $now->format( 'i' );

	// Check today's window first.
	$today = swad_core_hours()[ $weekday ];

	if ( empty( $today['closed'] ) ) {
		$open  = swad_core_to_minutes( $today['open'] );
		$close = swad_core_to_minutes( $today['close'] );

		if ( $close > $open ) {
			// Ordinary window inside one day: 11:30–22:30.
			if ( $minutes >= $open && $minutes < $close ) {
				return true;
			}
		} elseif ( $minutes >= $open ) {
			// Window that runs past midnight (18:00–01:00): the evening half
			// belongs to today. Before this branch existed, a restaurant open
			// until 01:00 reported itself "closed" at 19:00.
			return true;
		}
	}

	// Then yesterday's window, which may run past midnight.
	$yesterday_day = ( $weekday + 6 ) % 7;
	$yesterday     = swad_core_hours()[ $yesterday_day ];

	if ( empty( $yesterday['closed'] ) ) {
		$open  = swad_core_to_minutes( $yesterday['open'] );
		$close = swad_core_to_minutes( $yesterday['close'] );

		// Only a window that wraps counts here: close < open means it ran late.
		if ( $close < $open && $minutes < $close ) {
			return true;
		}
	}

	return false;
}

/**
 * Human sentence for the current state, for the header badge.
 *
 * @return array{state:string,label:string} state = open|closed|closing-soon
 */
function swad_core_open_state( ?int $timestamp = null ): array {
	$timestamp = $timestamp ?? time();
	$timezone  = wp_timezone();
	$now       = ( new DateTimeImmutable( '@' . $timestamp ) )->setTimezone( $timezone );
	$weekday   = (int) $now->format( 'w' );
	$minutes   = ( (int) $now->format( 'G' ) * 60 ) + (int) $now->format( 'i' );
	$today     = swad_core_hours()[ $weekday ];

	if ( ! swad_core_is_open_now( $timestamp ) ) {
		return array(
			'state' => 'closed',
			'label' => __( 'Closed right now', 'swad-core' ),
		);
	}

	$close = swad_core_to_minutes( $today['close'] );
	$open  = swad_core_to_minutes( $today['open'] );

	// "Closing soon" = less than 45 minutes left. Only meaningful for a window
	// inside one day; a window that wraps past midnight has hours still to run.
	if ( $close > $open && $close > $minutes && ( $close - $minutes ) <= 45 ) {
		return array(
			'state' => 'closing-soon',
			'label' => __( 'Closing soon', 'swad-core' ),
		);
	}

	return array(
		'state' => 'open',
		'label' => __( 'Open now', 'swad-core' ),
	);
}

/**
 * Localised weekday names, Monday first (how a menu is read in this market).
 *
 * @return array<int,string> keyed by the 0=Sunday index WordPress uses.
 */
function swad_core_week_order(): array {
	return array( 1, 2, 3, 4, 5, 6, 0 );
}

/** One row of the hours table: "11:30 – 22:30" or "Closed". */
function swad_core_hours_row( int $day ): string {
	$row = swad_core_hours()[ $day ] ?? null;

	if ( ! $row || $row['closed'] ) {
		return __( 'Closed', 'swad-core' );
	}

	return sprintf(
		/* translators: 1: opening time, 2: closing time. */
		__( '%1$s – %2$s', 'swad-core' ),
		swad_core_format_time( $row['open'] ),
		swad_core_format_time( $row['close'] )
	);
}

/** The day index whose name we want today (for the "today" highlight). */
function swad_core_today_index(): int {
	return (int) wp_date( 'w' );
}
