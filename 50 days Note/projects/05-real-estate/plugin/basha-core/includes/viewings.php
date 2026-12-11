<?php
/**
 * Viewing requests.
 *
 * Stored as posts of type basha_viewing (private, no admin UI for creating them)
 * instead of a custom table: a viewing request is a short note with a date, and
 * the posts table already does notes with dates. Project 04 needed a table
 * because a booked slot needed a UNIQUE key.
 *
 * @package Basha_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The form on a single property. */
function basha_core_shortcode_viewing_form( $atts ): string {
	$atts = shortcode_atts(
		array( 'title' => __( 'Book a viewing', 'basha-core' ) ),
		$atts,
		'basha_viewing_form'
	);

	$property_id = get_the_ID();
	$property    = get_post( $property_id );

	if ( ! $property || 'basha_property' !== $property->post_type ) {
		return '';
	}

	// phpcs:disable WordPress.Security.NonceVerification -- display state only.
	$status = isset( $_GET['basha_viewing'] ) ? sanitize_key( wp_unslash( $_GET['basha_viewing'] ) ) : '';
	$errors = isset( $_GET['basha_errors'] ) ? sanitize_key( wp_unslash( $_GET['basha_errors'] ) ) : '';
	// phpcs:enable

	$messages = array(
		'fields' => __( 'Please check the name, number and date.', 'basha-core' ),
		'nonce'  => __( 'That form had expired. Please try again.', 'basha-core' ),
		'closed' => __( 'Viewing requests are switched off for this property.', 'basha-core' ),
		'db'     => __( 'We could not save that. Please phone the demo office.', 'basha-core' ),
	);

	ob_start();
	?>
	<section class="viewing" id="viewing">
		<?php if ( 'sent' === $status ) : ?>
			<div class="alert alert--ok" role="status">
				<p class="alert__title"><?php esc_html_e( 'Viewing requested', 'basha-core' ); ?></p>
				<p><?php esc_html_e( 'The demo office would call you to fix a time. Nothing has been emailed — this is a course project.', 'basha-core' ); ?></p>
			</div>
		<?php elseif ( 'error' === $status && isset( $messages[ $errors ] ) ) : ?>
			<div class="alert alert--bad" role="alert">
				<p><?php echo esc_html( $messages[ $errors ] ); ?></p>
			</div>
		<?php endif; ?>

		<h2 class="viewing__title"><?php echo esc_html( $atts['title'] ); ?></h2>
		<p class="viewing__intro">
			<?php
			printf(
				/* translators: %s: property title. */
				esc_html__( 'Ask to see %s. Pick a weekday; the office confirms by phone.', 'basha-core' ),
				'<strong>' . esc_html( get_the_title( $property ) ) . '</strong>'
			);
			?>
		</p>

		<form class="form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate>
			<input type="hidden" name="action" value="basha_viewing">
			<input type="hidden" name="property_id" value="<?php echo esc_attr( (string) $property_id ); ?>">
			<?php wp_nonce_field( 'basha_viewing', 'basha_viewing_nonce' ); ?>

			<p class="bait" aria-hidden="true">
				<label for="basha_fax"><?php esc_html_e( 'Fax', 'basha-core' ); ?></label>
				<input type="text" id="basha_fax" name="basha_fax" tabindex="-1" autocomplete="off">
			</p>

			<div class="form__row">
				<p class="field">
					<label for="basha_name"><?php esc_html_e( 'Your name', 'basha-core' ); ?> <span class="req" aria-hidden="true">*</span></label>
					<input type="text" id="basha_name" name="name" required maxlength="80" autocomplete="name">
				</p>

				<p class="field">
					<label for="basha_phone"><?php esc_html_e( 'Mobile number', 'basha-core' ); ?> <span class="req" aria-hidden="true">*</span></label>
					<input type="tel" id="basha_phone" name="phone" required inputmode="numeric" maxlength="15" placeholder="01XXXXXXXXX" autocomplete="tel">
				</p>
			</div>

			<div class="form__row">
				<p class="field">
					<label for="basha_date"><?php esc_html_e( 'Preferred date', 'basha-core' ); ?> <span class="req" aria-hidden="true">*</span></label>
					<input type="date" id="basha_date" name="visit_date" required
						min="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>"
						max="<?php echo esc_attr( wp_date( 'Y-m-d', time() + ( 21 * DAY_IN_SECONDS ) ) ); ?>">
				</p>

				<p class="field">
					<label for="basha_slot"><?php esc_html_e( 'Time of day', 'basha-core' ); ?></label>
					<select name="slot" id="basha_slot">
						<option value="morning"><?php esc_html_e( 'Morning (10 am – 12 pm)', 'basha-core' ); ?></option>
						<option value="afternoon"><?php esc_html_e( 'Afternoon (2 pm – 5 pm)', 'basha-core' ); ?></option>
						<option value="evening"><?php esc_html_e( 'Evening (5 pm – 7 pm)', 'basha-core' ); ?></option>
					</select>
				</p>
			</div>

			<p class="field">
				<label for="basha_note"><?php esc_html_e( 'Anything we should know? (optional)', 'basha-core' ); ?></label>
				<textarea name="note" id="basha_note" rows="3" maxlength="400"></textarea>
				<span class="hint"><?php esc_html_e( 'Please do not send ID numbers or documents through this form.', 'basha-core' ); ?></span>
			</p>

			<p class="form__actions">
				<button type="submit" class="btn btn--primary"><?php esc_html_e( 'Request a viewing', 'basha-core' ); ?></button>
				<span class="form__note"><?php esc_html_e( 'Demo site — no real viewing is arranged.', 'basha-core' ); ?></span>
			</p>
		</form>
	</section>
	<?php

	return (string) ob_get_clean();
}
add_shortcode( 'basha_viewing_form', 'basha_core_shortcode_viewing_form' );

