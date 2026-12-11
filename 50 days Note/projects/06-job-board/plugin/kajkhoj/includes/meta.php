<?php
/**
 * Job facts: meta box, sanitiser, helpers.
 *
 * @package Kajkhoj
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The fields the box writes. */
function kajkhoj_meta_fields(): array {
	return array(
		'_kajkhoj_company'    => 'text',
		'_kajkhoj_salary_min' => 'int',
		'_kajkhoj_salary_max' => 'int',
		'_kajkhoj_deadline'   => 'date',
		'_kajkhoj_apply'      => 'email',
		'_kajkhoj_experience' => 'text',
		'_kajkhoj_vacancies'  => 'int',
		'_kajkhoj_remote'     => 'bool',
		'_kajkhoj_reference'  => 'text',
	);
}

/** Meta box. */
function kajkhoj_add_meta_box(): void {
	add_meta_box(
		'kajkhoj_facts',
		__( 'Job facts', 'kajkhoj' ),
		'kajkhoj_render_meta_box',
		'kajkhoj_job',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'kajkhoj_add_meta_box' );

/** The box. */
function kajkhoj_render_meta_box( WP_Post $post ): void {
	wp_nonce_field( 'kajkhoj_save_facts', 'kajkhoj_facts_nonce' );

	$m = static function ( string $key ) use ( $post ): string {
		return (string) get_post_meta( $post->ID, $key, true );
	};
	?>
	<div class="kajkhoj-fields">
		<p>
			<label for="kajkhoj_company"><strong><?php esc_html_e( 'Company', 'kajkhoj' ); ?></strong></label><br>
			<input type="text" class="widefat" id="kajkhoj_company" name="kajkhoj_company" value="<?php echo esc_attr( $m( '_kajkhoj_company' ) ); ?>" placeholder="<?php esc_attr_e( 'Demo Textiles Ltd (fictional)', 'kajkhoj' ); ?>">
		</p>

		<p>
			<label for="kajkhoj_salary_min"><?php esc_html_e( 'Salary from (BDT / month)', 'kajkhoj' ); ?></label>
			<input type="number" min="0" step="500" id="kajkhoj_salary_min" name="kajkhoj_salary_min" value="<?php echo esc_attr( $m( '_kajkhoj_salary_min' ) ); ?>" class="small-text">

			<label for="kajkhoj_salary_max"><?php esc_html_e( 'to', 'kajkhoj' ); ?></label>
			<input type="number" min="0" step="500" id="kajkhoj_salary_max" name="kajkhoj_salary_max" value="<?php echo esc_attr( $m( '_kajkhoj_salary_max' ) ); ?>" class="small-text">
			<span class="description"><?php esc_html_e( 'Leave both empty for "negotiable".', 'kajkhoj' ); ?></span>
		</p>

		<p>
			<label for="kajkhoj_deadline"><strong><?php esc_html_e( 'Apply by', 'kajkhoj' ); ?></strong></label><br>
			<input type="date" id="kajkhoj_deadline" name="kajkhoj_deadline" value="<?php echo esc_attr( $m( '_kajkhoj_deadline' ) ); ?>">
			<span class="description"><?php esc_html_e( 'After this date the job is marked expired automatically.', 'kajkhoj' ); ?></span>
		</p>

		<p>
			<label for="kajkhoj_apply"><?php esc_html_e( 'Applications go to (email)', 'kajkhoj' ); ?></label>
			<input type="email" class="regular-text" id="kajkhoj_apply" name="kajkhoj_apply" value="<?php echo esc_attr( $m( '_kajkhoj_apply' ) ); ?>" placeholder="jobs@example.com">
		</p>

		<p>
			<label for="kajkhoj_experience"><?php esc_html_e( 'Experience', 'kajkhoj' ); ?></label>
			<input type="text" id="kajkhoj_experience" name="kajkhoj_experience" value="<?php echo esc_attr( $m( '_kajkhoj_experience' ) ); ?>" placeholder="2–4 years" class="regular-text">

			<label for="kajkhoj_vacancies"><?php esc_html_e( 'Vacancies', 'kajkhoj' ); ?></label>
			<input type="number" min="1" max="99" id="kajkhoj_vacancies" name="kajkhoj_vacancies" value="<?php echo esc_attr( $m( '_kajkhoj_vacancies' ) ); ?>" class="small-text">
		</p>

		<p>
			<label>
				<input type="checkbox" name="kajkhoj_remote" value="1" <?php checked( '1', $m( '_kajkhoj_remote' ) ); ?>>
				<?php esc_html_e( 'Remote-friendly', 'kajkhoj' ); ?>
			</label>
		</p>

		<p>
			<label for="kajkhoj_reference"><?php esc_html_e( 'Reference', 'kajkhoj' ); ?></label>
			<input type="text" id="kajkhoj_reference" name="kajkhoj_reference" value="<?php echo esc_attr( $m( '_kajkhoj_reference' ) ); ?>" class="small-text" placeholder="KJ-XXXX">
		</p>
	</div>
	<?php
}

/** Save. Nonce → autosave → capability → sanitise → store. */
function kajkhoj_save_meta( int $post_id ): void {
	$nonce = isset( $_POST['kajkhoj_facts_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['kajkhoj_facts_nonce'] ) ) : '';

	if ( '' === $nonce || ! wp_verify_nonce( $nonce, 'kajkhoj_save_facts' ) ) {
		return;
	}

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$company = isset( $_POST['kajkhoj_company'] ) ? sanitize_text_field( wp_unslash( $_POST['kajkhoj_company'] ) ) : '';
	update_post_meta( $post_id, '_kajkhoj_company', $company );

	$min = isset( $_POST['kajkhoj_salary_min'] ) ? max( 0, (int) wp_unslash( $_POST['kajkhoj_salary_min'] ) ) : 0;
	$max = isset( $_POST['kajkhoj_salary_max'] ) ? max( 0, (int) wp_unslash( $_POST['kajkhoj_salary_max'] ) ) : 0;

	// A range typed backwards is a typo, not an instruction: order it.
	if ( $min > 0 && $max > 0 && $min > $max ) {
		$swap = $min;
		$min  = $max;
		$max  = $swap;
	}

	update_post_meta( $post_id, '_kajkhoj_salary_min', $min );
	update_post_meta( $post_id, '_kajkhoj_salary_max', $max );

	$deadline = isset( $_POST['kajkhoj_deadline'] ) ? sanitize_text_field( wp_unslash( $_POST['kajkhoj_deadline'] ) ) : '';
	update_post_meta( $post_id, '_kajkhoj_deadline', preg_match( '/^\d{4}-\d{2}-\d{2}$/', $deadline ) ? $deadline : '' );

	$apply = isset( $_POST['kajkhoj_apply'] ) ? sanitize_email( wp_unslash( $_POST['kajkhoj_apply'] ) ) : '';
	update_post_meta( $post_id, '_kajkhoj_apply', is_email( $apply ) ? $apply : '' );

	$experience = isset( $_POST['kajkhoj_experience'] ) ? sanitize_text_field( wp_unslash( $_POST['kajkhoj_experience'] ) ) : '';
	update_post_meta( $post_id, '_kajkhoj_experience', $experience );

	$vacancies = isset( $_POST['kajkhoj_vacancies'] ) ? min( 99, max( 1, (int) wp_unslash( $_POST['kajkhoj_vacancies'] ) ) ) : 1;
	update_post_meta( $post_id, '_kajkhoj_vacancies', $vacancies );

	update_post_meta( $post_id, '_kajkhoj_remote', isset( $_POST['kajkhoj_remote'] ) ? '1' : '0' );

	$reference = isset( $_POST['kajkhoj_reference'] ) ? sanitize_text_field( wp_unslash( $_POST['kajkhoj_reference'] ) ) : '';

	if ( '' === $reference ) {
		$reference = kajkhoj_new_reference();
	}

	update_post_meta( $post_id, '_kajkhoj_reference', $reference );
}
add_action( 'save_post_kajkhoj_job', 'kajkhoj_save_meta' );

/** KJ-XXXX, no ambiguous characters. */
function kajkhoj_new_reference(): string {
	$alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
	$out      = '';
	$max      = strlen( $alphabet ) - 1;

	for ( $i = 0; $i < 4; $i++ ) {
		$out .= $alphabet[ wp_rand( 0, $max ) ];
	}

	return 'KJ-' . $out;
}

/** Register meta for REST / the block editor. */
function kajkhoj_register_meta(): void {
	$map = array(
		'_kajkhoj_company'    => 'string',
		'_kajkhoj_salary_min' => 'integer',
		'_kajkhoj_salary_max' => 'integer',
		'_kajkhoj_deadline'   => 'string',
		'_kajkhoj_apply'      => 'string',
		'_kajkhoj_experience' => 'string',
		'_kajkhoj_vacancies'  => 'integer',
		'_kajkhoj_remote'     => 'string',
		'_kajkhoj_reference'  => 'string',
	);

	foreach ( $map as $key => $type ) {
		register_post_meta(
			'kajkhoj_job',
			$key,
			array(
				'type'              => $type,
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'integer' === $type ? 'absint' : 'sanitize_text_field',
				'auth_callback'     => static function (): bool {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}
}
add_action( 'init', 'kajkhoj_register_meta' );

/** Salary as a human line: "৳25,000 – ৳35,000 / month", or "Negotiable". */
function kajkhoj_salary_line( int $job_id ): string {
	$min = (int) get_post_meta( $job_id, '_kajkhoj_salary_min', true );
	$max = (int) get_post_meta( $job_id, '_kajkhoj_salary_max', true );

	if ( $min <= 0 && $max <= 0 ) {
		return __( 'Negotiable', 'kajkhoj' );
	}

	if ( $min > 0 && $max > 0 && $min !== $max ) {
		return sprintf(
			/* translators: 1: minimum salary, 2: maximum salary. */
			__( '৳%1$s – ৳%2$s / month', 'kajkhoj' ),
			number_format_i18n( $min ),
			number_format_i18n( $max )
		);
	}

	$single = max( $min, $max );

	return sprintf(
		/* translators: %s: salary. */
		__( '৳%s / month', 'kajkhoj' ),
		number_format_i18n( $single )
	);
}

/** Days until the deadline. Negative when it has passed; null when unset. */
function kajkhoj_days_left( int $job_id ): ?int {
	$deadline = (string) get_post_meta( $job_id, '_kajkhoj_deadline', true );

	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $deadline ) ) {
		return null;
	}

	$tz   = wp_timezone();
	$end  = new DateTimeImmutable( $deadline . ' 23:59:59', $tz );
	$now  = new DateTimeImmutable( 'now', $tz );
	$diff = $now->diff( $end );

	$days = (int) $diff->days;

	return $diff->invert ? -$days : $days;
}

/** Has this job's deadline passed? A job with no deadline never expires. */
function kajkhoj_is_expired( int $job_id ): bool {
	$days = kajkhoj_days_left( $job_id );

	return ( null !== $days ) && $days < 0;
}

/** Deadline as the board writes it: "Closes 3 March 2027". */
function kajkhoj_deadline_line( int $job_id ): string {
	$deadline = (string) get_post_meta( $job_id, '_kajkhoj_deadline', true );

	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $deadline ) ) {
		return __( 'No closing date', 'kajkhoj' );
	}

	$days = kajkhoj_days_left( $job_id );

	if ( null !== $days && $days < 0 ) {
		return sprintf(
			/* translators: %s: date. */
			__( 'Closed on %s', 'kajkhoj' ),
			wp_date( 'j F Y', strtotime( $deadline ) )
		);
	}

	if ( 0 === $days ) {
		return __( 'Closes today', 'kajkhoj' );
	}

	return sprintf(
		/* translators: 1: date, 2: number of days. */
		_n( 'Closes %1$s (%2$d day left)', 'Closes %1$s (%2$d days left)', (int) $days, 'kajkhoj' ),
		wp_date( 'j M Y', strtotime( $deadline ) ),
		(int) $days
	);
}
