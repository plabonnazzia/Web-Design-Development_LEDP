<?php
/**
 * Shortcodes: doctor cards, the department list, the booking form, and the
 * "find my appointment" lookup.
 *
 * The booking form is deliberately three fields deep (doctor → date → slot) and
 * re-renders the slot list from the *server* on submit. A JS-driven slot picker
 * would be nicer, and would also be wrong the moment two patients pick 09:30 —
 * so the server decides, every time.
 *
 * @package ShebaCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * [sheba_doctors department="medicine" count="6" columns="3"]
 */
function sheba_core_shortcode_doctors( $atts ): string {
	$atts = shortcode_atts(
		array(
			'department' => '',
			'count'      => '6',
			'columns'    => '3',
		),
		$atts,
		'sheba_doctors'
	);

	$args = array(
		'post_type'      => 'sheba_doctor',
		'posts_per_page' => max( 1, min( 24, absint( $atts['count'] ) ) ),
		'orderby'        => array(
			'menu_order' => 'ASC',
			'title'      => 'ASC',
		),
		'no_found_rows'  => true,
	);

	if ( '' !== $atts['department'] ) {
		$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array(
				'taxonomy' => 'sheba_department',
				'field'    => 'slug',
				'terms'    => array_map( 'sanitize_title', explode( ',', (string) $atts['department'] ) ),
			),
		);
	}

	$doctors = new WP_Query( $args );

	if ( ! $doctors->have_posts() ) {
		return '<p class="sheba-empty">' . esc_html__( 'Doctor profiles are being updated.', 'sheba-core' ) . '</p>';
	}

	$columns = in_array( (string) $atts['columns'], array( '2', '3' ), true ) ? (string) $atts['columns'] : '3';
	$labels  = sheba_core_weekdays();

	ob_start();
	echo '<div class="doctor-grid doctor-grid--cols-' . esc_attr( $columns ) . '">';

	foreach ( $doctors->posts as $doctor ) {
		$designation = (string) get_post_meta( $doctor->ID, '_sheba_designation', true );
		$fee         = (int) get_post_meta( $doctor->ID, '_sheba_fee', true );
		$days        = array_map(
			static fn( $d ) => mb_substr( $labels[ $d ], 0, 3 ),
			sheba_core_doctor_days( $doctor->ID )
		);
		$hours       = sheba_core_doctor_hours( $doctor->ID );
		$next        = sheba_core_next_free( $doctor->ID );
		$terms       = get_the_terms( $doctor, 'sheba_department' );

		echo '<article class="doctor-card">';

		if ( has_post_thumbnail( $doctor ) ) {
			printf(
				'<a class="doctor-card__photo" href="%s" tabindex="-1" aria-hidden="true">%s</a>',
				esc_url( get_permalink( $doctor ) ),
				get_the_post_thumbnail( $doctor, 'sheba-portrait', array( 'loading' => 'lazy' ) )
			);
		}

		echo '<div class="doctor-card__body">';

		if ( is_array( $terms ) && $terms ) {
			printf( '<p class="doctor-card__dept">%s</p>', esc_html( $terms[0]->name ) );
		}

		printf(
			'<h3 class="doctor-card__name"><a href="%s">%s</a></h3>',
			esc_url( get_permalink( $doctor ) ),
			esc_html( get_the_title( $doctor ) )
		);

		if ( '' !== $designation ) {
			printf( '<p class="doctor-card__title">%s</p>', esc_html( $designation ) );
		}

		printf(
			'<p class="doctor-card__meta">%s · %s</p>',
			esc_html( implode( ' ', $days ) ),
			esc_html( sheba_core_format_time( $hours['start'] ) . ' – ' . sheba_core_format_time( $hours['end'] ) )
		);

		if ( $fee > 0 ) {
			printf(
				'<p class="doctor-card__fee">%s</p>',
				esc_html(
					sprintf(
						/* translators: %s: fee in BDT. */
						__( 'Consultation ৳%s', 'sheba-core' ),
						number_format_i18n( $fee )
					)
				)
			);
		}

		// The line that only exists because slot logic lives in the plugin.
		if ( $next ) {
			printf(
				'<p class="doctor-card__next"><span class="dot" aria-hidden="true"></span>%s</p>',
				esc_html(
					sprintf(
						/* translators: 1: date, 2: time. */
						__( 'Next free: %1$s at %2$s', 'sheba-core' ),
						wp_date( 'j M', strtotime( $next['date'] ) ),
						sheba_core_format_time( $next['time'] )
					)
				)
			);
		} else {
			printf( '<p class="doctor-card__next">%s</p>', esc_html__( 'No free slots in the next two weeks', 'sheba-core' ) );
		}

		printf(
			'<p class="doctor-card__actions"><a class="btn btn--sm btn--primary" href="%s">%s</a></p>',
			esc_url( add_query_arg( 'doctor', $doctor->ID, home_url( '/#book' ) ) ),
			esc_html__( 'Book', 'sheba-core' )
		);

		echo '</div></article>';
	}

	echo '</div>';

	wp_reset_postdata();

	return (string) ob_get_clean();
}
add_shortcode( 'sheba_doctors', 'sheba_core_shortcode_doctors' );

