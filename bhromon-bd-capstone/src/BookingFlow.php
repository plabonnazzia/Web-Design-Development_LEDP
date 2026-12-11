<?php

/**
 * The journey from "filled in the form" to "a row in the bookings table".
 *
 * It exists because the form can be submitted by a visitor who is not signed in
 * yet: booking.php validates it, stashes it in the session, and after sign-in or
 * registration this class finishes the job. One place, so the price and the rules
 * cannot be applied two different ways.
 *
 * The price is always read from the database here. Whatever the browser sent for
 * `price` or `total` is ignored — the only things taken from the request are the
 * tour, the number of guests, the date and the contact details.
 */

declare( strict_types=1 );

final class BookingFlow {

	private const SESSION_KEY = 'pending_booking';

	/**
	 * Keep a validated request across the sign-in redirect.
	 *
	 * @param array<string,mixed> $payload
	 */
	public static function stash( array $payload ): void {
		$_SESSION[ self::SESSION_KEY ] = $payload;
	}

	/**
	 * @return array<string,mixed>|null
	 */
	public static function stashed(): ?array {
		$pending = $_SESSION[ self::SESSION_KEY ] ?? null;

		return is_array( $pending ) ? $pending : null;
	}

	public static function clear(): void {
		unset( $_SESSION[ self::SESSION_KEY ] );
	}

	/**
	 * Create the booking. Everything that matters is re-checked against the
	 * database: the tour must still be published, the guest count must still be
	 * allowed, and the price is the tour's current price.
	 *
	 * @param array<string,mixed> $payload
	 * @return array{ok:bool,error:string,reference:string,id:int}
	 */
	public static function create( array $payload, int $userId ): array {
		$fail = static fn( string $message ): array => array( 'ok' => false, 'error' => $message, 'reference' => '', 'id' => 0 );

		if ( $userId <= 0 ) {
			return $fail( 'You need an account to store a booking.' );
		}

		$tour = TourRepository::findById( (int) ( $payload['tour_id'] ?? 0 ), true );
		if ( null === $tour ) {
			return $fail( 'That tour is no longer available.' );
		}

		$maxGuests = min( Pricing::MAX_GUESTS, (int) $tour['max_guests'] );
		$guests    = Pricing::parseGuests( $payload['guests'] ?? null );
		if ( null === $guests || $guests > $maxGuests ) {
			return $fail( 'This tour takes between 1 and ' . $maxGuests . ' guests.' );
		}

		$travelDate = iso_date( (string) ( $payload['travel_date'] ?? '' ) );
		if ( null === $travelDate || $travelDate <= date( 'Y-m-d' ) ) {
			return $fail( 'Choose a travel date in the future.' );
		}

		$validator = Validator::make(
			$payload,
			array(
				'customer_name'  => 'required|min:2|max:120|no_html',
				'customer_email' => 'required|email|max:190',
				'customer_phone' => 'required|phone',
				'notes'          => 'max:500|no_html',
			)
		);
		if ( $validator->fails() ) {
			return $fail( implode( ' ', $validator->errors() ) );
		}
		$clean = $validator->validated();

		// The price, from the database — never from the request.
		$quote = Pricing::quote( (int) $tour['price'], $guests );
		if ( ! $quote['ok'] ) {
			return $fail( (string) $quote['error'] );
		}

		try {
			$booking = BookingRepository::create(
				array(
					'tour_id'        => (int) $tour['id'],
					'user_id'        => $userId,
					'guests'         => $guests,
					'unit_price'     => (int) $quote['unit_price'],
					'total_price'    => (int) $quote['total'],
					'travel_date'    => $travelDate,
					'customer_name'  => (string) $clean['customer_name'],
					'customer_email' => (string) $clean['customer_email'],
					'customer_phone' => (string) $clean['customer_phone'],
					'notes'          => (string) ( $clean['notes'] ?? '' ),
				)
			);
		} catch ( Throwable $error ) {
			error_log( 'Booking insert failed: ' . $error->getMessage() );

			return $fail( 'The booking could not be stored. Please try again.' );
		}

		self::clear();

		return array( 'ok' => true, 'error' => '', 'reference' => $booking['reference'], 'id' => $booking['id'] );
	}

	/**
	 * Called by login.php and register.php: if a validated request was waiting,
	 * finish it now and return its reference so the page can say so.
	 */
	public static function resumeAfterAuth( int $userId ): ?string {
		$pending = self::stashed();
		if ( null === $pending ) {
			return null;
		}

		$result = self::create( $pending, $userId );
		self::clear();

		if ( $result['ok'] ) {
			return $result['reference'];
		}

		flash( 'danger', $result['error'] );

		return null;
	}
}
