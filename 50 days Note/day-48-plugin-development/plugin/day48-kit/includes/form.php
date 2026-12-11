<?php
/**
 * Front-end form: shortcode + admin_post handler.
 *
 * The handler is the security-critical part:
 *   nonce → validation → storage → redirect + exit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Private CPT that stores submissions.
 *
 * `public => false` + `exclude_from_search` means enquiries never leak to the
 * front end, but the site owner gets a familiar list table in the dashboard.
 */
function day48_kit_register_enquiry_cpt(): void {
	register_post_type(
		'day48_enquiry',
		array(
			'labels'              => array(
				'name'          => __( 'Enquiries', 'day48-kit' ),
				'singular_name' => __( 'Enquiry', 'day48-kit' ),
				'edit_item'     => __( 'View enquiry', 'day48-kit' ),
				'search_items'  => __( 'Search enquiries', 'day48-kit' ),
				'not_found'     => __( 'No enquiries yet.', 'day48-kit' ),
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'menu_icon'           => 'dashicons-email-alt',
			'capability_type'     => 'post',
			'map_meta_cap'        => true,
			'supports'            => array( 'title', 'editor' ),
			'has_archive'         => false,
			'rewrite'             => false,
		)
	);
}
add_action( 'init', 'day48_kit_register_enquiry_cpt' );

/**
 * [day48_enquiry] — the public form.
 *
 * @return string
 */
function day48_kit_shortcode_form(): string {
	$options = day48_kit_get_settings();
	$status  = isset( $_GET['day48_status'] ) ? sanitize_key( wp_unslash( $_GET['day48_status'] ) ) : '';

	$messages = array(
		'sent'  => __( 'Thank you — your enquiry was received (demo).', 'day48-kit' ),
		'error' => __( 'Please fill in all required fields with a valid email address.', 'day48-kit' ),
	);

	ob_start();

	if ( isset( $messages[ $status ] ) ) {
		$class = ( 'sent' === $status ) ? 'notice-success' : 'notice-error';
		printf(
			'<div class="notice %1$s" role="status"><p>%2$s</p></div>',
			esc_attr( $class ),
			esc_html( $messages[ $status ] )
		);
	}
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="day48-form">
		<input type="hidden" name="action" value="day48_submit_enquiry">
		<?php wp_nonce_field( 'day48_submit_enquiry', 'day48_nonce' ); ?>

		<p>
			<label for="day48_name"><?php esc_html_e( 'Your name', 'day48-kit' ); ?> *</label>
			<input type="text" id="day48_name" name="day48_name" required maxlength="120">
		</p>
		<p>
			<label for="day48_email"><?php esc_html_e( 'Your email', 'day48-kit' ); ?> *</label>
			<input type="email" id="day48_email" name="day48_email" required maxlength="190">
		</p>
		<?php if ( 1 === (int) $options['show_phone'] ) : ?>
			<p>
				<label for="day48_phone"><?php esc_html_e( 'Phone (optional)', 'day48-kit' ); ?></label>
				<input type="tel" id="day48_phone" name="day48_phone" maxlength="15"
				       placeholder="01XXXXXXXXX">
			</p>
		<?php endif; ?>
		<p>
			<label for="day48_message"><?php esc_html_e( 'Message', 'day48-kit' ); ?> *</label>
			<textarea id="day48_message" name="day48_message" rows="4" required maxlength="1000"></textarea>
		</p>

		<p>
			<button type="submit" class="button"><?php esc_html_e( 'Send enquiry', 'day48-kit' ); ?></button>
		</p>
		<p class="day48-note">
			<em><?php esc_html_e( 'Demo form: the enquiry is stored in the dashboard, not emailed.', 'day48-kit' ); ?></em>
		</p>
	</form>
	<?php

	return (string) ob_get_clean();
}
add_shortcode( 'day48_enquiry', 'day48_kit_shortcode_form' );

/**
 * Handle the submission — logged-in users.
 */
function day48_kit_handle_submission(): void {
	// 1. Nonce: dies with a 403 if forged, which is the correct behaviour
	check_admin_referer( 'day48_submit_enquiry', 'day48_nonce' );

	$redirect = wp_get_referer() ?: home_url( '/' );

	// 2. Collect + sanitise
	$name    = isset( $_POST['day48_name'] ) ? sanitize_text_field( wp_unslash( $_POST['day48_name'] ) ) : '';
	$email   = isset( $_POST['day48_email'] ) ? sanitize_email( wp_unslash( $_POST['day48_email'] ) ) : '';
	$phone   = isset( $_POST['day48_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['day48_phone'] ) ) : '';
	$message = isset( $_POST['day48_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['day48_message'] ) ) : '';

	// 3. Validate (server-side; the HTML `required` attribute is UX only)
	if ( '' === $name || '' === $message || ! is_email( $email ) ) {
		wp_safe_redirect( add_query_arg( 'day48_status', 'error', $redirect ) );
		exit;
	}

	// 4. Store as a private CPT entry — title stays short, full text in content
	$post_id = wp_insert_post(
		array(
			'post_type'    => 'day48_enquiry',
			'post_status'  => 'private',
			'post_title'   => sprintf(
				/* translators: 1: sender name, 2: date. */
				__( 'Enquiry from %1$s (%2$s)', 'day48-kit' ),
				$name,
				wp_date( 'Y-m-d H:i' )
			),
			'post_content' => $message,
			'meta_input'   => array(
				'_day48_name'    => $name,
				'_day48_email'   => $email,
				'_day48_phone'   => $phone,
				'_day48_ip_hash' => wp_hash( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' ),
			),
		),
		true
	);

	if ( is_wp_error( $post_id ) ) {
		wp_safe_redirect( add_query_arg( 'day48_status', 'error', $redirect ) );
		exit;
	}

	// 5. Redirect + exit: without exit(), PHP may continue and print twice
	wp_safe_redirect( add_query_arg( 'day48_status', 'sent', $redirect ) );
	exit;
}
add_action( 'admin_post_day48_submit_enquiry', 'day48_kit_handle_submission' );
// The nopriv variant is REQUIRED for logged-out visitors — omitting it is the classic bug.
add_action( 'admin_post_nopriv_day48_submit_enquiry', 'day48_kit_handle_submission' );
