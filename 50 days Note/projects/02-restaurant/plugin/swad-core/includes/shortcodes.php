<?php
/**
 * Shortcodes: the menu, the reservation form, the hours table and today's
 * specials.
 *
 * Every shortcode here follows the same three rules:
 *   - it declares its attributes with shortcode_atts() and documents defaults;
 *   - it never echoes; it returns a string (so it works in the block editor,
 *     in widgets and in a template call);
 *   - it escapes on output, at the point of output.
 *
 * @package SwadCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * [swad_menu section="" columns="1" show_price="yes"]
 *
 * Dishes grouped under their section heading, in menu order. This is the
 * centrepiece of the theme's menu page.
 */
function swad_core_shortcode_menu( $atts ): string {
	$atts = shortcode_atts(
		array(
			'section'    => '',
			'columns'    => '1',
			'show_price' => 'yes',
			'show_spice' => 'yes',
			'limit'      => '200',
		),
		$atts,
		'swad_menu'
	);

	$columns = in_array( (string) $atts['columns'], array( '1', '2' ), true ) ? (string) $atts['columns'] : '1';

	$tax_query = array();

	if ( '' !== $atts['section'] ) {
		$tax_query[] = array(
			'taxonomy' => 'swad_menu_section',
			'field'    => 'slug',
			'terms'    => array_map( 'sanitize_title', explode( ',', (string) $atts['section'] ) ),
		);
	}

	$dishes = new WP_Query(
		array(
			'post_type'      => 'swad_dish',
			'posts_per_page' => max( 1, min( 200, absint( $atts['limit'] ) ) ),
			'orderby'        => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
			'tax_query'      => $tax_query, // phpcs:ignore WordPress.DB.SlowDBQuery
			'no_found_rows'  => true,
		)
	);

	if ( ! $dishes->have_posts() ) {
		return '<p class="swad-empty">' . esc_html__( 'The menu is being updated. Please check back soon.', 'swad-core' ) . '</p>';
	}

	// Group by section so each heading is printed once, not per dish.
	$grouped = array();

	foreach ( $dishes->posts as $dish ) {
		$terms = get_the_terms( $dish, 'swad_menu_section' );
		$slug  = ( is_array( $terms ) && $terms ) ? $terms[0]->slug : 'other';
		$name  = ( is_array( $terms ) && $terms ) ? $terms[0]->name : __( 'More', 'swad-core' );

		$grouped[ $slug ]['name']     = $name;
		$grouped[ $slug ]['dishes'][] = $dish;
	}

	$show_price = 'yes' === $atts['show_price'];
	$show_spice = 'yes' === $atts['show_spice'];

	ob_start();
	?>
	<div class="swad-menu swad-menu--cols-<?php echo esc_attr( $columns ); ?>">
		<?php foreach ( $grouped as $slug => $group ) : ?>
			<section class="swad-menu__section" aria-labelledby="swad-sec-<?php echo esc_attr( $slug ); ?>">
				<h2 class="swad-menu__heading" id="swad-sec-<?php echo esc_attr( $slug ); ?>">
					<?php echo esc_html( $group['name'] ); ?>
				</h2>

				<ul class="swad-menu__list">
					<?php foreach ( $group['dishes'] as $dish ) : ?>
						<?php
						$price     = (float) get_post_meta( $dish->ID, '_swad_price', true );
						$spice     = (int) get_post_meta( $dish->ID, '_swad_spice', true );
						$available = get_post_meta( $dish->ID, '_swad_available', true );
						$sold_out  = '0' === (string) $available;
						$diet      = get_the_terms( $dish, 'swad_diet' );
						$veg       = false;

						if ( is_array( $diet ) ) {
							foreach ( $diet as $tag ) {
								if ( 'vegetarian' === $tag->slug ) {
									$veg = true;
								}
							}
						}
						?>
						<li class="swad-dish<?php echo $sold_out ? ' is-sold-out' : ''; ?>">
							<div class="swad-dish__head">
								<h3 class="swad-dish__name">
									<a href="<?php echo esc_url( get_permalink( $dish ) ); ?>"><?php echo esc_html( get_the_title( $dish ) ); ?></a>
								</h3>

								<?php if ( $show_price ) : ?>
									<span class="swad-dish__price">
										<?php
										echo $price > 0
											? esc_html( 'BDT ' . number_format_i18n( $price, 0 ) )
											: esc_html__( 'Market price', 'swad-core' );
										?>
									</span>
								<?php endif; ?>
							</div>

							<?php if ( has_excerpt( $dish ) ) : ?>
								<p class="swad-dish__desc"><?php echo esc_html( get_the_excerpt( $dish ) ); ?></p>
							<?php endif; ?>

							<p class="swad-dish__meta">
								<?php if ( $veg ) : ?>
									<span class="swad-badge swad-badge--veg"><?php esc_html_e( 'Vegetarian', 'swad-core' ); ?></span>
								<?php endif; ?>

								<?php if ( $show_spice && $spice > 0 ) : ?>
									<span class="swad-badge swad-badge--spice">
										<span aria-hidden="true"><?php echo esc_html( str_repeat( '·', $spice ) ); ?></span>
										<span class="screen-reader-text">
											<?php
											printf(
												/* translators: %s: spice level name. */
												esc_html__( 'Spice level: %s', 'swad-core' ),
												esc_html( swad_core_spice_levels()[ $spice ] )
											);
											?>
										</span>
									</span>
								<?php endif; ?>

								<?php if ( $sold_out ) : ?>
									<span class="swad-badge swad-badge--out"><?php esc_html_e( 'Sold out today', 'swad-core' ); ?></span>
								<?php endif; ?>
							</p>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endforeach; ?>
	</div>
	<?php

	wp_reset_postdata();

	return (string) ob_get_clean();
}
add_shortcode( 'swad_menu', 'swad_core_shortcode_menu' );