/**
 * [sheba_departments]
 */
function sheba_core_shortcode_departments( $atts ): string {
	$atts = shortcode_atts( array( 'show_count' => 'yes' ), $atts, 'sheba_departments' );

	$terms = get_terms(
		array(
			'taxonomy'   => 'sheba_department',
			'hide_empty' => false,
		)
	);

	if ( is_wp_error( $terms ) || ! $terms ) {
		return '';
	}

	ob_start();
	echo '<ul class="dept-list">';

	foreach ( $terms as $term ) {
		printf(
			'<li class="dept-list__item"><a href="%1$s">%2$s</a>%3$s</li>',
			esc_url( (string) get_term_link( $term ) ),
			esc_html( $term->name ),
			'yes' === $atts['show_count']
				? ' <span class="dept-list__count">' . esc_html( number_format_i18n( $term->count ) ) . '</span>'
				: ''
		);
	}

	echo '</ul>';

	return (string) ob_get_clean();
}
add_shortcode( 'sheba_departments', 'sheba_core_shortcode_departments' );

/**
 * [sheba_booking title=""]
 *
 * Three steps in one form: doctor, date, slot. The slot list is generated for
 * whichever doctor/date arrive in the query string, so choosing a doctor and a
 * date gives a real, current list of free times.
 */
