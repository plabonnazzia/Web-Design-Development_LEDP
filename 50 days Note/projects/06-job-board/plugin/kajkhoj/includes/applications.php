<?php
/**
 * Applications: a form on the job page, stored as a pending application post.
 *
 * No file upload on purpose — a CV upload means real file handling, virus
 * scanning, storage and a privacy policy, none of which belongs in a course
 * demo. Applicants paste a link instead, and the README says so.
 *
 * @package Kajkhoj
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** [kajkhoj_apply] — only meaningful on a single job. */
function kajkhoj_shortcode_apply( $atts ): string {
	$atts = shortcode_atts(
		array( 'title' => __( 'Apply for this job', 'kajkhoj' ) ),
		$atts,
		'kajkhoj_apply'
	);

	$job = get_post();

	if ( ! $job || 'kajkhoj_job' !== $job->post_type ) {
		return '';
	}

	$job_id = (int) $job->ID;

	// phpcs:disable WordPress.Security.NonceVerification -- display state only.
	$status = isset( $_GET['kajkhoj_applied'] ) ? sanitize_key( wp_unslash( $_GET['kajkhoj_applied'] ) ) : '';
	$errors = isset( $_GET['kajkhoj_app_errors'] ) ? sanitize_key( wp_unslash( $_GET['kajkhoj_app_errors'] ) ) : '';
	// phpcs:enable

	$closed = kajkhoj_is_expired( $job_id ) || 'kajkhoj_expired' === $job->post_status;
	$email  = (string) get_post_meta( $job_id, '_kajkhoj_apply', true );

	$messages = array(
		'fields' => __( 'Please check your name, email and message.', 'kajkhoj' ),
		'nonce'  => __( 'That form had expired. Please try again.', 'kajkhoj' ),
		'closed' => __( 'This job has closed.', 'kajkhoj' ),
		'db'     => __( 'We could not save that. Please email the employer directly.', 'kajkhoj' ),
	);

	ob_start();
	?>
	<section class="kajkhoj-apply" id="apply">
		<?php if ( 'sent' === $status ) : ?>
			<div class="alert alert--ok" role="status">
				<p class="alert__title"><?php esc_html_e( 'Application sent', 'kajkhoj' ); ?></p>
				<p><?php esc_html_e( 'It sits in the application queue until a moderator shortlists or rejects it. This is a demo — nobody reads it.', 'kajkhoj' ); ?></p>
			</div>
		<?php elseif ( 'error' === $status && isset( $messages[ $errors ] ) ) : ?>
			<div class="alert alert--bad" role="alert">
				<p><?php echo esc_html( $messages[ $errors ] ); ?></p>
			</div>
		<?php endif; ?>

		<h2 class="kajkhoj-apply__title"><?php echo esc_html( $atts['title'] ); ?></h2>

		<?php if ( $closed ) : ?>
			<p class="kajkhoj-apply__closed">
				<?php esc_html_e( 'This job is closed, so applications are off. The listing stays up so the link you saved still tells you what happened.', 'kajkhoj' ); ?>
			</p>
		<?php else : ?>
			<?php if ( '' !== $email ) : ?>
				<p class="kajkhoj-apply__direct">
					<?php
					printf(
						/* translators: %s: employer email. */
						esc_html__( 'Prefer email? Send it to %s.', 'kajkhoj' ),
						'<a href="mailto:' . esc_attr( antispambot( $email ) ) . '">' . esc_html( antispambot( $email ) ) . '</a>'
					);
					?>
				</p>
			<?php endif; ?>

			<form class="form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate>
				<input type="hidden" name="action" value="kajkhoj_apply">
				<input type="hidden" name="job_id" value="<?php echo esc_attr( (string) $job_id ); ?>">
				<?php wp_nonce_field( 'kajkhoj_apply', 'kajkhoj_apply_nonce' ); ?>

				<p class="bait" aria-hidden="true">
					<label for="kajkhoj_fax"><?php esc_html_e( 'Fax', 'kajkhoj' ); ?></label>
					<input type="text" id="kajkhoj_fax" name="kajkhoj_fax" tabindex="-1" autocomplete="off">
				</p>

				<div class="form__row">
					<p class="field">
						<label for="kj_name"><?php esc_html_e( 'Your name', 'kajkhoj' ); ?> <span class="req" aria-hidden="true">*</span></label>
						<input type="text" id="kj_name" name="applicant_name" required maxlength="90" autocomplete="name">
					</p>

					<p class="field">
						<label for="kj_email"><?php esc_html_e( 'Email', 'kajkhoj' ); ?> <span class="req" aria-hidden="true">*</span></label>
						<input type="email" id="kj_email" name="applicant_email" required maxlength="190" autocomplete="email">
					</p>

					<p class="field">
						<label for="kj_phone"><?php esc_html_e( 'Mobile', 'kajkhoj' ); ?></label>
						<input type="tel" id="kj_phone" name="applicant_phone" maxlength="15" inputmode="numeric" placeholder="01XXXXXXXXX" autocomplete="tel">
					</p>
				</div>

				<p class="field">
					<label for="kj_link"><?php esc_html_e( 'CV or portfolio link', 'kajkhoj' ); ?></label>
					<input type="url" id="kj_link" name="cv_link" maxlength="190" placeholder="https://example.com/cv">
					<span class="hint"><?php esc_html_e( 'A link only — this demo does not accept file uploads.', 'kajkhoj' ); ?></span>
				</p>

				<p class="field">
					<label for="kj_message"><?php esc_html_e( 'Why you? (a few lines)', 'kajkhoj' ); ?> <span class="req" aria-hidden="true">*</span></label>
					<textarea id="kj_message" name="message" rows="5" required maxlength="2000"></textarea>
				</p>

				<p class="form__actions">
					<button type="submit" class="btn btn--primary"><?php esc_html_e( 'Send application', 'kajkhoj' ); ?></button>
					<span class="form__note"><?php esc_html_e( 'Demo site — nothing is emailed.', 'kajkhoj' ); ?></span>
				</p>
			</form>
		<?php endif; ?>
	</section>
	<?php

	return (string) ob_get_clean();
}
add_shortcode( 'kajkhoj_apply', 'kajkhoj_shortcode_apply' );