/**
 * [swad_special count="3"]
 * Dishes flagged "today's special", as cards.
 */
function swad_core_shortcode_special( $atts ): string {
	$atts = shortcode_atts(
		array( 'count' => '3' ),
		$atts,
		'swad_special'
	);

	$query = new WP_Query(
		array(
			'post_type'      => 'swad_dish',
			'posts_per_page' => max( 1, min( 12, absint( $atts['count'] ) ) ),
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'key'   => '_swad_special',
					'value' => '1',
				),
			),
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		)
	);

	if ( ! $query->have_posts() ) {
		return '';
	}

	ob_start();
	echo '<div class="swad-specials">';

	while ( $query->have_posts() ) {
		$query->the_post();

		$price = (float) get_post_meta( get_the_ID(), '_swad_price', true );
		?>
		<article class="swad-card swad-card--dish">
			<?php if ( has_post_thumbnail() ) : ?>
				<a class="swad-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
					<?php the_post_thumbnail( 'swad-card', array( 'loading' => 'lazy' ) ); ?>
				</a>
			<?php endif; ?>

			<div class="swad-card__body">
				<h3 class="swad-card__title">
					<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
				</h3>
				<p class="swad-card__text"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<p class="swad-card__price">
					<?php
					echo $price > 0
						? esc_html( 'BDT ' . number_format_i18n( $price, 0 ) )
						: esc_html__( 'Market price', 'swad-core' );
					?>
				</p>
			</div>
		</article>
		<?php
	}

	echo '</div>';

	wp_reset_postdata();

	return (string) ob_get_clean();
}
add_shortcode( 'swad_special', 'swad_core_shortcode_special' );

/**
 * [swad_hours compact="no"]
 * The week's hours with today highlighted, plus the live open/closed state.
 */
function swad_core_shortcode_hours( $atts ): string {
	$atts = shortcode_atts(
		array( 'compact' => 'no' ),
		$atts,
		'swad_hours'
	);

	$hours   = swad_core_hours();
	$today   = swad_core_today_index();
	$state   = swad_core_open_state();
	$compact = 'yes' === $atts['compact'];

	ob_start();
	?>
	<div class="swad-hours<?php echo $compact ? ' swad-hours--compact' : ''; ?>">
		<p class="swad-hours__state swad-hours__state--<?php echo esc_attr( $state['state'] ); ?>">
			<span class="swad-dot" aria-hidden="true"></span>
			<?php echo esc_html( $state['label'] ); ?>
		</p>

		<dl class="swad-hours__list">
			<?php foreach ( swad_core_week_order() as $day ) : ?>
				<div class="swad-hours__row<?php echo $day === $today ? ' is-today' : ''; ?>">
					<dt>
						<?php echo esc_html( wp_date( 'l', strtotime( 'sunday +' . $day . ' days' ) ) ); ?>
						<?php if ( $day === $today ) : ?>
							<span class="screen-reader-text"><?php esc_html_e( '(today)', 'swad-core' ); ?></span>
						<?php endif; ?>
					</dt>
					<dd><?php echo esc_html( swad_core_hours_row( $day ) ); ?></dd>
				</div>
			<?php endforeach; ?>
		</dl>
	</div>
	<?php

	return (string) ob_get_clean();
}
add_shortcode( 'swad_hours', 'swad_core_shortcode_hours' );

