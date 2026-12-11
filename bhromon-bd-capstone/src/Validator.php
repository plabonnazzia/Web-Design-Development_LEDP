<?php

/**
 * Rule-based validation, run on the server. The jQuery rules in app.js are a
 * courtesy that saves a round trip; this file is the one that decides.
 *
 *   $validator = Validator::make( $_POST, array(
 *       'name'  => 'required|min:2|max:120',
 *       'email' => 'required|email|max:190',
 *       'guests' => 'required|int|between:1,12',
 *   ) );
 *   if ( $validator->fails() ) { ... $validator->errors() ... }
 */

declare( strict_types=1 );

final class Validator {

	/** @var array<string,string> */
	private array $errors = array();

	/** @var array<string,mixed> */
	private array $validated = array();

	/**
	 * @param array<string,mixed> $input
	 * @param array<string,string> $rules
	 */
	private function __construct( private readonly array $input, private readonly array $rules ) {
		$this->run();
	}

	/**
	 * @param array<string,mixed> $input
	 * @param array<string,string> $rules
	 */
	public static function make( array $input, array $rules ): self {
		return new self( $input, $rules );
	}

	public function fails(): bool {
		return array() !== $this->errors;
	}

	public function passes(): bool {
		return array() === $this->errors;
	}

	/**
	 * @return array<string,string>
	 */
	public function errors(): array {
		return $this->errors;
	}

	public function error( string $field ): string {
		return $this->errors[ $field ] ?? '';
	}

	/**
	 * Only the fields that passed, trimmed.
	 *
	 * @return array<string,mixed>
	 */
	public function validated(): array {
		return $this->validated;
	}

	private function run(): void {
		foreach ( $this->rules as $field => $ruleString ) {
			$raw   = $this->input[ $field ] ?? null;
			$value = is_string( $raw ) ? trim( $raw ) : $raw;

			$rules = explode( '|', $ruleString );
			$label = self::label( $field );

			// `required` runs first and short-circuits the field: if something is
			// missing, "too short" is a confusing second complaint.
			if ( in_array( 'required', $rules, true ) ) {
				if ( self::isEmpty( $value ) ) {
					$this->errors[ $field ] = $label . ' is required.';
					continue;
				}
			} elseif ( self::isEmpty( $value ) ) {
				$this->validated[ $field ] = '' === $value || null === $value ? null : $value;
				continue;
			}

			foreach ( $rules as $rule ) {
				if ( 'required' === $rule ) {
					continue;
				}

				$error = $this->apply( $rule, $field, $label, $value );
				if ( null !== $error ) {
					$this->errors[ $field ] = $error;
					break;
				}
			}

			if ( ! isset( $this->errors[ $field ] ) ) {
				$this->validated[ $field ] = $value;
			}
		}
	}

