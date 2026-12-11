<?php
/**
 * The quote engine.
 *
 * Everything here is a pure-ish function of (package facts, date, travellers,
 * extras) → integers. No HTTP, no globals beyond the post meta it reads, no
 * floating point left in the answer. That is deliberate: the booking handler
 * recomputes the quote from the package rather than trusting the numbers a form
 * posted, and the test harness reimplements these rules in Python to check them
 * from the outside.
 *
 * Rules, in order:
 *   1. unit       = round(base_price × season multiplier) + departure difference
 *   2. child      = round(unit × child_pct ÷ 100)          (ages 3–11; under 3 free)
 *   3. discount   = 10% on the adult subtotal for 7+ paying travellers,
 *                   5% for 4–6, otherwise none
 *   4. subtotal   = adults×unit − discount + children×child + extras
 *   5. deposit    = deposit_pct of the subtotal, rounded UP to the next ৳100,
 *                   never more than the subtotal
 *   6. balance    = subtotal − deposit
 *
 * @package Ghuraghuri_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Seasonal bands. A band may wrap the new year, which is why this is not a
 * simple between().
 */
function ghuraghuri_season_bands(): array {
	return array(
		'peak'     => array(
			'from'  => '12-15',
			'to'    => '01-15',
			'mult'  => 1.15,
			'label' => __( 'Peak season (+15%)', 'ghuraghuri-core' ),
		),
		'boishakh' => array(
			'from'  => '04-01',
			'to'    => '04-15',
			'mult'  => 1.15,
			'label' => __( 'Boishakh week (+15%)', 'ghuraghuri-core' ),
		),
		'monsoon'  => array(
			'from'  => '06-01',
			'to'    => '08-31',
			'mult'  => 0.90,
			'label' => __( 'Monsoon (-10%)', 'ghuraghuri-core' ),
		),
	);
}

/**
 * Which band a date falls in.
 *
 * @return array{key:string,label:string,mult:float}
 */
function ghuraghuri_season_for( string $date ): array {
	$month_day = substr( $date, 5, 5 );

	foreach ( ghuraghuri_season_bands() as $key => $band ) {
		$wraps = $band['from'] > $band['to'];
		$in    = $wraps
			? ( $month_day >= $band['from'] || $month_day <= $band['to'] )
			: ( $month_day >= $band['from'] && $month_day <= $band['to'] );

		if ( $in ) {
			return array(
				'key'   => $key,
				'label' => $band['label'],
				'mult'  => (float) $band['mult'],
			);
		}
	}

	return array(
		'key'   => 'standard',
		'label' => __( 'Standard season', 'ghuraghuri-core' ),
		'mult'  => 1.0,
	);
}

/**
 * Group discount for a number of paying travellers.
 *
 * @return array{pct:int,label:string}
 */
function ghuraghuri_group_discount( int $paying ): array {
	if ( $paying >= 7 ) {
		return array(
			'pct'   => 10,
			'label' => __( 'Group of 7 or more: 10% off', 'ghuraghuri-core' ),
		);
	}

	if ( $paying >= 4 ) {
		return array(
			'pct'   => 5,
			'label' => __( 'Group of 4–6: 5% off', 'ghuraghuri-core' ),
		);
	}

	return array(
		'pct'   => 0,
		'label' => '',
	);
}

/** Extras a booking can add. */
function ghuraghuri_extras_catalog(): array {
	return array(
		'pickup' => array(
			'label'  => __( 'Airport / station pickup', 'ghuraghuri-core' ),
			'amount' => 2500,
			'per'    => 'booking',
		),
		'single' => array(
			'label'  => __( 'Single room (one traveller per room)', 'ghuraghuri-core' ),
			'amount' => 0,
			'per'    => 'room',
		),
	);
}

/**
 * Quote a package.
 *
 * @param array{package_id?:int,date?:string,adults?:int,children?:int,infants?:int,extras?:array<int,string>,singles?:int} $args Raw-ish input; everything is cast here.
 * @return array<string,mixed>
 */