function sheba_core_shortcode_booking( $atts ): string {
	$atts = shortcode_atts(
		array( 'title' => __( 'Book an appointment', 'sheba-core' ) ),
		$atts,
		'sheba_booking'
	);

	// phpcs:disable WordPress.Security.NonceVerification -- display state only.
	$status    = isset( $_GET['sheba_status'] ) ? sanitize_key( wp_unslash( $_GET['sheba_status'] ) ) : '';
	$reference = isset( $_GET['sheba_ref'] ) ? sanitize_text_field( wp_unslash( $_GET['sheba_ref'] ) ) : '';
	$errors    = isset( $_GET['sheba_errors'] ) ? sanitize_key( wp_unslash( $_GET['sheba_errors'] ) ) : '';
	$doctor_q  = isset( $_GET['doctor'] ) ? absint( wp_unslash( $_GET['doctor'] ) ) : 0;
	$date_q    = isset( $_GET['sheba_date'] ) ? sanitize_text_field( wp_unslash( $_GET['sheba_date'] ) ) : '';
	// phpcs:enable

	$messages = array(
		'fields'     => __( 'Please check the highlighted fields.', 'sheba-core' ),
		'nonce'      => __( 'That form had expired. Please choose a slot again.', 'sheba-core' ),
		'slot_taken' => __( 'That slot was taken while you were filling the form. Please pick another.', 'sheba-core' ),
		'db'         => __( 'We could not save that. Please call the clinic instead.', 'sheba-core' ),
	);

	$doctors = get_posts(
		array(
			'post_type'      => 'sheba_doctor',
			'posts_per_page' => 50,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
		)
	);

	$today    = wp_date( 'Y-m-d' );
	$last_day = wp_date( 'Y-m-d', time() + ( sheba_core_max_days_ahead() * DAY_IN_SECONDS ) );
	$date     = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_q ) ? $date_q : $today;
	$slots    = $doctor_q ? sheba_core_slots( $doctor_q, $date ) : array();

	ob_start();
	?>
	<div class="booking" id="book">
		<?php if ( 'sent' === $status && '' !== $reference ) : ?>
			<div class="alert alert--ok" role="status">
				<p class="alert__title"><?php esc_html_e( 'Appointment requested', 'sheba-core' ); ?></p>
				<p>
					<?php esc_html_e( 'Your reference is', 'sheba-core' ); ?>
					<strong class="ref"><?php echo esc_html( $reference ); ?></strong>
				</p>
				<p class="alert__note">
					<?php esc_html_e( 'The clinic will phone you to confirm. Bring the reference number with you.', 'sheba-core' ); ?>
				</p>
			</div>
		<?php elseif ( 'error' === $status && isset( $messages[ $errors ] ) ) : ?>
			<div class="alert alert--bad" role="alert">
				<p><?php echo esc_html( $messages[ $errors ] ); ?></p>
			</div>
		<?php endif; ?>

		<?php if ( '' !== $atts['title'] ) : ?>
			<h2 class="booking__title"><?php echo esc_html( $atts['title'] ); ?></h2>
		<?php endif; ?>

		<?php if ( ! $doctors ) : ?>
			<p class="sheba-empty"><?php esc_html_e( 'No doctors are listed yet, so booking is closed.', 'sheba-core' ); ?></p>
		<?php else : ?>
			<form class="form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
				data-booking-form
				data-endpoint="<?php echo esc_url( admin_url( 'admin-ajax.php?action=sheba_slots' ) ); ?>" novalidate>
				<input type="hidden" name="action" value="sheba_booking">
				<?php wp_nonce_field( 'sheba_booking', 'sheba_booking_nonce' ); ?>

				<p class="bait" aria-hidden="true">
					<label for="sheba_website"><?php esc_html_e( 'Website', 'sheba-core' ); ?></label>
					<input type="text" id="sheba_website" name="sheba_website" tabindex="-1" autocomplete="off">
				</p>

				<div class="form__row">
					<p class="field">
						<label for="sheba_doctor"><?php esc_html_e( 'Doctor', 'sheba-core' ); ?> <span class="req" aria-hidden="true">*</span></label>
						<select id="sheba_doctor" name="doctor_id" required aria-required="true">
							<option value=""><?php esc_html_e( 'Choose a doctor', 'sheba-core' ); ?></option>
							<?php foreach ( $doctors as $doctor ) : ?>
								<option value="<?php echo esc_attr( (string) $doctor->ID ); ?>" <?php selected( $doctor_q, $doctor->ID ); ?>>
									<?php echo esc_html( get_the_title( $doctor ) ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</p>

					<p class="field">
						<label for="sheba_date"><?php esc_html_e( 'Date', 'sheba-core' ); ?> <span class="req" aria-hidden="true">*</span></label>
						<input type="date" id="sheba_date" name="appointment_date" required
							min="<?php echo esc_attr( $today ); ?>" max="<?php echo esc_attr( $last_day ); ?>"
							value="<?php echo esc_attr( $date ); ?>" aria-required="true">
					</p>
				</div>

				<fieldset class="slots">
					<legend><?php esc_html_e( 'Available times', 'sheba-core' ); ?></legend>

					<p class="slots__state" data-slot-state hidden></p>

					<div class="slots__list" data-slot-list>
					<?php if ( ! $doctor_q ) : ?>
						<p class="slots__hint"><?php esc_html_e( 'Choose a doctor to see the times they have free.', 'sheba-core' ); ?></p>
					<?php elseif ( ! $slots ) : ?>
						<p class="slots__hint">
							<?php esc_html_e( 'This doctor does not hold a clinic on that day. Try another date.', 'sheba-core' ); ?>
						</p>
					<?php else : ?>
						<div class="slots__grid">
							<?php foreach ( $slots as $slot ) : ?>
								<?php
								$id      = 'slot-' . str_replace( ':', '', $slot['time'] );
								$is_free = 'free' === $slot['state'];
								?>
								<div class="slot slot--<?php echo esc_attr( $slot['state'] ); ?>">
									<input type="radio" id="<?php echo esc_attr( $id ); ?>" name="appointment_time"
										value="<?php echo esc_attr( $slot['time'] ); ?>"
										<?php disabled( ! $is_free ); ?>
										<?php echo $is_free ? 'required' : ''; ?>>
									<label for="<?php echo esc_attr( $id ); ?>">
										<?php echo esc_html( sheba_core_format_time( $slot['time'] ) ); ?>
										<?php if ( 'booked' === $slot['state'] ) : ?>
											<span class="slot__note"><?php esc_html_e( 'booked', 'sheba-core' ); ?></span>
										<?php elseif ( 'past' === $slot['state'] ) : ?>
											<span class="slot__note"><?php esc_html_e( 'unavailable', 'sheba-core' ); ?></span>
										<?php endif; ?>
									</label>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
					</div>
				</fieldset>

				<div class="form__row">
					<p class="field">
						<label for="sheba_patient"><?php esc_html_e( 'Patient name', 'sheba-core' ); ?> <span class="req" aria-hidden="true">*</span></label>
						<input type="text" id="sheba_patient" name="patient_name" required autocomplete="name"
							maxlength="120" aria-required="true">
					</p>

					<p class="field">
						<label for="sheba_phone"><?php esc_html_e( 'Mobile number', 'sheba-core' ); ?> <span class="req" aria-hidden="true">*</span></label>
						<input type="tel" id="sheba_phone" name="phone" required inputmode="numeric"
							autocomplete="tel" maxlength="15" placeholder="01712345678" aria-required="true">
					</p>
				</div>

				<p class="field">
					<label for="sheba_email"><?php esc_html_e( 'Email (optional)', 'sheba-core' ); ?></label>
					<input type="email" id="sheba_email" name="email" maxlength="190" autocomplete="email">
				</p>

				<p class="field">
					<label for="sheba_reason"><?php esc_html_e( 'Reason for the visit (optional)', 'sheba-core' ); ?></label>
					<textarea id="sheba_reason" name="reason" rows="3" maxlength="500"
						aria-describedby="sheba_reason_hint"></textarea>
					<span class="hint" id="sheba_reason_hint"><?php esc_html_e( 'A sentence helps the doctor prepare. Please do not include test results or ID numbers.', 'sheba-core' ); ?></span>
				</p>

				<p class="form__actions">
					<button type="submit" class="btn btn--primary"><?php esc_html_e( 'Request appointment', 'sheba-core' ); ?></button>
					<span class="form__note"><?php esc_html_e( 'This is a demo clinic — no real appointment is made.', 'sheba-core' ); ?></span>
				</p>
			</form>
		<?php endif; ?>
	</div>
	<?php

	return (string) ob_get_clean();
}
add_shortcode( 'sheba_booking', 'sheba_core_shortcode_booking' );