	private function apply( string $rule, string $field, string $label, mixed $value ): ?string {
		$name = $rule;
		$arg  = '';
		if ( str_contains( $rule, ':' ) ) {
			list( $name, $arg ) = explode( ':', $rule, 2 );
		}

		switch ( $name ) {
			case 'email':
				return filter_var( (string) $value, FILTER_VALIDATE_EMAIL ) ? null : $label . ' must be a valid email address.';

			case 'int':
				return preg_match( '/^-?\d+$/', (string) $value ) ? null : $label . ' must be a whole number.';

			case 'numeric':
				return is_numeric( (string) $value ) ? null : $label . ' must be a number.';

			// min/max are about length, always, so the rule means the same thing
			// whatever the field holds. Numbers get gte/lte (see below).
			case 'min':
				$min    = (int) $arg;
				$length = mb_strlen( trim( (string) $value ) );

				return $length >= $min ? null : $label . ' must be at least ' . $min . ' characters.';

			case 'max':
				$max    = (int) $arg;
				$length = mb_strlen( trim( (string) $value ) );

				return $length <= $max ? null : $label . ' must be at most ' . $max . ' characters.';

			case 'gte':
			case 'lte':
				if ( ! is_numeric( (string) $value ) ) {
					return $label . ' must be a number.';
				}
				$bound = (float) $arg;
				$number = (float) $value;
				if ( 'gte' === $name && $number < $bound ) {
					return $label . ' must be at least ' . $arg . '.';
				}
				if ( 'lte' === $name && $number > $bound ) {
					return $label . ' must be at most ' . $arg . '.';
				}

				return null;

			case 'between':
				$bounds = array_map( 'intval', explode( ',', $arg ) );
				$low    = $bounds[0] ?? 0;
				$high   = $bounds[1] ?? 0;
				if ( ! preg_match( '/^-?\d+$/', (string) $value ) ) {
					return $label . ' must be a whole number between ' . $low . ' and ' . $high . '.';
				}
				$number = (int) $value;

				return ( $number >= $low && $number <= $high ) ? null : $label . ' must be between ' . $low . ' and ' . $high . '.';

			case 'in':
				$allowed = explode( ',', $arg );

				return in_array( (string) $value, $allowed, true ) ? null : $label . ' is not one of the allowed values.';

			case 'date':
				$parsed = self::parseDate( (string) $value );

				return null !== $parsed ? null : $label . ' must be a date.';

			case 'date_after':
				$parsed = self::parseDate( (string) $value );
				if ( null === $parsed ) {
					return $label . ' must be a date.';
				}
				$floor = self::parseDate( $arg ) ?? strtotime( 'today' );

				return $parsed >= (int) $floor ? null : $label . ' cannot be in the past.';

			case 'date_before':
				$parsed = self::parseDate( (string) $value );
				if ( null === $parsed ) {
					return $label . ' must be a date.';
				}
				$ceiling = self::parseDate( $arg ) ?? strtotime( 'today' );

				return $parsed <= (int) $ceiling ? null : $label . ' must not be in the future.';

			case 'phone':
				// Bangladeshi mobile numbers: 01 followed by 9 digits, with optional
				// +880 and separators. Deliberately permissive on formatting,
				// strict on digits.
				$digits = preg_replace( '/[\s\-()]/', '', (string) $value ) ?? '';
				$digits = preg_replace( '/^\+?880/', '0', $digits ) ?? '';

				return preg_match( '/^01[3-9]\d{8}$/', $digits ) ? null : $label . ' must be a Bangladeshi mobile number, e.g. 01712345678.';

			case 'phone_optional':
				return null;

			case 'slug':
				return preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', (string) $value ) ? null : $label . ' may only contain lowercase letters, numbers and single hyphens.';

			case 'password':
				$password = (string) $value;
				if ( mb_strlen( $password ) < 8 ) {
					return $label . ' must be at least 8 characters.';
				}
				if ( ! preg_match( '/[A-Za-z]/', $password ) || ! preg_match( '/\d/', $password ) ) {
					return $label . ' must contain at least one letter and one number.';
				}

				return null;

			case 'same':
				return ( (string) $value === (string) ( $this->input[ $arg ] ?? '' ) ) ? null : $label . ' does not match.';

			case 'no_html':
				return ( (string) $value === strip_tags( (string) $value ) ) ? null : $label . ' cannot contain HTML.';

			case 'true':
				return in_array( (string) $value, array( '1', 'true', 'on', 'yes' ), true ) ? null : $label . ' must be accepted.';

			default:
				// An unknown rule is a bug in the caller, not in the input: fail loudly
				// in development rather than silently accepting the field.
				return 'Unknown validation rule "' . $name . '".';
		}
	}

	private static function isEmpty( mixed $value ): bool {
		return null === $value || ( is_string( $value ) && '' === trim( $value ) );
	}

	private static function parseDate( string $value ): ?int {
		$value = trim( $value );
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
			return null;
		}
		$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $value );
		if ( false === $date || $date->format( 'Y-m-d' ) !== $value ) {
			return null;
		}

		return $date->getTimestamp();
	}

	/**
	 * "travel_date" → "Travel date", for messages a person can read.
	 */
	private static function label( string $field ): string {
		return ucfirst( str_replace( '_', ' ', $field ) );
	}
}