function ghuraghuri_quote( array $args ): array {
	$package_id = isset( $args['package_id'] ) ? max( 0, (int) $args['package_id'] ) : 0;
	$date       = isset( $args['date'] ) ? sanitize_text_field( (string) $args['date'] ) : '';
	$adults     = isset( $args['adults'] ) ? max( 0, min( 40, (int) $args['adults'] ) ) : 0;
	$children   = isset( $args['children'] ) ? max( 0, min( 20, (int) $args['children'] ) ) : 0;
	$infants    = isset( $args['infants'] ) ? max( 0, min( 10, (int) $args['infants'] ) ) : 0;
	$extras_in  = isset( $args['extras'] ) && is_array( $args['extras'] ) ? $args['extras'] : array();
	$singles    = isset( $args['singles'] ) ? max( 0, min( 20, (int) $args['singles'] ) ) : 0;

	$quote = array(
		'ok'           => false,
		'errors'       => array(),
		'package_id'   => $package_id,
		'date'         => $date,
		'adults'       => $adults,
		'children'     => $children,
		'infants'      => $infants,
		'singles'      => $singles,
		'travellers'   => $adults + $children + $infants,
		'paying'       => $adults + $children,
		'unit'         => 0,
		'child_unit'   => 0,
		'discount'     => array(
			'pct'    => 0,
			'amount' => 0,
			'label'  => '',
		),
		'extras'       => array(),
		'extras_total' => 0,
		'subtotal'     => 0,
		'deposit'      => 0,
		'balance'      => 0,
		'deposit_pct'  => 30,
		'season'       => ghuraghuri_season_for( '' === $date ? current_time( 'Y-m-d' ) : $date ),
		'seats_left'   => 0,
		'delta'        => 0,
	);

	$package = $package_id ? get_post( $package_id ) : null;

	if ( ! $package || 'ghuraghuri_package' !== $package->post_type || 'publish' !== $package->post_status ) {
		$quote['errors']['package'] = __( 'That tour is not on sale.', 'ghuraghuri-core' );

		return $quote;
	}

	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
		$quote['errors']['date'] = __( 'Pick a departure date.', 'ghuraghuri-core' );

		return $quote;
	}

	$departure = ghuraghuri_get_departure( $package_id, $date );

	if ( ! $departure ) {
		$quote['errors']['date'] = __( 'That date is not a departure for this tour.', 'ghuraghuri-core' );

		return $quote;
	}

	$quote['seats_left'] = (int) $departure['seats'];
	$quote['delta']      = (int) $departure['delta'];

	if ( 0 === $adults ) {
		$quote['errors']['adults'] = __( 'At least one adult has to travel.', 'ghuraghuri-core' );
	}

	$min_group = max( 1, (int) ghuraghuri_fact( $package_id, 'min_group' ) );
	$max_group = max( $min_group, (int) ghuraghuri_fact( $package_id, 'max_group' ) );

	if ( $quote['paying'] < $min_group ) {
		$quote['errors']['group'] = sprintf(
			/* translators: %d: minimum number of travellers. */
			__( 'This tour runs with at least %d paying travellers.', 'ghuraghuri-core' ),
			$min_group
		);
	}

	if ( $quote['travellers'] > $max_group ) {
		$quote['errors']['group'] = sprintf(
			/* translators: %d: maximum number of travellers. */
			__( 'This tour takes at most %d travellers per departure.', 'ghuraghuri-core' ),
			$max_group
		);
	}

	if ( $quote['travellers'] > (int) $departure['seats'] ) {
		$quote['errors']['seats'] = sprintf(
			/* translators: %d: seats left. */
			_n( 'Only %d seat is left on that date.', 'Only %d seats are left on that date.', (int) $departure['seats'], 'ghuraghuri-core' ),
			(int) $departure['seats']
		);
	}

	$season = ghuraghuri_season_for( $date );

	$base = (int) ghuraghuri_fact( $package_id, 'base_price' );
	$unit = (int) round( $base * $season['mult'] ) + (int) $departure['delta'];

	$child_pct = (int) ghuraghuri_fact( $package_id, 'child_pct' );
	$child     = (int) round( $unit * $child_pct / 100 );

	$discount        = ghuraghuri_group_discount( $quote['paying'] );
	$adult_subtotal  = $adults * $unit;
	$discount_amount = (int) round( $adult_subtotal * $discount['pct'] / 100 );

	$catalog      = ghuraghuri_extras_catalog();
	$extras       = array();
	$extras_total = 0;

	foreach ( $extras_in as $key ) {
		$key = sanitize_key( (string) $key );

		if ( ! isset( $catalog[ $key ] ) ) {
			continue;
		}

		$amount = 'single' === $key
			? (int) ghuraghuri_fact( $package_id, 'single_supplement' ) * max( 1, $singles )
			: (int) $catalog[ $key ]['amount'];

		if ( $amount <= 0 ) {
			continue;
		}

		$extras[]      = array(
			'key'    => $key,
			'label'  => $catalog[ $key ]['label'],
			'amount' => $amount,
		);
		$extras_total += $amount;
	}

	$subtotal = $adult_subtotal - $discount_amount + ( $children * $child ) + $extras_total;
	$subtotal = max( 0, $subtotal );

	$deposit_pct = (int) ghuraghuri_fact( $package_id, 'deposit_pct' );
	$deposit     = (int) ( ceil( $subtotal * $deposit_pct / 100 / 100 ) * 100 );
	$deposit     = min( $deposit, $subtotal );

	$quote['unit']         = $unit;
	$quote['child_unit']   = $child;
	$quote['discount']     = array(
		'pct'    => (int) $discount['pct'],
		'amount' => $discount_amount,
		'label'  => $discount['label'],
	);
	$quote['extras']       = $extras;
	$quote['extras_total'] = $extras_total;
	$quote['subtotal']     = $subtotal;
	$quote['deposit_pct']  = $deposit_pct;
	$quote['deposit']      = $deposit;
	$quote['balance']      = $subtotal - $deposit;
	$quote['season']       = $season;
	$quote['ok']           = ! $quote['errors'];

	return $quote;
}

