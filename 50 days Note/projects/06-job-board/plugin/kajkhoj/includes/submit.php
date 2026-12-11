<?php
/**
 * Front-end job submission: a form, validation, a rate limit, and a pending post.
 *
 * The interesting part is not the form. It is that an anonymous visitor is allowed
 * to create a post here — so everything is checked: nonce, honeypot, a per-IP rate
 * limit, server-side validation of every field, and the post lands as `pending`,
 * never `publish`.
 *
 * @package Kajkhoj
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** How many submissions one IP may make per hour. */
function kajkhoj_submit_limit(): int {
	return (int) apply_filters( 'kajkhoj_submit_limit_per_hour', 3 );
}

/** The visitor's IP, hashed — we never store the raw address. */
function kajkhoj_rate_key(): string {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

	return 'kajkhoj_rl_' . md5( 'kajkhoj|' . $ip );
}

/** Current count for this IP in the last hour. */
function kajkhoj_rate_count(): int {
	return (int) get_transient( kajkhoj_rate_key() );
}

/** Count one more submission. */
function kajkhoj_rate_bump(): void {
	$key   = kajkhoj_rate_key();
	$count = (int) get_transient( $key );

	set_transient( $key, $count + 1, HOUR_IN_SECONDS );
}

/** [kajkhoj_post_job] */
function kajkhoj_shortcode_post_job( $atts ): string {
	$atts = shortcode_atts(
		array( 'title' => __( 'Post a job', 'kajkhoj' ) ),
		$atts,
		'kajkhoj_post_job'
	);

	// phpcs:disable WordPress.Security.NonceVerification -- display state only.
	$submitted = isset( $_GET['kajkhoj_submitted'] ) && '1' === $_GET['kajkhoj_submitted'];
	$reference = isset( $_GET['kajkhoj_ref'] ) ? sanitize_text_field( wp_unslash( $_GET['kajkhoj_ref'] ) ) : '';
	$errors    = isset( $_GET['kajkhoj_errors'] ) ? sanitize_key( wp_unslash( $_GET['kajkhoj_errors'] ) ) : '';
	// phpcs:enable

	$messages = array(
		'fields' => __( 'Please check the highlighted fields.', 'kajkhoj' ),
		'nonce'  => __( 'That form had expired. Please fill it in again.', 'kajkhoj' ),
		'limit'  => __( 'That is three jobs in an hour from this connection. Try again later, or email the board.', 'kajkhoj' ),
		'db'     => __( 'We could not save that. Please try again.', 'kajkhoj' ),
	);

	$categories = get_terms(
		array(
			'taxonomy'   => 'kajkhoj_category',
			'hide_empty' => false,
		)
	);
	$locations  = get_terms(
		array(
			'taxonomy'   => 'kajkhoj_location',
			'hide_empty' => false,
		)
	);
	$types      = kajkhoj_employment_types();

	ob_start();
	?>
	<section class="kajkhoj-submit" id="post-job">
		<?php if ( $submitted ) : ?>
			<div class="alert alert--ok" role="status">
				<p class="alert__title"><?php esc_html_e( 'Job submitted for review', 'kajkhoj' ); ?></p>
				<p>
					<?php esc_html_e( 'A moderator will check it before it appears on the board. Your reference is', 'kajkhoj' ); ?>
					<strong class="ref"><?php echo esc_html( '' !== $reference ? $reference : 'KJ-XXXX' ); ?></strong>
				</p>
				<p class="alert__note"><?php esc_html_e( 'Demo site — nobody will actually moderate it, and nothing is emailed.', 'kajkhoj' ); ?></p>
			</div>
		<?php elseif ( isset( $messages[ $errors ] ) ) : ?>
			<div class="alert alert--bad" role="alert">
				<p><?php echo esc_html( $messages[ $errors ] ); ?></p>
			</div>
		<?php endif; ?>

		<h2 class="kajkhoj-submit__title"><?php echo esc_html( $atts['title'] ); ?></h2>
		<p class="kajkhoj-submit__intro">
			<?php esc_html_e( 'Free for a demo board. Jobs appear after review, and run until their closing date.', 'kajkhoj' ); ?>
		</p>

		<form class="form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate>
			<input type="hidden" name="action" value="kajkhoj_submit_job">
			<?php wp_nonce_field( 'kajkhoj_submit_job', 'kajkhoj_submit_nonce' ); ?>

			<p class="bait" aria-hidden="true">
				<label for="kajkhoj_website"><?php esc_html_e( 'Website', 'kajkhoj' ); ?></label>
				<input type="text" id="kajkhoj_website" name="kajkhoj_website" tabindex="-1" autocomplete="off">
			</p>

			<div class="form__row">
				<p class="field">
					<label for="kj_title"><?php esc_html_e( 'Job title', 'kajkhoj' ); ?> <span class="req" aria-hidden="true">*</span></label>
					<input type="text" id="kj_title" name="job_title" required maxlength="120">
				</p>

				<p class="field">
					<label for="kj_company"><?php esc_html_e( 'Company', 'kajkhoj' ); ?> <span class="req" aria-hidden="true">*</span></label>
					<input type="text" id="kj_company" name="company" required maxlength="90">
				</p>
			</div>

			<div class="form__row">
				<p class="field">
					<label for="kj_category"><?php esc_html_e( 'Category', 'kajkhoj' ); ?> <span class="req" aria-hidden="true">*</span></label>
					<select id="kj_category" name="category" required>
						<option value=""><?php esc_html_e( 'Choose', 'kajkhoj' ); ?></option>
						<?php if ( ! is_wp_error( $categories ) ) : ?>
							<?php foreach ( $categories as $term ) : ?>
								<option value="<?php echo esc_attr( $term->slug ); ?>"><?php echo esc_html( $term->name ); ?></option>
							<?php endforeach; ?>
						<?php endif; ?>
					</select>
				</p>

				<p class="field">
					<label for="kj_location"><?php esc_html_e( 'Location', 'kajkhoj' ); ?></label>
					<select id="kj_location" name="location">
						<option value=""><?php esc_html_e( 'Not specified', 'kajkhoj' ); ?></option>
						<?php if ( ! is_wp_error( $locations ) ) : ?>
							<?php foreach ( $locations as $term ) : ?>
								<option value="<?php echo esc_attr( $term->slug ); ?>"><?php echo esc_html( $term->name ); ?></option>
							<?php endforeach; ?>
						<?php endif; ?>
					</select>
				</p>

				<p class="field">
					<label for="kj_type"><?php esc_html_e( 'Employment type', 'kajkhoj' ); ?></label>
					<select id="kj_type" name="job_type">
						<?php foreach ( $types as $term ) : ?>
							<option value="<?php echo esc_attr( $term->slug ); ?>"><?php echo esc_html( $term->name ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
			</div>

			<div class="form__row">
				<p class="field">
					<label for="kj_min"><?php esc_html_e( 'Salary from (৳/month)', 'kajkhoj' ); ?></label>
					<input type="number" min="0" step="500" id="kj_min" name="salary_min">
				</p>

				<p class="field">
					<label for="kj_max"><?php esc_html_e( 'Salary to (৳/month)', 'kajkhoj' ); ?></label>
					<input type="number" min="0" step="500" id="kj_max" name="salary_max">
				</p>

				<p class="field">
					<label for="kj_deadline"><?php esc_html_e( 'Apply by', 'kajkhoj' ); ?> <span class="req" aria-hidden="true">*</span></label>
					<input type="date" id="kj_deadline" name="deadline" required
						min="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>"
						max="<?php echo esc_attr( wp_date( 'Y-m-d', time() + ( 90 * DAY_IN_SECONDS ) ) ); ?>">
				</p>
			</div>

			<p class="field">
				<label for="kj_apply"><?php esc_html_e( 'Applications to (email)', 'kajkhoj' ); ?> <span class="req" aria-hidden="true">*</span></label>
				<input type="email" id="kj_apply" name="apply_email" required maxlength="190" placeholder="jobs@example.com">
				<span class="hint"><?php esc_html_e( 'Use an example.com address — this is a demo board.', 'kajkhoj' ); ?></span>
			</p>

			<p class="field">
				<label for="kj_description"><?php esc_html_e( 'Description', 'kajkhoj' ); ?> <span class="req" aria-hidden="true">*</span></label>
				<textarea id="kj_description" name="description" rows="7" required maxlength="4000"
					aria-describedby="kj_description_hint"></textarea>
				<span class="hint" id="kj_description_hint"><?php esc_html_e( 'What the person will do, and what they should know. Plain text; no HTML.', 'kajkhoj' ); ?></span>
			</p>

			<p class="form__actions">
				<button type="submit" class="btn btn--primary"><?php esc_html_e( 'Submit for review', 'kajkhoj' ); ?></button>
				<span class="form__note"><?php esc_html_e( 'Demo board: fictional jobs only, no fees, no real employer.', 'kajkhoj' ); ?></span>
			</p>
		</form>
	</section>
	<?php

	return (string) ob_get_clean();
}
add_shortcode( 'kajkhoj_post_job', 'kajkhoj_shortcode_post_job' );

/**
 * Validate a submission.
 *
 * @return array{clean:array,errors:array}
 */
function kajkhoj_validate_submission( array $input ): array {
	$errors = array();

	$title       = isset( $input['job_title'] ) ? sanitize_text_field( wp_unslash( $input['job_title'] ) ) : '';
	$company     = isset( $input['company'] ) ? sanitize_text_field( wp_unslash( $input['company'] ) ) : '';
	$category    = isset( $input['category'] ) ? sanitize_title( wp_unslash( $input['category'] ) ) : '';
	$location    = isset( $input['location'] ) ? sanitize_title( wp_unslash( $input['location'] ) ) : '';
	$type        = isset( $input['job_type'] ) ? sanitize_title( wp_unslash( $input['job_type'] ) ) : '';
	$min         = isset( $input['salary_min'] ) ? max( 0, (int) wp_unslash( $input['salary_min'] ) ) : 0;
	$max         = isset( $input['salary_max'] ) ? max( 0, (int) wp_unslash( $input['salary_max'] ) ) : 0;
	$deadline    = isset( $input['deadline'] ) ? sanitize_text_field( wp_unslash( $input['deadline'] ) ) : '';
	$apply_raw   = isset( $input['apply_email'] ) ? sanitize_text_field( wp_unslash( $input['apply_email'] ) ) : '';
	$description = isset( $input['description'] ) ? sanitize_textarea_field( wp_unslash( $input['description'] ) ) : '';

	if ( mb_strlen( $title ) < 4 ) {
		$errors['job_title'] = __( 'Give the job a title.', 'kajkhoj' );
	}

	if ( mb_strlen( $company ) < 2 ) {
		$errors['company'] = __( 'Who is hiring?', 'kajkhoj' );
	}

	if ( ! kajkhoj_term_exists_slug( $category, 'kajkhoj_category' ) ) {
		$errors['category'] = __( 'Pick a category.', 'kajkhoj' );
	}

	if ( '' !== $location && ! kajkhoj_term_exists_slug( $location, 'kajkhoj_location' ) ) {
		$location = '';
	}

	if ( '' !== $type && ! kajkhoj_term_exists_slug( $type, 'kajkhoj_type' ) ) {
		$type = '';
	}

	// is_email() on the raw value: sanitize_email('not-an-email') is '' and would
	// pass a "required" check that only tests for emptiness afterwards.
	if ( ! is_email( $apply_raw ) ) {
		$errors['apply_email'] = __( 'That email address does not look right.', 'kajkhoj' );
	}

	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $deadline ) ) {
		$errors['deadline'] = __( 'Pick a closing date.', 'kajkhoj' );
	} else {
		$today = wp_date( 'Y-m-d' );
		$last  = wp_date( 'Y-m-d', time() + ( 90 * DAY_IN_SECONDS ) );

		if ( $deadline < $today ) {
			$errors['deadline'] = __( 'The closing date is in the past.', 'kajkhoj' );
		} elseif ( $deadline > $last ) {
			$errors['deadline'] = __( 'Please keep the closing date within 90 days.', 'kajkhoj' );
		}
	}

	if ( mb_strlen( $description ) < 40 ) {
		$errors['description'] = __( 'A few sentences, please — at least 40 characters.', 'kajkhoj' );
	}

	if ( $min > 0 && $max > 0 && $min > $max ) {
		$swap = $min;
		$min  = $max;
		$max  = $swap;
	}

	return array(
		'clean'  => array(
			'job_title'   => $title,
			'company'     => $company,
			'category'    => $category,
			'location'    => $location,
			'job_type'    => $type,
			'salary_min'  => $min,
			'salary_max'  => $max,
			'deadline'    => $deadline,
			'apply_email' => sanitize_email( $apply_raw ),
			'description' => $description,
		),
		'errors' => $errors,
	);
}

