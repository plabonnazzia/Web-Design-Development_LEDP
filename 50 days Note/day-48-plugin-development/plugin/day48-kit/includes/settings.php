<?php
/**
 * Settings API — one option array, one sanitiser, one page under Settings.
 *
 * The Settings API handles: nonce (via settings_fields), capability check
 * (manage_options on the options page), sanitisation (our callback) and the
 * "Settings saved" feedback (?settings-updated=1).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the setting, the section and the two fields.
 */
function day48_kit_register_settings(): void {
	register_setting(
		'day48_kit_group',
		DAY48_KIT_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'day48_kit_sanitize_settings',
			'default'           => array(
				'recipient_email' => '',
				'show_phone'      => 1,
			),
			'show_in_rest'      => false, // keep settings out of the public REST surface
		)
	);

	add_settings_section(
		'day48_kit_main',
		__( 'Enquiry form settings', 'day48-kit' ),
		'day48_kit_section_intro',
		'day48-kit'
	);

	add_settings_field(
		'day48_recipient_email',
		__( 'Notification email', 'day48-kit' ),
		'day48_kit_field_email',
		'day48-kit',
		'day48_kit_main',
		array( 'label_for' => 'day48_recipient_email' )
	);

	add_settings_field(
		'day48_show_phone',
		__( 'Show the phone field', 'day48-kit' ),
		'day48_kit_field_phone_toggle',
		'day48-kit',
		'day48_kit_main'
	);
}
add_action( 'admin_init', 'day48_kit_register_settings' );

/**
 * Section description.
 */
function day48_kit_section_intro(): void {
	echo '<p>' . esc_html__( 'Controls the [day48_enquiry] shortcode. Demo plugin — no emails are actually sent.', 'day48-kit' ) . '</p>';
}

/**
 * Email field.
 */
function day48_kit_field_email(): void {
	$options = day48_kit_get_settings();
	?>
	<input type="email"
	       id="day48_recipient_email"
	       name="<?php echo esc_attr( DAY48_KIT_OPTION ); ?>[recipient_email]"
	       value="<?php echo esc_attr( $options['recipient_email'] ); ?>"
	       class="regular-text"
	       placeholder="demo@example.com">
	<p class="description">
		<?php esc_html_e( 'Stored only — this demo never sends mail (mail() is unreliable on local installs).', 'day48-kit' ); ?>
	</p>
	<?php
}

/**
 * Checkbox field.
 */
function day48_kit_field_phone_toggle(): void {
	$options = day48_kit_get_settings();
	?>
	<label>
		<input type="checkbox"
		       name="<?php echo esc_attr( DAY48_KIT_OPTION ); ?>[show_phone]"
		       value="1"
		       <?php checked( (int) $options['show_phone'], 1 ); ?>>
		<?php esc_html_e( 'Ask for a phone number', 'day48-kit' ); ?>
	</label>
	<?php
}

/**
 * Sanitise the whole option array. Every key must be handled explicitly —
 * an unknown key is dropped, not passed through.
 *
 * @param mixed $input Raw input from the settings form.
 * @return array
 */
function day48_kit_sanitize_settings( $input ): array {
	$input = is_array( $input ) ? $input : array();

	$email = isset( $input['recipient_email'] ) ? sanitize_email( wp_unslash( $input['recipient_email'] ) ) : '';
	if ( '' !== $email && ! is_email( $email ) ) {
		add_settings_error(
			DAY48_KIT_OPTION,
			'day48_bad_email',
			__( 'That email address is not valid — the previous value was kept.', 'day48-kit' ),
			'error'
		);
		$email = (string) ( day48_kit_get_settings()['recipient_email'] ?? '' );
	}

	return array(
		'recipient_email' => $email,
		'show_phone'      => isset( $input['show_phone'] ) ? 1 : 0,
	);
}

/**
 * Read the settings with defaults applied.
 *
 * @return array{recipient_email:string,show_phone:int}
 */
function day48_kit_get_settings(): array {
	$stored = get_option( DAY48_KIT_OPTION, array() );
	$stored = is_array( $stored ) ? $stored : array();

	return array(
		'recipient_email' => (string) ( $stored['recipient_email'] ?? get_option( 'admin_email' ) ),
		'show_phone'      => isset( $stored['show_phone'] ) ? (int) $stored['show_phone'] : 1,
	);
}

/**
 * Add the settings page under Settings.
 */
function day48_kit_add_settings_page(): void {
	add_options_page(
		__( 'Day 48 demo settings', 'day48-kit' ),
		__( 'Day 48 demo', 'day48-kit' ),
		'manage_options',
		'day48-kit',
		'day48_kit_render_settings_page'
	);
}
add_action( 'admin_menu', 'day48_kit_add_settings_page' );

/**
 * Render the page. settings_fields() prints the nonce + action; do Settings API
 * pages *only* through these functions, never with a hand-written <form>.
 */
function day48_kit_render_settings_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return; // belt and braces: add_options_page already gates the menu
	}
	?>
	<div class="wrap">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
		<form action="options.php" method="post">
			<?php
			settings_fields( 'day48_kit_group' );
			do_settings_sections( 'day48-kit' );
			submit_button( __( 'Save settings', 'day48-kit' ) );
			?>
		</form>

		<h2><?php esc_html_e( 'How to use', 'day48-kit' ); ?></h2>
		<p>
			<?php
			printf(
				/* translators: %s: shortcode name in code tags. */
				esc_html__( 'Add %s to any page or post to show the enquiry form.', 'day48-kit' ),
				'<code>[day48_enquiry]</code>'
			);
			?>
		</p>
	</div>
	<?php
}
