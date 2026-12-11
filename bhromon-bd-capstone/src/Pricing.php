<?php

/**
 * The price of a booking, in one place.
 *
 * The browser shows the same arithmetic live (public/assets/js/app.js), but this
 * is the number that is stored. A total that only exists in JavaScript is a total
 * a visitor can edit.
 *
 * Rules, deliberately simple and stated on the page:
 *   total = price per person × number of guests
 * There is no tax line, no service charge and no deposit, because inventing one
 * would mean quoting a number nobody can verify.
 */

declare( strict_types=1 );

final class Pricing {

	public const MIN_GUESTS = 1;
	public const MAX_GUESTS = 12;

	/**
	 * @return array{ok:bool,error:string,guests:int,unit_price:int,total:int}
	 */
	public static function quote( int $unitPrice, int $guests, string $currency = 'BDT ' ): array {
		$quote = array(
			'ok'         => true,
			'error'      => '',
			'guests'     => $guests,
			'unit_price' => $unitPrice,
			'total'      => 0,
		);

		if ( $unitPrice < 0 ) {
			$quote['ok']    = false;
			$quote['error'] = 'The price per person cannot be negative.';

			return $quote;
		}

		if ( $guests < self::MIN_GUESTS ) {
			$quote['ok']    = false;
			$quote['error'] = 'A booking needs at least one guest.';

			return $quote;
		}

		if ( $guests > self::MAX_GUESTS ) {
			$quote['ok']    = false;
			$quote['error'] = 'We can take at most ' . self::MAX_GUESTS . ' guests on one booking. For a bigger group, please contact us.';

			return $quote;
		}

		$quote['total'] = $unitPrice * $guests;

		return $quote;
	}

	/**
	 * Format an amount of whole taka. The currency string comes from config so
	 * the whole site prints money the same way.
	 */
	public static function money( int $amount, string $currency = 'BDT ' ): string {
		return $currency . number_format( $amount );
	}

	/**
	 * Guests are counted on the server. Anything that is not a whole number
	 * between the bounds is refused rather than silently corrected.
	 */
	public static function parseGuests( mixed $raw ): ?int {
		if ( is_int( $raw ) ) {
			$guests = $raw;
		} elseif ( is_string( $raw ) && preg_match( '/^\s*\d{1,2}\s*$/', $raw ) ) {
			$guests = (int) trim( $raw );
		} else {
			return null;
		}

		if ( $guests < self::MIN_GUESTS || $guests > self::MAX_GUESTS ) {
			return null;
		}

		return $guests;
	}
}
