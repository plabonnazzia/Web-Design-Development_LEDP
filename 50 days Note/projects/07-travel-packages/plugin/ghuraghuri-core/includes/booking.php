<?php
/**
 * The quote form and the booking handler.
 *
 * Two paths, and they are deliberately not the same shape:
 *
 *   [ghuraghuri_quote]  a GET form. Choosing travellers and a date is a search,
 *                       not a change: the result lives in the URL, so a quote
 *                       can be pasted into a message to a friend.
 *   [ghuraghuri_book]   a POST to admin-post.php with a nonce, a honeypot and a
 *                       fingerprint of the numbers the visitor was shown. The
 *                       handler recomputes the quote from the package and
 *                       refuses if the recomputed answer disagrees with the
 *                       fingerprint — the browser never gets to say what the
 *                       total is.
 *
 * Booking also takes the seats off the chosen departure, because a calendar that
 * keeps offering seats that have been sold is a lie. It is not transaction-safe:
 * two simultaneous bookings can both pass the check. The README says so, and
 * project 04 is where that problem is solved properly with a UNIQUE index.
 *
 * @package Ghuraghuri_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** What the form and the handler normalise input into. */
function ghuraghuri_selection( array $input ): array {
	$extras = array();

	if ( isset( $input['extras'] ) ) {
		$raw = is_array( $input['extras'] ) ? $input['extras'] : array( $input['extras'] );

		foreach ( $raw as $item ) {
			$key = sanitize_key( (string) $item );

			if ( '' !== $key && isset( ghuraghuri_extras_catalog()[ $key ] ) ) {
				$extras[] = $key;
			}
		}
	}

	sort( $extras );

	return array(
		'package_id' => isset( $input['package_id'] ) ? absint( $input['package_id'] ) : 0,
		'date'       => isset( $input['date'] ) ? sanitize_text_field( (string) $input['date'] ) : '',
		'adults'     => isset( $input['adults'] ) ? absint( $input['adults'] ) : 0,
		'children'   => isset( $input['children'] ) ? absint( $input['children'] ) : 0,
		'infants'    => isset( $input['infants'] ) ? absint( $input['infants'] ) : 0,
		'singles'    => isset( $input['singles'] ) ? absint( $input['singles'] ) : 0,
		'extras'     => array_values( array_unique( $extras ) ),
	);
}

/** A fingerprint of the selection *and* the numbers it produced. */
function ghuraghuri_quote_token( array $selection, array $quote ): string {
	$payload = wp_json_encode(
		array(
			$selection,
			(int) $quote['subtotal'],
			(int) $quote['deposit'],
			(string) $quote['date'],
		)
	);

	return substr( wp_hash( (string) $payload ), 0, 20 );
}