/**
 * [sheba_lookup] — "find my appointment" by reference + phone.
 */
function sheba_core_shortcode_lookup( $atts ): string {
	$atts = shortcode_atts( array( 'title' => __( 'Find your appointment', 'sheba-core' ) ), $atts, 'sheba_lookup' );

	// phpcs:disable WordPress.Security.NonceVerification
	$reference = isset( $_GET['sheba_lookup_ref'] ) ? sanitize_text_field( wp_unslash( $_GET['sheba_lookup_ref'] ) ) : '';
	$phone     = isset( $_GET['sheba_lookup_phone'] ) ? sanitize_text_field( wp_unslash( $_GET['sheba_lookup_phone'] ) ) : '';
	$notfound  = isset( $_GET['sheba_lookup'] ) && 'notfound' === $_GET['sheba_lookup'];
	// phpcs:enable

	$found = ( '' !== $reference && '' !== $phone ) ? sheba_core_find( $reference, $phone ) : null;

	// Filled in both fields but nothing matched: say so. Without this the form
	// just redraws itself and the patient cannot tell whether it worked.
	if ( ! $found && '' !== $reference && '' !== $phone ) {
		$notfound = true;
	}

	$statuses = sheba_core_statuses();

	ob_start();
	?>
	<div class="lookup" id="lookup">
		<?php if ( '' !== $atts['title'] ) : ?>
			<h2 class="booking__title"><?php echo esc_html( $atts['title'] ); ?></h2>
		<?php endif; ?>

		<?php if ( $notfound ) : ?>
			<div class="alert alert--bad" role="alert">
				<p><?php esc_html_e( 'No appointment matches that reference and number. Check both and try again, or phone the clinic.', 'sheba-core' ); ?></p>
			</div>
		<?php endif; ?>

		<?php // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it ?>
		<form class="form form--inline" method="get" action="<?php echo esc_url( get_permalink() ?: home_url( '/' ) ); ?>#lookup">
			<p class="field">
				<label for="sheba_lookup_ref"><?php esc_html_e( 'Reference', 'sheba-core' ); ?></label>
				<input type="text" id="sheba_lookup_ref" name="sheba_lookup_ref" maxlength="20"
					placeholder="SHB-XXXXXX" value="<?php echo esc_attr( $reference ); ?>">
			</p>

			<p class="field">
				<label for="sheba_lookup_phone"><?php esc_html_e( 'Mobile number', 'sheba-core' ); ?></label>
				<input type="tel" id="sheba_lookup_phone" name="sheba_lookup_phone" inputmode="numeric"
					maxlength="15" value="<?php echo esc_attr( $phone ); ?>">
			</p>

			<p class="form__actions">
				<button type="submit" class="btn btn--primary btn--sm"><?php esc_html_e( 'Look up', 'sheba-core' ); ?></button>
			</p>
		</form>

		<?php if ( $found ) : ?>
			<div class="ticket">
				<p class="ticket__ref"><?php echo esc_html( $found->reference ); ?></p>
				<dl class="ticket__rows">
					<div><dt><?php esc_html_e( 'Patient', 'sheba-core' ); ?></dt><dd><?php echo esc_html( $found->patient_name ); ?></dd></div>
					<div><dt><?php esc_html_e( 'Doctor', 'sheba-core' ); ?></dt><dd><?php echo esc_html( $found->doctor_name ); ?></dd></div>
					<div><dt><?php esc_html_e( 'When', 'sheba-core' ); ?></dt>
						<dd>
							<time datetime="<?php echo esc_attr( $found->appointment_date . 'T' . $found->appointment_time ); ?>">
								<?php
								echo esc_html(
									wp_date( 'j M Y', strtotime( (string) $found->appointment_date ) ) . ', ' .
									sheba_core_format_time( (string) $found->appointment_time )
								);
								?>
							</time>
						</dd>
					</div>
					<div><dt><?php esc_html_e( 'Status', 'sheba-core' ); ?></dt>
						<dd>
							<span class="pill pill--<?php echo esc_attr( $found->status ); ?>">
								<?php echo esc_html( $statuses[ $found->status ] ?? $found->status ); ?>
							</span>
						</dd>
					</div>
				</dl>
			</div>
		<?php endif; ?>
	</div>
	<?php

	return (string) ob_get_clean();
}
add_shortcode( 'sheba_lookup', 'sheba_core_shortcode_lookup' );