/** Validate an application. */
function kajkhoj_validate_application( array $input ): array {
	$errors = array();

	$job_id   = isset( $input['job_id'] ) ? absint( wp_unslash( $input['job_id'] ) ) : 0;
	$name     = isset( $input['applicant_name'] ) ? sanitize_text_field( wp_unslash( $input['applicant_name'] ) ) : '';
	$email    = isset( $input['applicant_email'] ) ? sanitize_text_field( wp_unslash( $input['applicant_email'] ) ) : '';
	$phone    = isset( $input['applicant_phone'] ) ? sanitize_text_field( wp_unslash( $input['applicant_phone'] ) ) : '';
	$link_raw = isset( $input['cv_link'] ) ? trim( (string) wp_unslash( $input['cv_link'] ) ) : '';
	$link     = esc_url_raw( $link_raw );
	$message  = isset( $input['message'] ) ? sanitize_textarea_field( wp_unslash( $input['message'] ) ) : '';

	$job = get_post( $job_id );

	if ( ! $job || 'kajkhoj_job' !== $job->post_type || 'publish' !== $job->post_status || kajkhoj_is_expired( $job_id ) ) {
		$errors['job'] = __( 'This job is not open.', 'kajkhoj' );
	}

	if ( mb_strlen( $name ) < 2 ) {
		$errors['applicant_name'] = __( 'Please give your name.', 'kajkhoj' );
	}

	if ( ! is_email( $email ) ) {
		$errors['applicant_email'] = __( 'That email does not look right.', 'kajkhoj' );
	}

	if ( '' !== $phone ) {
		$digits = preg_replace( '/[^0-9]/', '', $phone );

		if ( strlen( (string) $digits ) < 10 || strlen( (string) $digits ) > 15 ) {
			$errors['applicant_phone'] = __( 'That does not look like a mobile number.', 'kajkhoj' );
		}
	}

	// A link is optional, but if it is there it must be http(s). The raw value is
	// what gets tested: esc_url_raw() quietly turns "javascript:alert(1)" into an
	// empty string, which would look to this function like "no link given".
	if ( '' !== $link_raw && ! preg_match( '#^https?://#i', $link_raw ) ) {
		$errors['cv_link'] = __( 'Use a full http(s) link.', 'kajkhoj' );
	}

	if ( mb_strlen( $message ) < 20 ) {
		$errors['message'] = __( 'A couple of sentences, please.', 'kajkhoj' );
	}

	return array(
		'clean'  => array(
			'job_id'  => $job_id,
			'name'    => $name,
			'email'   => sanitize_email( $email ),
			'phone'   => $phone,
			'link'    => $link,
			'message' => $message,
		),
		'errors' => $errors,
	);
}