/**
 * The same quote from a query string / $_GET / $_POST payload.
 *
 * @param array<string,mixed> $input Usually $_GET or $_POST.
 */
function ghuraghuri_quote_from_input( array $input ): array {
	$extras = array();

	if ( isset( $input['extras'] ) ) {
		$raw = is_array( $input['extras'] ) ? $input['extras'] : array( $input['extras'] );

		foreach ( $raw as $extra ) {
			$extras[] = sanitize_key( wp_unslash( (string) $extra ) );
		}
	}

	return ghuraghuri_quote(
		array(
			'package_id' => isset( $input['package_id'] ) ? absint( wp_unslash( $input['package_id'] ) ) : 0,
			'date'       => isset( $input['date'] ) ? sanitize_text_field( wp_unslash( $input['date'] ) ) : '',
			'adults'     => isset( $input['adults'] ) ? absint( wp_unslash( $input['adults'] ) ) : 0,
			'children'   => isset( $input['children'] ) ? absint( wp_unslash( $input['children'] ) ) : 0,
			'infants'    => isset( $input['infants'] ) ? absint( wp_unslash( $input['infants'] ) ) : 0,
			'extras'     => $extras,
			'singles'    => isset( $input['singles'] ) ? absint( wp_unslash( $input['singles'] ) ) : 0,
		)
	);
}

/** ৳12,500 — grouped, no decimals, because taka do the work here. */
function ghuraghuri_money( $amount ): string {
	return '৳' . number_format_i18n( (float) $amount, 0 );
}

/** A taka figure as a plain number for schema and JSON. */
function ghuraghuri_money_plain( $amount ): string {
	return (string) (int) $amount;
}

/** "15 Jan 2027". */
function ghuraghuri_date( string $date ): string {
	$stamp = strtotime( $date . ' 12:00:00' );

	return $stamp ? wp_date( 'j M Y', $stamp ) : $date;
}

/** "3 days / 2 nights". */
function ghuraghuri_length_line( int $package_id ): string {
	$days   = (int) ghuraghuri_fact( $package_id, 'days' );
	$nights = (int) ghuraghuri_fact( $package_id, 'nights' );

	return sprintf(
		/* translators: 1: days, 2: nights. */
		__( '%1$d days / %2$d nights', 'ghuraghuri-core' ),
		$days,
		$nights
	);
}