/**
 * Handle the booking POST: honeypot → nonce → validate → insert.
 */
function sheba_core_handle_booking(): void {
	// phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it
	$redirect = wp_get_referer() ?: home_url( '/' );
	$redirect = remove_query_arg( array( 'sheba_status', 'sheba_ref', 'sheba_errors' ), $redirect );

	if ( ! empty( $_POST['sheba_website'] ) ) {
		wp_safe_redirect( add_query_arg( 'sheba_status', 'sent', $redirect ) . '#book' );
		exit;
	}

	$nonce = isset( $_POST['sheba_booking_nonce'] )
		? sanitize_text_field( wp_unslash( $_POST['sheba_booking_nonce'] ) )
		: '';

	if ( ! wp_verify_nonce( $nonce, 'sheba_booking' ) ) {
		wp_safe_redirect( add_query_arg( 'sheba_errors', 'nonce', $redirect ) . '#book' );
		exit;
	}

	$result = sheba_core_validate_booking( $_POST );

	if ( $result['errors'] ) {
		wp_safe_redirect(
			add_query_arg(
				'sheba_errors',
				$result['slot_taken'] ? 'slot_taken' : 'fields',
				$redirect
			) . '#book'
		);
		exit;
	}

	$insert = sheba_core_insert_booking( $result['clean'] );

	if ( ! $insert['ok'] ) {
		$code = 'slot_taken' === $insert['error'] ? 'slot_taken' : 'db';

		wp_safe_redirect( add_query_arg( 'sheba_errors', $code, $redirect ) . '#book' );
		exit;
	}

	/** Fires after an appointment is stored. Nothing is emailed by default. */
	do_action( 'sheba_core_booking_created', $insert['id'], $result['clean'] );

	wp_safe_redirect(
		add_query_arg(
			array(
				'sheba_status' => 'sent',
				'sheba_ref'    => $insert['reference'],
			),
			$redirect
		) . '#book'
	);
	exit;
}
add_action( 'admin_post_sheba_booking', 'sheba_core_handle_booking' );
add_action( 'admin_post_nopriv_sheba_booking', 'sheba_core_handle_booking' );