/**
 * [swad_reservation title=""]
 * The booking form. Posts to admin-post.php with a nonce; the handler is
 * swad_core_handle_reservation() below.
 */
function swad_core_shortcode_reservation( $atts ): string {
	$atts = shortcode_atts(
		array( 'title' => __( 'Book a table', 'swad-core' ) ),
		$atts,
		'swad_reservation'
	);

	$status = isset( $_GET['swad_booking'] ) ? sanitize_key( wp_unslash( $_GET['swad_booking'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$code   = isset( $_GET['swad_code'] ) ? sanitize_text_field( wp_unslash( $_GET['swad_code'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$errors = isset( $_GET['swad_errors'] ) ? sanitize_key( wp_unslash( $_GET['swad_errors'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

	// Errors are passed back as a code, not as values — no reflection of input.
	$messages = array(
		'fields'   => __( 'Please check the highlighted fields and try again.', 'swad-core' ),
		'nonce'    => __( 'That form had expired. Please try again.', 'swad-core' ),
		'capacity' => __( 'That slot filled up while you were filling the form. Please pick another time.', 'swad-core' ),
		'db'       => __( 'Something went wrong saving your booking. Please call us instead.', 'swad-core' ),
	);

	$today    = wp_date( 'Y-m-d' );
	$last_day = wp_date( 'Y-m-d', time() + ( swad_core_max_days_ahead() * DAY_IN_SECONDS ) );

	ob_start();
	?>
	<div class="swad-booking" id="book">
		<?php if ( 'sent' === $status && '' !== $code ) : ?>
			<div class="swad-alert swad-alert--success" role="status">
				<h3 class="swad-alert__title"><?php esc_html_e( 'Table requested', 'swad-core' ); ?></h3>
				<p>
					<?php esc_html_e( 'Your confirmation code is', 'swad-core' ); ?>
					<strong class="swad-code"><?php echo esc_html( $code ); ?></strong>
				</p>
				<p class="swad-alert__note">
					<?php esc_html_e( 'We phone every guest to confirm. Please keep the code handy in case you need to change anything.', 'swad-core' ); ?>
				</p>
			</div>
		<?php elseif ( 'error' === $status && isset( $messages[ $errors ] ) ) : ?>
			<div class="swad-alert swad-alert--error" role="alert">
				<p><?php echo esc_html( $messages[ $errors ] ); ?></p>
			</div>
		<?php endif; ?>

		<h2 class="swad-booking__title"><?php echo esc_html( $atts['title'] ); ?></h2>

		<form class="swad-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate>
			<input type="hidden" name="action" value="swad_reservation">
			<?php wp_nonce_field( 'swad_reservation', 'swad_reservation_nonce' ); ?>

			<?php // Honeypot: humans never see it, most bots fill it in. ?>
			<p class="swad-hp" aria-hidden="true">
				<label for="swad_website"><?php esc_html_e( 'Website', 'swad-core' ); ?></label>
				<input type="text" id="swad_website" name="swad_website" tabindex="-1" autocomplete="off">
			</p>

			<div class="swad-form__grid">
				<p class="swad-field">
					<label for="swad_guest_name"><?php esc_html_e( 'Your name', 'swad-core' ); ?> <span class="req" aria-hidden="true">*</span></label>
					<input type="text" id="swad_guest_name" name="guest_name" required
						autocomplete="name" maxlength="120" aria-required="true">
				</p>

				<p class="swad-field">
					<label for="swad_phone"><?php esc_html_e( 'Mobile number', 'swad-core' ); ?> <span class="req" aria-hidden="true">*</span></label>
					<input type="tel" id="swad_phone" name="phone" required inputmode="numeric"
						autocomplete="tel" maxlength="15" placeholder="01712345678" aria-required="true"
						aria-describedby="swad_phone_hint">
					<span class="swad-hint" id="swad_phone_hint"><?php esc_html_e( '11 digits, starting 01.', 'swad-core' ); ?></span>
				</p>

				<p class="swad-field">
					<label for="swad_email"><?php esc_html_e( 'Email (optional)', 'swad-core' ); ?></label>
					<input type="email" id="swad_email" name="email" autocomplete="email" maxlength="190">
				</p>

				<p class="swad-field">
					<label for="swad_party_size"><?php esc_html_e( 'How many guests?', 'swad-core' ); ?> <span class="req" aria-hidden="true">*</span></label>
					<select id="swad_party_size" name="party_size" required aria-required="true">
						<?php
						$swad_max = swad_core_max_party();

						for ( $i = 1; $i <= $swad_max; $i++ ) :
							?>
							<option value="<?php echo esc_attr( (string) $i ); ?>" <?php selected( 2, $i ); ?>>
								<?php
								printf(
									/* translators: %d: number of guests. */
									esc_html( _n( '%d guest', '%d guests', $i, 'swad-core' ) ),
									(int) $i
								);
								?>
							</option>
						<?php endfor; ?>
					</select>
				</p>

				<p class="swad-field">
					<label for="swad_booking_date"><?php esc_html_e( 'Date', 'swad-core' ); ?> <span class="req" aria-hidden="true">*</span></label>
					<input type="date" id="swad_booking_date" name="booking_date" required
						min="<?php echo esc_attr( $today ); ?>" max="<?php echo esc_attr( $last_day ); ?>"
						value="<?php echo esc_attr( $today ); ?>" aria-required="true">
				</p>

				<p class="swad-field">
					<label for="swad_booking_time"><?php esc_html_e( 'Time', 'swad-core' ); ?> <span class="req" aria-hidden="true">*</span></label>
					<select id="swad_booking_time" name="booking_time" required aria-required="true">
						<?php foreach ( swad_core_service_slots() as $slot ) : ?>
							<option value="<?php echo esc_attr( $slot ); ?>">
								<?php echo esc_html( swad_core_format_time( $slot ) ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<span class="swad-hint"><?php esc_html_e( 'Lunch 12:00–15:00, dinner 18:00–22:00.', 'swad-core' ); ?></span>
				</p>
			</div>

			<p class="swad-field">
				<label for="swad_notes"><?php esc_html_e( 'Anything we should know? (optional)', 'swad-core' ); ?></label>
				<textarea id="swad_notes" name="notes" rows="3" maxlength="500"
					aria-describedby="swad_notes_hint"></textarea>
				<span class="swad-hint" id="swad_notes_hint"><?php esc_html_e( 'Allergies, a birthday, a high chair — anything helps.', 'swad-core' ); ?></span>
			</p>

			<p class="swad-form__actions">
				<button type="submit" class="swad-btn swad-btn--primary">
					<?php esc_html_e( 'Request table', 'swad-core' ); ?>
				</button>
				<span class="swad-form__note">
					<?php esc_html_e( 'We confirm every booking by phone. This is a demo site — no real table is booked.', 'swad-core' ); ?>
				</span>
			</p>
		</form>
	</div>
	<?php

	return (string) ob_get_clean();
}
add_shortcode( 'swad_reservation', 'swad_core_shortcode_reservation' );

/**
 * Handle the booking POST.
 *
 * Order of checks matters: honeypot → nonce → validate → capacity → insert.
 * A bot that trips the honeypot gets the same "sent" redirect as a human, so
 * it learns nothing; but nothing is written.
 */
function swad_core_handle_reservation(): void {
	// phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it
	$redirect = wp_get_referer() ?: home_url( '/' );

	// 1. Honeypot. Pretend success, write nothing.
	if ( ! empty( $_POST['swad_website'] ) ) {
		wp_safe_redirect( add_query_arg( 'swad_booking', 'sent', $redirect ) . '#book' );
		exit;
	}

	// 2. Nonce from a logged-out visitor.
	$nonce = isset( $_POST['swad_reservation_nonce'] )
		? sanitize_text_field( wp_unslash( $_POST['swad_reservation_nonce'] ) )
		: '';

	if ( ! wp_verify_nonce( $nonce, 'swad_reservation' ) ) {
		wp_safe_redirect( add_query_arg( 'swad_errors', 'nonce', $redirect ) . '#book' );
		exit;
	}

	// 3. Validate — the single source of truth for what a booking is.
	$result = swad_core_validate_booking( $_POST );

	if ( $result['errors'] ) {
		wp_safe_redirect(
			add_query_arg( 'swad_errors', $result['capacity'] ? 'capacity' : 'fields', $redirect ) . '#book'
		);
		exit;
	}

	// 4. Insert.
	$insert = swad_core_insert_reservation( $result['clean'] );

	if ( ! $insert['ok'] ) {
		wp_safe_redirect( add_query_arg( 'swad_errors', 'db', $redirect ) . '#book' );
		exit;
	}

	/**
	 * Fires after a booking is stored, for a notification plugin to hook.
	 * Nothing is emailed by default — see the README.
	 */
	do_action( 'swad_core_reservation_created', $insert['id'], $result['clean'] );

	wp_safe_redirect(
		add_query_arg(
			array(
				'swad_booking' => 'sent',
				'swad_code'    => $insert['code'],
			),
			$redirect
		) . '#book'
	);
	exit;
}
add_action( 'admin_post_swad_reservation', 'swad_core_handle_reservation' );
add_action( 'admin_post_nopriv_swad_reservation', 'swad_core_handle_reservation' );