/** admin-post handler. */
function kajkhoj_handle_apply(): void {
	$job_id = isset( $_POST['job_id'] ) ? absint( wp_unslash( $_POST['job_id'] ) ) : 0;
	// phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it
	$back = $job_id ? ( get_permalink( $job_id ) ?: home_url( '/' ) ) : home_url( '/' );
	$back = remove_query_arg( array( 'kajkhoj_applied', 'kajkhoj_app_errors' ), $back );

	if ( ! empty( $_POST['kajkhoj_fax'] ) ) {
		wp_safe_redirect( add_query_arg( 'kajkhoj_applied', 'sent', $back ) . '#apply' );
		exit;
	}

	$nonce = isset( $_POST['kajkhoj_apply_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['kajkhoj_apply_nonce'] ) ) : '';

	if ( ! wp_verify_nonce( $nonce, 'kajkhoj_apply' ) ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'kajkhoj_applied'    => 'error',
					'kajkhoj_app_errors' => 'nonce',
				),
				$back
			) . '#apply'
		);
		exit;
	}

	$result = kajkhoj_validate_application( $_POST );

	if ( $result['errors'] ) {
		$code = isset( $result['errors']['job'] ) ? 'closed' : 'fields';

		wp_safe_redirect(
			add_query_arg(
				array(
					'kajkhoj_applied'    => 'error',
					'kajkhoj_app_errors' => $code,
				),
				$back
			) . '#apply'
		);
		exit;
	}

	$clean = $result['clean'];

	$id = wp_insert_post(
		array(
			'post_type'    => 'kajkhoj_application',
			'post_status'  => 'pending',
			'post_title'   => sprintf(
				/* translators: 1: applicant name, 2: job title. */
				__( '%1$s — %2$s', 'kajkhoj' ),
				$clean['name'],
				get_the_title( $clean['job_id'] )
			),
			'post_content' => $clean['message'],
			'meta_input'   => array(
				'_kajkhoj_job_id'   => $clean['job_id'],
				'_kajkhoj_job_name' => get_the_title( $clean['job_id'] ),
				'_kajkhoj_name'     => $clean['name'],
				'_kajkhoj_email'    => $clean['email'],
				'_kajkhoj_phone'    => $clean['phone'],
				'_kajkhoj_cv'       => $clean['link'],
				'_kajkhoj_state'    => 'new',
			),
		),
		true
	);

	if ( is_wp_error( $id ) || ! $id ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'kajkhoj_applied'    => 'error',
					'kajkhoj_app_errors' => 'db',
				),
				$back
			) . '#apply'
		);
		exit;
	}

	do_action( 'kajkhoj_application_created', $id, $clean );

	wp_safe_redirect( add_query_arg( 'kajkhoj_applied', 'sent', $back ) . '#apply' );
	exit;
}
add_action( 'admin_post_kajkhoj_apply', 'kajkhoj_handle_apply' );
add_action( 'admin_post_nopriv_kajkhoj_apply', 'kajkhoj_handle_apply' );

/** Applications for one job. */
function kajkhoj_applications_for( int $job_id, int $limit = 10 ): array {
	return get_posts(
		array(
			'post_type'      => 'kajkhoj_application',
			'post_status'    => array( 'pending', 'private' ),
			'posts_per_page' => $limit,
			'meta_key'       => '_kajkhoj_job_id', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => $job_id, // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
}

/** How many applications are waiting. */
function kajkhoj_pending_application_count(): int {
	$counts = wp_count_posts( 'kajkhoj_application' );

	return isset( $counts->pending ) ? (int) $counts->pending : 0;
}