/** [ghuraghuri_quote] — the GET form plus, when asked, the answer. */
function ghuraghuri_shortcode_quote( $atts ): string {
	$atts = shortcode_atts(
		array( 'title' => __( 'Price this trip', 'ghuraghuri-core' ) ),
		$atts,
		'ghuraghuri_quote'
	);

	$package_id = (int) get_the_ID();

	if ( ! $package_id || 'ghuraghuri_package' !== get_post_type( $package_id ) ) {
		return '';
	}

	$departures = ghuraghuri_get_departures( $package_id );

	if ( ! $departures ) {
		return '<p class="tour-quote__empty">' . esc_html__( 'No departure dates are open yet. Call the office and we will find one.', 'ghuraghuri-core' ) . '</p>';
	}

	// A departure with no seats left is still on the calendar, but it is not
	// something you can pick. The seats guard in ghuraghuri_quote() stays for the
	// real race: seats sell out between the page loading and the form arriving.
	$open = array_values( array_filter( $departures, static fn( $row ) => (int) $row['seats'] > 0 ) );

	if ( ! $open ) {
		return '<p class="tour-quote__empty">' . esc_html__( 'Every date is full. The next calendar is published on the first of the month.', 'ghuraghuri-core' ) . '</p>';
	}

	// phpcs:disable WordPress.Security.NonceVerification -- read-only.
	$requested = isset( $_GET['date'] ) && '' !== $_GET['date'];
	$selection = ghuraghuri_selection(
		array(
			'package_id' => $package_id,
			'date'       => isset( $_GET['date'] ) ? sanitize_text_field( wp_unslash( $_GET['date'] ) ) : $open[0]['date'],
			'adults'     => isset( $_GET['adults'] ) ? absint( wp_unslash( $_GET['adults'] ) ) : 2,
			'children'   => isset( $_GET['children'] ) ? absint( wp_unslash( $_GET['children'] ) ) : 0,
			'infants'    => isset( $_GET['infants'] ) ? absint( wp_unslash( $_GET['infants'] ) ) : 0,
			'singles'    => isset( $_GET['singles'] ) ? absint( wp_unslash( $_GET['singles'] ) ) : 0,
			'extras'     => isset( $_GET['extras'] ) ? (array) wp_unslash( $_GET['extras'] ) : array(),
		)
	);
	// phpcs:enable

	$quote             = ghuraghuri_quote( $selection );
	$min               = (int) ghuraghuri_fact( $package_id, 'min_group' );
	$max               = (int) ghuraghuri_fact( $package_id, 'max_group' );
	$extras            = ghuraghuri_extras_catalog();
	$single_supplement = (int) ghuraghuri_fact( $package_id, 'single_supplement' );

	ob_start();
	?>
	<section class="tour-quote" id="quote">
		<?php echo ghuraghuri_render_flash(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>

		<h2 class="tour-quote__title"><?php echo esc_html( $atts['title'] ); ?></h2>

		<form class="tour-quote__form" method="get" action="<?php echo esc_url( get_permalink( $package_id ) ); ?>#quote">
			<input type="hidden" name="package_id" value="<?php echo esc_attr( (string) $package_id ); ?>">

			<div class="tour-quote__grid">
				<p class="field">
					<label for="gh_date"><?php esc_html_e( 'Departure', 'ghuraghuri-core' ); ?></label>
					<select id="gh_date" name="date">
						<?php foreach ( $open as $row ) : ?>
							<option value="<?php echo esc_attr( $row['date'] ); ?>" <?php selected( $selection['date'], $row['date'] ); ?>>
								<?php
								echo esc_html(
									sprintf(
										/* translators: 1: date, 2: seats left. */
										__( '%1$s — %2$d seats', 'ghuraghuri-core' ),
										ghuraghuri_date( $row['date'] ),
										(int) $row['seats']
									)
								);
								?>
							</option>
						<?php endforeach; ?>
					</select>
				</p>

				<p class="field">
					<label for="gh_adults"><?php esc_html_e( 'Adults', 'ghuraghuri-core' ); ?></label>
					<input type="number" id="gh_adults" name="adults" min="1" max="<?php echo esc_attr( (string) $max ); ?>" value="<?php echo esc_attr( (string) max( 1, $selection['adults'] ) ); ?>">
				</p>

				<p class="field">
					<label for="gh_children"><?php esc_html_e( 'Children (3–11)', 'ghuraghuri-core' ); ?></label>
					<input type="number" id="gh_children" name="children" min="0" max="10" value="<?php echo esc_attr( (string) $selection['children'] ); ?>">
				</p>

				<p class="field">
					<label for="gh_infants"><?php esc_html_e( 'Infants (under 3)', 'ghuraghuri-core' ); ?></label>
					<input type="number" id="gh_infants" name="infants" min="0" max="4" value="<?php echo esc_attr( (string) $selection['infants'] ); ?>">
				</p>
			</div>

			<fieldset class="tour-quote__extras">
				<legend><?php esc_html_e( 'Extras', 'ghuraghuri-core' ); ?></legend>

				<?php foreach ( $extras as $key => $extra ) : ?>
					<?php
					$amount = 'single' === $key ? $single_supplement : (int) $extra['amount'];
					?>
					<label class="check">
						<input type="checkbox" name="extras[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, $selection['extras'], true ) ); ?>>
						<span><?php echo esc_html( $extra['label'] ); ?> <em><?php echo esc_html( ghuraghuri_money( $amount ) ); ?></em></span>
					</label>
				<?php endforeach; ?>

				<p class="field field--inline">
					<label for="gh_singles"><?php esc_html_e( 'Single rooms', 'ghuraghuri-core' ); ?></label>
					<input type="number" id="gh_singles" name="singles" min="0" max="10" value="<?php echo esc_attr( (string) $selection['singles'] ); ?>">
				</p>
			</fieldset>

			<p class="tour-quote__actions">
				<button type="submit" class="btn btn--primary"><?php esc_html_e( 'Update quote', 'ghuraghuri-core' ); ?></button>
				<span class="tour-quote__hint">
					<?php
					printf(
						/* translators: %d: minimum travellers. */
						esc_html__( 'Runs with %1$d–%2$s travellers.', 'ghuraghuri-core' ),
						esc_html( (string) $min ),
						esc_html( (string) $max )
					);
					?>
				</span>
				<span class="tour-quote__live" data-quote-live hidden></span>
			</p>
		</form>

		<?php if ( $requested ) : ?>
			<?php echo ghuraghuri_render_quote( $quote, $package_id ); // phpcs:ignore WordPress.Security.EscapeOutput -- built and escaped in the function. ?>
		<?php else : ?>
			<p class="tour-quote__starting">
				<?php
				printf(
					/* translators: 1: price, 2: date. */
					esc_html__( 'From %1$s per adult on %2$s.', 'ghuraghuri-core' ),
					esc_html( ghuraghuri_money( ghuraghuri_from_price( $package_id ) ) ),
					esc_html( ghuraghuri_date( $open[0]['date'] ) )
				);
				?>
			</p>
		<?php endif; ?>
	</section>
	<?php

	return (string) ob_get_clean();
}
add_shortcode( 'ghuraghuri_quote', 'ghuraghuri_shortcode_quote' );

/**
 * The breakdown table, escaped once, used by both the form and the REST-free
 * confirmation page.
 */
function ghuraghuri_render_quote( array $quote, int $package_id ): string {
	if ( ! $quote['ok'] ) {
		ob_start();
		?>
		<div class="alert alert--bad" role="alert">
			<p class="alert__title"><?php esc_html_e( 'That combination does not work', 'ghuraghuri-core' ); ?></p>
			<ul>
				<?php foreach ( $quote['errors'] as $code => $message ) : ?>
					<li><?php echo esc_html( $message ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php

		return (string) ob_get_clean();
	}

	// The fingerprint has to be built the same way the handler will build it,
	// from a normalised selection, or every booking would look tampered with.
	$token = ghuraghuri_quote_token(
		ghuraghuri_selection(
			array(
				'package_id' => $package_id,
				'date'       => $quote['date'],
				'adults'     => $quote['adults'],
				'children'   => $quote['children'],
				'infants'    => $quote['infants'],
				'singles'    => $quote['singles'],
				'extras'     => array_map( static fn( $e ) => $e['key'], $quote['extras'] ),
			)
		),
		$quote
	);

	ob_start();
	?>
	<div class="quote-card" id="your-quote">
		<h3 class="quote-card__title"><?php esc_html_e( 'Your quote', 'ghuraghuri-core' ); ?></h3>

		<p class="quote-card__season"><?php echo esc_html( $quote['season']['label'] ); ?></p>

		<dl class="quote-card__lines">
			<div>
				<dt>
					<?php
					printf(
						/* translators: %s: number of adults. */
						esc_html__( '%s × adult', 'ghuraghuri-core' ),
						esc_html( (string) $quote['adults'] )
					);
					?>
				</dt>
				<dd><?php echo esc_html( ghuraghuri_money( $quote['unit'] ) ); ?> <span class="muted"><?php esc_html_e( 'each', 'ghuraghuri-core' ); ?></span></dd>
			</div>

			<?php if ( $quote['children'] > 0 ) : ?>
				<div>
					<dt>
						<?php
						printf(
							/* translators: %s: number of children. */
							esc_html__( '%s × child', 'ghuraghuri-core' ),
							esc_html( (string) $quote['children'] )
						);
						?>
					</dt>
					<dd><?php echo esc_html( ghuraghuri_money( $quote['child_unit'] ) ); ?> <span class="muted"><?php esc_html_e( 'each', 'ghuraghuri-core' ); ?></span></dd>
				</div>
			<?php endif; ?>

			<?php if ( $quote['infants'] > 0 ) : ?>
				<div>
					<dt>
						<?php
						printf(
							/* translators: %s: number of infants. */
							esc_html__( '%s × infant', 'ghuraghuri-core' ),
							esc_html( (string) $quote['infants'] )
						);
						?>
					</dt>
					<dd><?php esc_html_e( 'free', 'ghuraghuri-core' ); ?></dd>
				</div>
			<?php endif; ?>

			<?php if ( $quote['discount']['amount'] > 0 ) : ?>
				<div class="quote-card__line--credit">
					<dt><?php echo esc_html( $quote['discount']['label'] ); ?></dt>
					<dd>−<?php echo esc_html( ghuraghuri_money( $quote['discount']['amount'] ) ); ?></dd>
				</div>
			<?php endif; ?>

			<?php foreach ( $quote['extras'] as $extra ) : ?>
				<div>
					<dt><?php echo esc_html( $extra['label'] ); ?></dt>
					<dd><?php echo esc_html( ghuraghuri_money( $extra['amount'] ) ); ?></dd>
				</div>
			<?php endforeach; ?>

			<div class="quote-card__line--total">
				<dt><?php esc_html_e( 'Total', 'ghuraghuri-core' ); ?></dt>
				<dd><?php echo esc_html( ghuraghuri_money( $quote['subtotal'] ) ); ?></dd>
			</div>

			<div>
				<dt>
					<?php
					printf(
						/* translators: %d: deposit percentage. */
						esc_html__( 'Deposit (%d%%)', 'ghuraghuri-core' ),
						(int) $quote['deposit_pct']
					);
					?>
				</dt>
				<dd><?php echo esc_html( ghuraghuri_money( $quote['deposit'] ) ); ?></dd>
			</div>

			<div>
				<dt><?php esc_html_e( 'Balance', 'ghuraghuri-core' ); ?></dt>
				<dd><?php echo esc_html( ghuraghuri_money( $quote['balance'] ) ); ?></dd>
			</div>
		</dl>

		<p class="quote-card__seats">
			<?php
			printf(
				/* translators: %d: seats left. */
				esc_html( _n( '%d seat left on this date.', '%d seats left on this date.', (int) $quote['seats_left'], 'ghuraghuri-core' ) ),
				(int) $quote['seats_left']
			);
			?>
		</p>

		<?php echo ghuraghuri_render_booking_form( $quote, $token, $package_id ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</div>
	<?php

	return (string) ob_get_clean();
}

/** The POST form under a valid quote. */
function ghuraghuri_render_flash(): string {
	// phpcs:disable WordPress.Security.NonceVerification -- display state only.
	$booked = isset( $_GET['ghuraghuri_booked'] ) ? sanitize_text_field( wp_unslash( $_GET['ghuraghuri_booked'] ) ) : '';
	$error  = isset( $_GET['ghuraghuri_booking_error'] ) ? sanitize_key( wp_unslash( $_GET['ghuraghuri_booking_error'] ) ) : '';
	// phpcs:enable

	$messages = array(
		'fields' => __( 'Check your name, email and mobile number.', 'ghuraghuri-core' ),
		'nonce'  => __( 'The form had expired. Please quote again.', 'ghuraghuri-core' ),
		'stale'  => __( 'The price changed while this form was open. Please look at the new quote before booking.', 'ghuraghuri-core' ),
		'seats'  => __( 'There are not enough seats left on that date.', 'ghuraghuri-core' ),
		'db'     => __( 'We could not save that. Please call the office.', 'ghuraghuri-core' ),
		'quote'  => __( 'That quote is not valid any more.', 'ghuraghuri-core' ),
	);

	if ( '' !== $booked ) {
		return '<div class="alert alert--ok" role="status" id="booked"><p class="alert__title">'
			. esc_html__( 'Booking received', 'ghuraghuri-core' )
			. '</p><p>'
			. sprintf(
				/* translators: %s: booking reference. */
				esc_html__( 'Reference %s. Nothing is emailed in this demo — the booking sits in the admin queue as Pending until someone confirms it.', 'ghuraghuri-core' ),
				'<strong>' . esc_html( $booked ) . '</strong>'
			)
			. '</p></div>';
	}

	if ( '' !== $error && isset( $messages[ $error ] ) ) {
		return '<div class="alert alert--bad" role="alert"><p>' . esc_html( $messages[ $error ] ) . '</p></div>';
	}

	return '';
}

/** The POST form under a valid quote. */
function ghuraghuri_render_booking_form( array $quote, string $token, int $package_id ): string {

	ob_start();
	?>
	<form class="booking-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate>
		<input type="hidden" name="action" value="ghuraghuri_book">
		<input type="hidden" name="package_id" value="<?php echo esc_attr( (string) $package_id ); ?>">
		<input type="hidden" name="date" value="<?php echo esc_attr( $quote['date'] ); ?>">
		<input type="hidden" name="adults" value="<?php echo esc_attr( (string) $quote['adults'] ); ?>">
		<input type="hidden" name="children" value="<?php echo esc_attr( (string) $quote['children'] ); ?>">
		<input type="hidden" name="infants" value="<?php echo esc_attr( (string) $quote['infants'] ); ?>">
		<input type="hidden" name="singles" value="<?php echo esc_attr( (string) $quote['singles'] ); ?>">
		<input type="hidden" name="quote_token" value="<?php echo esc_attr( $token ); ?>">
		<?php foreach ( $quote['extras'] as $extra ) : ?>
			<input type="hidden" name="extras[]" value="<?php echo esc_attr( $extra['key'] ); ?>">
		<?php endforeach; ?>
		<?php wp_nonce_field( 'ghuraghuri_book', 'ghuraghuri_book_nonce' ); ?>

		<p class="bait" aria-hidden="true">
			<label for="gh_company_url"><?php esc_html_e( 'Company URL', 'ghuraghuri-core' ); ?></label>
			<input type="text" id="gh_company_url" name="ghuraghuri_url" tabindex="-1" autocomplete="off">
		</p>

		<h3 class="booking-form__title"><?php esc_html_e( 'Hold this booking', 'ghuraghuri-core' ); ?></h3>

		<div class="booking-form__grid">
			<p class="field">
				<label for="gh_name"><?php esc_html_e( 'Name', 'ghuraghuri-core' ); ?> <span class="req" aria-hidden="true">*</span></label>
				<input type="text" id="gh_name" name="name" required maxlength="90" autocomplete="name">
			</p>

			<p class="field">
				<label for="gh_email"><?php esc_html_e( 'Email', 'ghuraghuri-core' ); ?> <span class="req" aria-hidden="true">*</span></label>
				<input type="email" id="gh_email" name="email" required maxlength="190" autocomplete="email">
			</p>

			<p class="field">
				<label for="gh_phone"><?php esc_html_e( 'Mobile', 'ghuraghuri-core' ); ?> <span class="req" aria-hidden="true">*</span></label>
				<input type="tel" id="gh_phone" name="phone" required maxlength="15" placeholder="01XXXXXXXXX" autocomplete="tel">
			</p>
		</div>

		<p class="field">
			<label for="gh_note"><?php esc_html_e( 'Anything we should know?', 'ghuraghuri-core' ); ?></label>
			<textarea id="gh_note" name="note" rows="3" maxlength="600"></textarea>
		</p>

		<p class="booking-form__actions">
			<button type="submit" class="btn btn--primary"><?php esc_html_e( 'Request this booking', 'ghuraghuri-core' ); ?></button>
			<span class="form__note">
				<?php
				printf(
					/* translators: %s: deposit amount. */
					esc_html__( 'No card, no gateway. The demo asks for %s on confirmation and takes no money at all.', 'ghuraghuri-core' ),
					esc_html( ghuraghuri_money( $quote['deposit'] ) )
				);
				?>
			</span>
		</p>
	</form>
	<?php

	return (string) ob_get_clean();
}

/** Validate the person, not the money. */
function ghuraghuri_validate_booking( array $input ): array {
	$errors = array();

	$name  = isset( $input['name'] ) ? sanitize_text_field( wp_unslash( $input['name'] ) ) : '';
	$email = isset( $input['email'] ) ? sanitize_text_field( wp_unslash( $input['email'] ) ) : '';
	$phone = isset( $input['phone'] ) ? sanitize_text_field( wp_unslash( $input['phone'] ) ) : '';
	$note  = isset( $input['note'] ) ? sanitize_textarea_field( wp_unslash( $input['note'] ) ) : '';

	if ( mb_strlen( $name ) < 2 ) {
		$errors['name'] = __( 'Please give your name.', 'ghuraghuri-core' );
	}

	if ( ! is_email( $email ) ) {
		$errors['email'] = __( 'That email does not look right.', 'ghuraghuri-core' );
	}

	$digits = preg_replace( '/[^0-9]/', '', $phone );

	if ( strlen( (string) $digits ) < 10 || strlen( (string) $digits ) > 15 ) {
		$errors['phone'] = __( 'That does not look like a mobile number.', 'ghuraghuri-core' );
	}

	return array(
		'clean'  => array(
			'name'  => $name,
			'email' => sanitize_email( $email ),
			'phone' => $phone,
			'note'  => mb_substr( $note, 0, 600 ),
		),
		'errors' => $errors,
	);
}

/** A booking reference nobody will type twice: GH-7KQ2M4. */
function ghuraghuri_new_reference(): string {
	$alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
	$ref      = '';

	for ( $i = 0; $i < 6; $i++ ) {
		$ref .= $alphabet[ random_int( 0, strlen( $alphabet ) - 1 ) ];
	}

	return 'GH-' . $ref;
}

/** Take seats off a departure, if there are enough. */
function ghuraghuri_reserve_seats( int $package_id, string $date, int $travellers ): bool {
	$rows = ghuraghuri_get_departures( $package_id );

	foreach ( $rows as $index => $row ) {
		if ( $row['date'] !== $date ) {
			continue;
		}

		if ( (int) $row['seats'] < $travellers ) {
			return false;
		}

		$rows[ $index ]['seats'] = (int) $row['seats'] - $travellers;

		update_post_meta( $package_id, '_ghuraghuri_departures', ghuraghuri_departures_to_text( $rows ) );

		return true;
	}

	return false;
}

/** admin-post handler. */
function ghuraghuri_handle_booking(): void {
	$package_id = isset( $_POST['package_id'] ) ? absint( wp_unslash( $_POST['package_id'] ) ) : 0;
	// phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it
	$fallback = $package_id ? ( get_permalink( $package_id ) ?: home_url( '/' ) ) : home_url( '/' );
	$back     = remove_query_arg( array( 'ghuraghuri_booked', 'ghuraghuri_booking_error' ), $fallback );

	$fail = static function ( string $code ) use ( $back ) {
		wp_safe_redirect( add_query_arg( 'ghuraghuri_booking_error', $code, $back ) . '#your-quote' );
		exit;
	};

	if ( ! empty( $_POST['ghuraghuri_url'] ) ) {
		// Honeypot: look successful, store nothing, reserve nothing.
		wp_safe_redirect( add_query_arg( 'ghuraghuri_booked', ghuraghuri_new_reference(), $back ) . '#booked' );
		exit;
	}

	$nonce = isset( $_POST['ghuraghuri_book_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ghuraghuri_book_nonce'] ) ) : '';

	if ( ! wp_verify_nonce( $nonce, 'ghuraghuri_book' ) ) {
		$fail( 'nonce' );
	}

	$selection               = ghuraghuri_selection( $_POST );
	$selection['package_id'] = $package_id;

	$person = ghuraghuri_validate_booking( $_POST );

	if ( $person['errors'] ) {
		$fail( 'fields' );
	}

	$quote = ghuraghuri_quote( $selection );

	if ( ! $quote['ok'] ) {
		$fail( isset( $quote['errors']['seats'] ) ? 'seats' : 'quote' );
	}

	$posted_token = isset( $_POST['quote_token'] ) ? sanitize_text_field( wp_unslash( $_POST['quote_token'] ) ) : '';

	if ( ! hash_equals( ghuraghuri_quote_token( $selection, $quote ), $posted_token ) ) {
		$fail( 'stale' );
	}

	$clean = $person['clean'];

	$reference = ghuraghuri_new_reference();

	$booking_id = wp_insert_post(
		array(
			'post_type'    => 'ghuraghuri_booking',
			'post_status'  => 'pending',
			'post_title'   => sprintf(
				/* translators: 1: reference, 2: name, 3: tour title. */
				__( '%1$s — %2$s — %3$s', 'ghuraghuri-core' ),
				$reference,
				$clean['name'],
				get_the_title( $package_id )
			),
			'post_content' => $clean['note'],
			'meta_input'   => array(
				'_ghuraghuri_ref'        => $reference,
				'_ghuraghuri_package_id' => $package_id,
				'_ghuraghuri_package'    => get_the_title( $package_id ),
				'_ghuraghuri_date'       => $quote['date'],
				'_ghuraghuri_adults'     => $quote['adults'],
				'_ghuraghuri_children'   => $quote['children'],
				'_ghuraghuri_infants'    => $quote['infants'],
				'_ghuraghuri_extras'     => implode( ',', array_map( static fn( $e ) => $e['key'], $quote['extras'] ) ),
				'_ghuraghuri_unit'       => $quote['unit'],
				'_ghuraghuri_subtotal'   => $quote['subtotal'],
				'_ghuraghuri_deposit'    => $quote['deposit'],
				'_ghuraghuri_balance'    => $quote['balance'],
				'_ghuraghuri_season'     => $quote['season']['key'],
				'_ghuraghuri_name'       => $clean['name'],
				'_ghuraghuri_email'      => $clean['email'],
				'_ghuraghuri_phone'      => $clean['phone'],
			),
		),
		true
	);

	if ( is_wp_error( $booking_id ) || ! $booking_id ) {
		$fail( 'db' );
	}

	// Seats are taken only after the booking is stored, so a failed insert does
	// not silently eat a seat.
	$reserved = ghuraghuri_reserve_seats( $package_id, $quote['date'], $quote['travellers'] );

	if ( ! $reserved ) {
		// Someone got the last seats in between. The booking stays, flagged, so a
		// human can call the visitor back rather than losing the request.
		update_post_meta( $booking_id, '_ghuraghuri_seat_conflict', '1' );
	}

	do_action( 'ghuraghuri_booking_created', $booking_id, $quote, $clean );

	wp_safe_redirect( add_query_arg( 'ghuraghuri_booked', $reference, $back ) . '#booked' );
	exit;
}
add_action( 'admin_post_ghuraghuri_book', 'ghuraghuri_handle_booking' );
add_action( 'admin_post_nopriv_ghuraghuri_book', 'ghuraghuri_handle_booking' );
