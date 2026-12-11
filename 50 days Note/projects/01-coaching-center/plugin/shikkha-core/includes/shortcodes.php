<?php
/**
 * Shortcodes:
 *   [shikkha_admission]  — public admission form → custom table
 *   [shikkha_result]     — check an application status by phone + reference
 *   [shikkha_notices]    — notice board with the 7-day "NEW" badge
 *   [shikkha_teachers]   — teacher grid
 *
 * Each shortcode returns a string (never echoes) so it composes with the editor.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Is a Y-m-d date within the last N days (inclusive), in site time?
 *
 * The same rule as day 30's JavaScript and day 33's PHP: this is the canonical
 * implementation the theme and the shortcode both use.
 *
 * @param string $date   Date string, Y-m-d.
 * @param int    $days   Window in days.
 * @return bool
 */
function shikkha_core_is_new( string $date, int $days = 7 ): bool {
	$timestamp = strtotime( $date );

	if ( false === $timestamp ) {
		return false;
	}

	$today = strtotime( current_time( 'Y-m-d' ) );

	return $timestamp <= $today && ( $today - $timestamp ) <= ( $days * DAY_IN_SECONDS );
}

/**
 * The notice date for a notice post: meta override, else publish date.
 *
 * @param int $post_id Post id.
 * @return string Y-m-d
 */
function shikkha_core_notice_date( int $post_id ): string {
	$meta = (string) get_post_meta( $post_id, '_shikkha_notice_date', true );

	if ( '' !== $meta ) {
		return $meta;
	}

	return (string) get_the_date( 'Y-m-d', $post_id );
}

/* =====================================================================
 * [shikkha_admission]
 * ===================================================================== */

/**
 * Render the admission form.
 *
 * @param array|string $atts Shortcode attributes.
 * @return string
 */