/** Validate a submitted viewing request. */
function basha_core_validate_viewing( array $input ): array {
	$errors = array();

	$name  = isset( $input['name'] ) ? sanitize_text_field( wp_unslash( $input['name'] ) ) : '';
	$phone = isset( $input['phone'] ) ? sanitize_text_field( wp_unslash( $input['phone'] ) ) : '';
	$date  = isset( $input['visit_date'] ) ? sanitize_text_field( wp_unslash( $input['visit_date'] ) ) : '';
	$slot  = isset( $input['slot'] ) ? sanitize_key( wp_unslash( $input['slot'] ) ) : 'morning';
	$note  = isset( $input['note'] ) ? sanitize_textarea_field( wp_unslash( $input['note'] ) ) : '';
	$pid   = isset( $input['property_id'] ) ? absint( wp_unslash( $input['property_id'] ) ) : 0;

	if ( strlen( $name ) < 2 ) {
		$errors['name'] = __( 'Please give a name.', 'basha-core' );
	}

	// Raw value first: sanitize_text_field would turn "abc" into "abc" and pass.
	$digits = preg_replace( '/[^0-9]/', '', $phone );

	if ( strlen( (string) $digits ) < 10 || strlen( (string) $digits ) > 15 ) {
		$errors['phone'] = __( 'That does not look like a mobile number.', 'basha-core' );
	}

	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
		$errors['visit_date'] = __( 'Pick a date.', 'basha-core' );
	} else {
		$today = wp_date( 'Y-m-d' );
		$last  = wp_date( 'Y-m-d', time() + ( 21 * DAY_IN_SECONDS ) );

		if ( $date < $today || $date > $last ) {
			$errors['visit_date'] = __( 'Pick a date in the next three weeks.', 'basha-core' );
		}

		if ( '5' === wp_date( 'w', strtotime( $date ) ) ) {
			$errors['visit_date'] = __( 'The demo office is closed on Fridays.', 'basha-core' );
		}
	}

	if ( ! in_array( $slot, array( 'morning', 'afternoon', 'evening' ), true ) ) {
		$slot = 'morning';
	}

	$property = get_post( $pid );

	if ( ! $property || 'basha_property' !== $property->post_type || 'publish' !== $property->post_status ) {
		$errors['property'] = __( 'That property is no longer listed.', 'basha-core' );
	}

	return array(
		'clean'  => array(
			'property_id' => $pid,
			'name'        => $name,
			'phone'       => $phone,
			'visit_date'  => $date,
			'slot'        => $slot,
			'note'        => $note,
		),
		'errors' => $errors,
	);
}

/** admin-post handler. */
function basha_core_handle_viewing(): void {
	// phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it
	$referer  = wp_get_referer() ?: home_url( '/' );
	$referer  = remove_query_arg( array( 'basha_viewing', 'basha_errors' ), $referer );
	$property = isset( $_POST['property_id'] ) ? absint( wp_unslash( $_POST['property_id'] ) ) : 0;
	$back     = $property ? get_permalink( $property ) : $referer;
	$back     = $back ? $back : home_url( '/' );

	if ( ! empty( $_POST['basha_fax'] ) ) {
		wp_safe_redirect( add_query_arg( 'basha_viewing', 'sent', $back ) . '#viewing' );
		exit;
	}

	$nonce = isset( $_POST['basha_viewing_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['basha_viewing_nonce'] ) ) : '';

	if ( ! wp_verify_nonce( $nonce, 'basha_viewing' ) ) {
		wp_safe_redirect( add_query_arg( 'basha_viewing', 'error', $back ) . '#viewing' );
		exit;
	}

	$result = basha_core_validate_viewing( $_POST );

	if ( $result['errors'] ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'basha_viewing' => 'error',
					'basha_errors'  => 'fields',
				),
				$back
			) . '#viewing'
		);
		exit;
	}

	$clean = $result['clean'];
	$id    = wp_insert_post(
		array(
			'post_type'    => 'basha_viewing',
			'post_status'  => 'private',
			'post_title'   => sprintf(
				/* translators: 1: property title, 2: date. */
				__( '%1$s — %2$s', 'basha-core' ),
				get_the_title( $clean['property_id'] ),
				$clean['visit_date']
			),
			'post_content' => $clean['note'],
			'meta_input'   => array(
				'_basha_property_id'   => $clean['property_id'],
				'_basha_property_name' => get_the_title( $clean['property_id'] ),
				'_basha_name'          => $clean['name'],
				'_basha_phone'         => $clean['phone'],
				'_basha_visit_date'    => $clean['visit_date'],
				'_basha_slot'          => $clean['slot'],
				'_basha_handled'       => '0',
			),
		),
		true
	);

	if ( is_wp_error( $id ) || ! $id ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'basha_viewing' => 'error',
					'basha_errors'  => 'db',
				),
				$back
			) . '#viewing'
		);
		exit;
	}

	do_action( 'basha_core_viewing_created', $id, $clean );

	wp_safe_redirect( add_query_arg( 'basha_viewing', 'sent', $back ) . '#viewing' );
	exit;
}
add_action( 'admin_post_basha_viewing', 'basha_core_handle_viewing' );
add_action( 'admin_post_nopriv_basha_viewing', 'basha_core_handle_viewing' );

/** Requests for one property, newest first. */
function basha_core_viewings_for( int $property_id, int $limit = 5 ): array {
	return get_posts(
		array(
			'post_type'      => 'basha_viewing',
			'post_status'    => 'private',
			'posts_per_page' => $limit,
			'meta_key'       => '_basha_property_id', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => $property_id, // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
}