/**
 * JSON slot feed for the theme's progressive enhancement.
 *
 * GET admin-ajax.php?action=sheba_slots&doctor=12&date=2026-01-04
 *
 * Public by design: it exposes exactly what the booking form already prints —
 * which times are free for one doctor on one day. No patient data leaves here.
 */
function sheba_core_ajax_slots(): void {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query-string filter; every state change goes through admin-post.php with a nonce
	$doctor = isset( $_GET['doctor'] ) ? absint( wp_unslash( $_GET['doctor'] ) ) : 0;
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query-string filter; every state change goes through admin-post.php with a nonce
	$date = isset( $_GET['date'] ) ? sanitize_text_field( wp_unslash( $_GET['date'] ) ) : '';

	if ( ! $doctor || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
		wp_send_json(
			array(
				'slots'   => array(),
				'message' => __( 'Choose a doctor and a date first.', 'sheba-core' ),
			),
			400
		);
	}

	$today    = wp_date( 'Y-m-d' );
	$last_day = wp_date( 'Y-m-d', time() + ( sheba_core_max_days_ahead() * DAY_IN_SECONDS ) );

	if ( $date < $today || $date > $last_day ) {
		wp_send_json(
			array(
				'slots'   => array(),
				'message' => sprintf(
					/* translators: 1: first bookable date, 2: last bookable date. */
					__( 'Appointments can be booked between %1$s and %2$s.', 'sheba-core' ),
					$today,
					$last_day
				),
			)
		);
	}

	$slots  = sheba_core_slots( $doctor, $date );
	$output = array();

	foreach ( $slots as $slot ) {
		$output[] = array(
			'time'  => $slot['time'],
			'label' => sheba_core_format_time( $slot['time'] ),
			'taken' => 'free' !== $slot['state'],
			'state' => $slot['state'],
		);
	}

	wp_send_json(
		array(
			'doctor'  => $doctor,
			'date'    => $date,
			'slots'   => $output,
			'message' => $output ? '' : __( 'This doctor does not hold a clinic on that day. Try another date.', 'sheba-core' ),
		)
	);
}
add_action( 'wp_ajax_sheba_slots', 'sheba_core_ajax_slots' );
add_action( 'wp_ajax_nopriv_sheba_slots', 'sheba_core_ajax_slots' );