function shikkha_core_shortcode_admission( $atts ): string {
	$atts = shortcode_atts(
		array(
			'title'  => __( 'Admission application (demo)', 'shikkha-core' ),
			'button' => __( 'Submit application', 'shikkha-core' ),
		),
		$atts,
		'shikkha_admission'
	);

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query-string filter; every state change goes through admin-post.php with a nonce
	$status = isset( $_GET['shikkha_status'] ) ? sanitize_key( wp_unslash( $_GET['shikkha_status'] ) ) : '';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query-string filter; every state change goes through admin-post.php with a nonce
	$ref = isset( $_GET['shikkha_ref'] ) ? sanitize_text_field( wp_unslash( $_GET['shikkha_ref'] ) ) : '';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query-string filter; every state change goes through admin-post.php with a nonce
	$errors = isset( $_GET['shikkha_errors'] ) ? sanitize_key( wp_unslash( $_GET['shikkha_errors'] ) ) : '';

	ob_start();

	if ( 'sent' === $status ) {
		?>
		<div class="shikkha-alert shikkha-alert--success" role="status">
			<p>
				<?php esc_html_e( 'Thank you — your application was received.', 'shikkha-core' ); ?>
			</p>
			<?php if ( '' !== $ref ) : ?>
				<p>
					<?php esc_html_e( 'Your reference number is:', 'shikkha-core' ); ?>
					<strong class="shikkha-reference"><?php echo esc_html( $ref ); ?></strong>
				</p>
				<p class="small">
					<?php esc_html_e( 'Keep it — you need it (with your phone number) to check your status.', 'shikkha-core' ); ?>
				</p>
			<?php endif; ?>
			<p class="small">
				<em><?php esc_html_e( 'Demo application: stored on this test site only, nothing was sent anywhere.', 'shikkha-core' ); ?></em>
			</p>
		</div>
		<?php
	} elseif ( 'error' === $status ) {
		$messages = array(
			'fields' => __( 'Please fill in every required field correctly.', 'shikkha-core' ),
			'email'  => __( 'That email address does not look valid.', 'shikkha-core' ),
			'phone'  => __( 'Phone must be 11 digits starting with 01 (e.g. 01XXXXXXXXX).', 'shikkha-core' ),
			'nonce'  => __( 'Your session expired — please submit the form again.', 'shikkha-core' ),
			'db'     => __( 'The application could not be saved. Please try again later.', 'shikkha-core' ),
		);
		$message  = $messages[ $errors ] ?? $messages['fields'];
		?>
		<div class="shikkha-alert shikkha-alert--error" role="alert">
			<p><?php echo esc_html( $message ); ?></p>
		</div>
		<?php
	}

	// Options for the course dropdown; an empty value means "not sure yet".
	$courses = get_posts(
		array(
			'post_type'      => 'shikkha_course',
			'posts_per_page' => 50,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		)
	);
	?>
	<form class="shikkha-form" method="post"
			action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<h3 class="shikkha-form__title"><?php echo esc_html( $atts['title'] ); ?></h3>

		<input type="hidden" name="action" value="shikkha_admission">
		<?php wp_nonce_field( 'shikkha_admission', 'shikkha_admission_nonce' ); ?>

		<p class="shikkha-field">
			<label for="shikkha_student_name"><?php esc_html_e( 'Full name', 'shikkha-core' ); ?> *</label>
			<input type="text" id="shikkha_student_name" name="student_name"
					required maxlength="120" autocomplete="name">
		</p>

		<p class="shikkha-field">
			<label for="shikkha_email"><?php esc_html_e( 'Email', 'shikkha-core' ); ?> *</label>
			<input type="email" id="shikkha_email" name="email"
					required maxlength="190" autocomplete="email">
		</p>

		<p class="shikkha-field">
			<label for="shikkha_phone"><?php esc_html_e( 'Mobile number', 'shikkha-core' ); ?> *</label>
			<input type="tel" id="shikkha_phone" name="phone"
					required maxlength="11" inputmode="numeric"
					pattern="01[0-9]{9}" placeholder="01XXXXXXXXX"
					aria-describedby="shikkha_phone_hint">
			<span id="shikkha_phone_hint" class="shikkha-hint">
				<?php esc_html_e( '11 digits starting with 01 (demo format).', 'shikkha-core' ); ?>
			</span>
		</p>

		<p class="shikkha-field">
			<label for="shikkha_course_id"><?php esc_html_e( 'Course of interest', 'shikkha-core' ); ?></label>
			<select id="shikkha_course_id" name="course_id">
				<option value="0"><?php esc_html_e( 'Not sure yet', 'shikkha-core' ); ?></option>
				<?php foreach ( $courses as $course ) : ?>
					<option value="<?php echo esc_attr( (string) $course->ID ); ?>">
						<?php echo esc_html( get_the_title( $course ) ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</p>

		<p class="shikkha-field">
			<label for="shikkha_message"><?php esc_html_e( 'Message (optional)', 'shikkha-core' ); ?></label>
			<textarea id="shikkha_message" name="message" rows="3" maxlength="1000"></textarea>
		</p>

		<p>
			<button type="submit" class="btn btn-warning fw-semibold"><?php echo esc_html( $atts['button'] ); ?></button>
		</p>
		<p class="shikkha-hint">
			<em><?php esc_html_e( 'Demo form — no payment, no email, data stays on this test site.', 'shikkha-core' ); ?></em>
		</p>
	</form>
	<?php

	return (string) ob_get_clean();
}
add_shortcode( 'shikkha_admission', 'shikkha_core_shortcode_admission' );

/**
 * Handle the admission POST.
 *
 * Hooked on both admin_post_ and admin_post_nopriv_ so logged-out visitors work.
 */
function shikkha_core_handle_admission(): void {
	// phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it
	$redirect = wp_get_referer() ?: home_url( '/' );

	// 1. Nonce first — a forged request must not be validated at all
	if ( ! isset( $_POST['shikkha_admission_nonce'] )
		|| ! wp_verify_nonce(
			sanitize_key( wp_unslash( $_POST['shikkha_admission_nonce'] ) ),
			'shikkha_admission'
		) ) {
		wp_safe_redirect( add_query_arg( 'shikkha_status', 'error', add_query_arg( 'shikkha_errors', 'nonce', $redirect ) ) );
		exit;
	}

	// 2. Sanitise
	$name    = isset( $_POST['student_name'] ) ? sanitize_text_field( wp_unslash( $_POST['student_name'] ) ) : '';
	$email   = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$phone   = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
	$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
	$course  = isset( $_POST['course_id'] ) ? absint( wp_unslash( $_POST['course_id'] ) ) : 0;

	// 3. Validate — every rule is explicit, no clever combined expressions
	if ( '' === $name || mb_strlen( $name ) > 120 ) {
		wp_safe_redirect( add_query_arg( 'shikkha_errors', 'fields', add_query_arg( 'shikkha_status', 'error', $redirect ) ) );
		exit;
	}

	if ( ! is_email( $email ) ) {
		wp_safe_redirect( add_query_arg( 'shikkha_errors', 'email', add_query_arg( 'shikkha_status', 'error', $redirect ) ) );
		exit;
	}

	if ( ! preg_match( '/^01[0-9]{9}$/', $phone ) ) {
		wp_safe_redirect( add_query_arg( 'shikkha_errors', 'phone', add_query_arg( 'shikkha_status', 'error', $redirect ) ) );
		exit;
	}

	if ( mb_strlen( $message ) > 1000 ) {
		$message = mb_substr( $message, 0, 1000 );
	}

	// 4. Resolve the course title (so the row survives a deleted course)
	$course_title = '';
	if ( $course > 0 ) {
		$course_post = get_post( $course );
		if ( $course_post instanceof WP_Post && 'shikkha_course' === $course_post->post_type ) {
			$course_title = get_the_title( $course_post );
		} else {
			$course = 0; // a post id that is not a course must not be stored
		}
	}

	// 5. Store
	$result = shikkha_core_insert_admission(
		array(
			'student_name' => $name,
			'email'        => $email,
			'phone'        => $phone,
			'course_id'    => $course,
			'course_title' => $course_title,
			'message'      => $message,
		)
	);

	if ( ! $result['ok'] ) {
		wp_safe_redirect( add_query_arg( 'shikkha_errors', 'db', add_query_arg( 'shikkha_status', 'error', $redirect ) ) );
		exit;
	}

	// 6. Redirect with the reference (never echo it from the POST request itself)
	$target = add_query_arg( 'shikkha_status', 'sent', $redirect );
	$target = add_query_arg( 'shikkha_ref', $result['reference'], $target );

	wp_safe_redirect( $target );
	exit;
}
add_action( 'admin_post_shikkha_admission', 'shikkha_core_handle_admission' );
add_action( 'admin_post_nopriv_shikkha_admission', 'shikkha_core_handle_admission' );

/* =====================================================================
 * [shikkha_result]
 * ===================================================================== */

/**
 * Render the result checker (phone + reference → status).
 *
 * @return string
 */
function shikkha_core_shortcode_result(): string {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query-string filter; every state change goes through admin-post.php with a nonce
	$status = isset( $_GET['shikkha_result'] ) ? sanitize_key( wp_unslash( $_GET['shikkha_result'] ) ) : '';
	$row    = null;

	// The result is looked up from the query args the handler redirected with,
	// but re-validated here — never trust the URL alone.
	if ( 'found' === $status ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query-string filter; every state change goes through admin-post.php with a nonce
		$phone = isset( $_GET['shikkha_phone'] ) ? sanitize_text_field( wp_unslash( $_GET['shikkha_phone'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query-string filter; every state change goes through admin-post.php with a nonce
		$ref = isset( $_GET['shikkha_ref'] ) ? sanitize_text_field( wp_unslash( $_GET['shikkha_ref'] ) ) : '';
		$row = shikkha_core_find_admission( $phone, $ref );
	}

	ob_start();
	?>
	<form class="shikkha-form" method="post"
			action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<h3 class="shikkha-form__title"><?php esc_html_e( 'Check your application', 'shikkha-core' ); ?></h3>

		<input type="hidden" name="action" value="shikkha_result">
		<?php wp_nonce_field( 'shikkha_result', 'shikkha_result_nonce' ); ?>

		<p class="shikkha-field">
			<label for="shikkha_result_phone"><?php esc_html_e( 'Mobile number', 'shikkha-core' ); ?> *</label>
			<input type="tel" id="shikkha_result_phone" name="phone" required
					maxlength="11" inputmode="numeric" pattern="01[0-9]{9}"
					placeholder="01XXXXXXXXX">
		</p>

		<p class="shikkha-field">
			<label for="shikkha_result_ref"><?php esc_html_e( 'Reference number', 'shikkha-core' ); ?> *</label>
			<input type="text" id="shikkha_result_ref" name="reference" required
					maxlength="20" placeholder="SHK-XXXXXX">
		</p>

		<p>
			<button type="submit" class="btn btn-outline-primary">
				<?php esc_html_e( 'Check status', 'shikkha-core' ); ?>
			</button>
		</p>
	</form>

	<?php if ( 'found' === $status ) : ?>
		<?php if ( is_array( $row ) ) : ?>
			<?php $labels = shikkha_core_statuses(); ?>
			<div class="shikkha-alert shikkha-alert--info" role="status">
				<p>
					<strong><?php echo esc_html( $row['student_name'] ); ?></strong>
					<?php if ( '' !== $row['course_title'] ) : ?>
						— <?php echo esc_html( $row['course_title'] ); ?>
					<?php endif; ?>
				</p>
				<p>
					<?php esc_html_e( 'Status:', 'shikkha-core' ); ?>
					<span class="shikkha-status shikkha-status--<?php echo esc_attr( $row['status'] ); ?>">
						<?php echo esc_html( $labels[ $row['status'] ] ?? $row['status'] ); ?>
					</span>
				</p>
				<p class="small">
					<?php
					printf(
						/* translators: %s: application date. */
						esc_html__( 'Applied on %s (demo record).', 'shikkha-core' ),
						esc_html( mysql2date( get_option( 'date_format' ), $row['created_at'] ) )
					);
					?>
				</p>
			</div>
		<?php else : ?>
			<div class="shikkha-alert shikkha-alert--error" role="alert">
				<p><?php esc_html_e( 'No application matches that phone number and reference. Check both and try again.', 'shikkha-core' ); ?></p>
			</div>
		<?php endif; ?>
	<?php elseif ( 'missing' === $status ) : ?>
		<div class="shikkha-alert shikkha-alert--error" role="alert">
			<p><?php esc_html_e( 'Please enter both your phone number and your reference.', 'shikkha-core' ); ?></p>
		</div>
	<?php endif; ?>

	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'shikkha_result', 'shikkha_core_shortcode_result' );

/**
 * Handle the result-check POST.
 */
function shikkha_core_handle_result(): void {
	// phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it
	$redirect = wp_get_referer() ?: home_url( '/' );

	if ( ! isset( $_POST['shikkha_result_nonce'] )
		|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['shikkha_result_nonce'] ) ), 'shikkha_result' ) ) {
		wp_safe_redirect( $redirect );
		exit;
	}

	$phone = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
	$ref   = isset( $_POST['reference'] ) ? sanitize_text_field( wp_unslash( $_POST['reference'] ) ) : '';
	$ref   = strtoupper( $ref );

	if ( '' === $phone || '' === $ref ) {
		wp_safe_redirect( add_query_arg( 'shikkha_result', 'missing', $redirect ) );
		exit;
	}

	$target = add_query_arg( 'shikkha_result', 'found', $redirect );
	$target = add_query_arg( 'shikkha_phone', $phone, $target );
	$target = add_query_arg( 'shikkha_ref', $ref, $target );

	wp_safe_redirect( $target );
	exit;
}
add_action( 'admin_post_shikkha_result', 'shikkha_core_handle_result' );
add_action( 'admin_post_nopriv_shikkha_result', 'shikkha_core_handle_result' );

/* =====================================================================
 * [shikkha_notices]
 * ===================================================================== */

/**
 * Notice board with pinned-first ordering and the 7-day NEW badge.
 *
 * @param array|string $atts Shortcode attributes.
 * @return string
 */
function shikkha_core_shortcode_notices( $atts ): string {
	$atts = shortcode_atts(
		array(
			'count' => 4,
			'title' => '',
		),
		$atts,
		'shikkha_notices'
	);

	$count = max( 1, min( 20, absint( $atts['count'] ) ) );

	$query = new WP_Query(
		array(
			'post_type'      => 'shikkha_notice',
			'posts_per_page' => $count,
			'no_found_rows'  => true,
			'meta_key'       => '_shikkha_pinned', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- small dataset, indexed by type
			'orderby'        => array(
				'meta_value_num' => 'DESC',
				'date'           => 'DESC',
			),
		)
	);

	ob_start();

	if ( $query->have_posts() ) :
		?>
		<div class="shikkha-notices">
			<?php if ( '' !== $atts['title'] ) : ?>
				<h3 class="shikkha-notices__title"><?php echo esc_html( $atts['title'] ); ?></h3>
			<?php endif; ?>

			<ul class="shikkha-notices__list">
				<?php
				while ( $query->have_posts() ) :
					$query->the_post();
					$date   = shikkha_core_notice_date( get_the_ID() );
					$is_new = shikkha_core_is_new( $date );
					$pinned = (bool) get_post_meta( get_the_ID(), '_shikkha_pinned', true );
					?>
					<li class="shikkha-notice<?php echo $pinned ? ' is-pinned' : ''; ?>">
						<time class="shikkha-notice__date" datetime="<?php echo esc_attr( $date ); ?>">
							<span class="shikkha-notice__day"><?php echo esc_html( mysql2date( 'd', $date ) ); ?></span>
							<span class="shikkha-notice__month"><?php echo esc_html( mysql2date( 'M', $date ) ); ?></span>
						</time>

						<div class="shikkha-notice__body">
							<?php if ( $is_new ) : ?>
								<span class="shikkha-badge-new">
									<?php esc_html_e( 'NEW', 'shikkha-core' ); ?>
									<span class="screen-reader-text">
										<?php
										printf(
											/* translators: %d: number of days. */
											esc_html__( '(posted within the last %d days)', 'shikkha-core' ),
											7
										);
										?>
									</span>
								</span>
							<?php endif; ?>

							<?php if ( $pinned ) : ?>
								<span class="shikkha-pin" aria-label="<?php esc_attr_e( 'Pinned notice', 'shikkha-core' ); ?>">📌</span>
							<?php endif; ?>

							<a class="shikkha-notice__link" href="<?php the_permalink(); ?>">
								<?php the_title(); ?>
							</a>

							<p class="shikkha-notice__meta small">
								<?php
								printf(
									/* translators: %s: formatted date. */
									esc_html__( 'Posted %s · demo notice', 'shikkha-core' ),
									esc_html( mysql2date( get_option( 'date_format' ), $date ) )
								);
								?>
							</p>
						</div>
					</li>
				<?php endwhile; ?>
			</ul>
		</div>
		<?php
	else :
		?>
		<p class="shikkha-empty"><?php esc_html_e( 'No notices published yet.', 'shikkha-core' ); ?></p>
		<?php
	endif;

	wp_reset_postdata();

	return (string) ob_get_clean();
}
add_shortcode( 'shikkha_notices', 'shikkha_core_shortcode_notices' );

/* =====================================================================
 * [shikkha_teachers]
 * ===================================================================== */

/**
 * Teacher grid.
 *
 * @param array|string $atts Shortcode attributes.
 * @return string
 */
function shikkha_core_shortcode_teachers( $atts ): string {
	$atts = shortcode_atts(
		array( 'count' => 4 ),
		$atts,
		'shikkha_teachers'
	);

	$query = new WP_Query(
		array(
			'post_type'      => 'shikkha_teacher',
			'posts_per_page' => max( 1, min( 12, absint( $atts['count'] ) ) ),
			'no_found_rows'  => true,
			'meta_key'       => '_shikkha_sort_order', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'orderby'        => 'meta_value_num',
			'order'          => 'ASC',
		)
	);

	ob_start();

	if ( $query->have_posts() ) :
		?>
		<div class="row g-4">
			<?php
			while ( $query->have_posts() ) :
				$query->the_post();
				$designation = (string) get_post_meta( get_the_ID(), '_shikkha_designation', true );
				?>
				<div class="col-6 col-lg-3">
					<article class="card h-100 text-center shikkha-teacher">
						<?php if ( has_post_thumbnail() ) : ?>
							<?php
							the_post_thumbnail(
								'medium',
								array(
									'class'   => 'card-img-top rounded-circle p-3 pb-0',
									'loading' => 'lazy',
								)
							);
							?>
						<?php endif; ?>
						<div class="card-body">
							<h3 class="h6 card-title"><?php the_title(); ?></h3>
							<?php if ( '' !== $designation ) : ?>
								<p class="small text-muted mb-1"><?php echo esc_html( $designation ); ?></p>
							<?php endif; ?>
							<?php if ( has_excerpt() ) : ?>
								<p class="small mb-0"><?php echo esc_html( get_the_excerpt() ); ?></p>
							<?php endif; ?>
						</div>
					</article>
				</div>
			<?php endwhile; ?>
		</div>
		<?php
	else :
		?>
		<p class="shikkha-empty"><?php esc_html_e( 'No teacher profiles published yet.', 'shikkha-core' ); ?></p>
		<?php
	endif;

	wp_reset_postdata();

	return (string) ob_get_clean();
}
add_shortcode( 'shikkha_teachers', 'shikkha_core_shortcode_teachers' );