/** admin-post handler: the only place an anonymous visitor can create a post. */
function kajkhoj_handle_submit(): void {
	$back = wp_get_referer() ? wp_get_referer() : home_url( '/post-a-job/' );
	$back = remove_query_arg( array( 'kajkhoj_submitted', 'kajkhoj_ref', 'kajkhoj_errors' ), $back );

	if ( ! empty( $_POST['kajkhoj_website'] ) ) {
		// Honeypot: pretend it worked, store nothing, spend no rate limit.
		wp_safe_redirect( add_query_arg( 'kajkhoj_submitted', '1', $back ) . '#post-job' );
		exit;
	}

	$nonce = isset( $_POST['kajkhoj_submit_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['kajkhoj_submit_nonce'] ) ) : '';

	if ( ! wp_verify_nonce( $nonce, 'kajkhoj_submit_job' ) ) {
		wp_safe_redirect( add_query_arg( 'kajkhoj_errors', 'nonce', $back ) . '#post-job' );
		exit;
	}

	if ( kajkhoj_rate_count() >= kajkhoj_submit_limit() ) {
		wp_safe_redirect( add_query_arg( 'kajkhoj_errors', 'limit', $back ) . '#post-job' );
		exit;
	}

	$result = kajkhoj_validate_submission( $_POST );

	if ( $result['errors'] ) {
		wp_safe_redirect( add_query_arg( 'kajkhoj_errors', 'fields', $back ) . '#post-job' );
		exit;
	}

	$clean     = $result['clean'];
	$reference = kajkhoj_new_reference();

	$job_id = wp_insert_post(
		array(
			'post_type'    => 'kajkhoj_job',
			'post_status'  => 'pending',
			'post_title'   => $clean['job_title'],
			'post_content' => $clean['description'],
			'post_excerpt' => wp_trim_words( $clean['description'], 32 ),
			'meta_input'   => array(
				'_kajkhoj_company'    => $clean['company'],
				'_kajkhoj_salary_min' => $clean['salary_min'],
				'_kajkhoj_salary_max' => $clean['salary_max'],
				'_kajkhoj_deadline'   => $clean['deadline'],
				'_kajkhoj_apply'      => $clean['apply_email'],
				'_kajkhoj_reference'  => $reference,
				'_kajkhoj_vacancies'  => 1,
				'_kajkhoj_remote'     => '0',
			),
		),
		true
	);

	if ( is_wp_error( $job_id ) || ! $job_id ) {
		wp_safe_redirect( add_query_arg( 'kajkhoj_errors', 'db', $back ) . '#post-job' );
		exit;
	}

	wp_set_object_terms( $job_id, $clean['category'], 'kajkhoj_category' );

	if ( '' !== $clean['location'] ) {
		wp_set_object_terms( $job_id, $clean['location'], 'kajkhoj_location' );
	}

	if ( '' !== $clean['job_type'] ) {
		wp_set_object_terms( $job_id, $clean['job_type'], 'kajkhoj_type' );
	}

	kajkhoj_rate_bump();

	update_post_meta( $job_id, '_kajkhoj_submitted_from', 'front-end' );

	do_action( 'kajkhoj_job_submitted', $job_id, $clean );

	wp_safe_redirect(
		add_query_arg(
			array(
				'kajkhoj_submitted' => '1',
				'kajkhoj_ref'       => $reference,
			),
			$back
		) . '#post-job'
	);
	exit;
}
add_action( 'admin_post_kajkhoj_submit_job', 'kajkhoj_handle_submit' );
add_action( 'admin_post_nopriv_kajkhoj_submit_job', 'kajkhoj_handle_submit' );
