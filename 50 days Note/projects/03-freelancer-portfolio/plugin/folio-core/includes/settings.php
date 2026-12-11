<?php
/**
 * Settings API: one page, five fields, one option.
 *
 * This is the piece project 01 and 02 do not have, and it is the one most
 * tutorials get wrong. The rules followed here:
 *   1. register_setting() with a sanitize_callback — always, no exceptions;
 *   2. settings_fields() prints the nonce and the option-group hidden input;
 *   3. every field has a real label, not a placeholder;
 *   4. the capability is checked on the page AND WordPress checks it on save
 *      through the settings page's capability.
 *
 * @package FolioCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FOLIO_CORE_SETTINGS_GROUP = 'folio_core_settings_group';

/** Add the page under Portfolio. */
function folio_core_settings_menu(): void {
	add_submenu_page(
		'edit.php?post_type=folio_project',
		__( 'Folio settings', 'folio-core' ),
		__( 'Settings', 'folio-core' ),
		'manage_options',
		'folio-settings',
		'folio_core_render_settings_page'
	);
}
add_action( 'admin_menu', 'folio_core_settings_menu' );

/** Register the option, the sections and the fields. */
function folio_core_register_settings(): void {
	register_setting(
		FOLIO_CORE_SETTINGS_GROUP,
		'folio_core_settings',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'folio_core_sanitize_settings',
			'default'           => array(),
			'show_in_rest'      => false, // Nothing public reads these.
		)
	);

	add_settings_section(
		'folio_core_enquiries',
		__( 'Enquiries', 'folio-core' ),
		static function (): void {
			echo '<p>' . esc_html__( 'Controls the contact form and where replies go.', 'folio-core' ) . '</p>';
		},
		'folio-settings'
	);

	add_settings_field(
		'recipient',
		__( 'Send replies to', 'folio-core' ),
		'folio_core_field_recipient',
		'folio-settings',
		'folio_core_enquiries'
	);

	add_settings_field(
		'enquiries_open',
		__( 'Accept enquiries', 'folio-core' ),
		'folio_core_field_enquiries_open',
		'folio-settings',
		'folio_core_enquiries'
	);

	add_settings_field(
		'min_length',
		__( 'Minimum message length', 'folio-core' ),
		'folio_core_field_min_length',
		'folio-settings',
		'folio_core_enquiries'
	);

	add_settings_field(
		'thank_you_text',
		__( 'Thank-you message', 'folio-core' ),
		'folio_core_field_thank_you',
		'folio-settings',
		'folio_core_enquiries'
	);

	add_settings_section(
		'folio_core_availability',
		__( 'Availability badge', 'folio-core' ),
		static function (): void {
			echo '<p>' . esc_html__( 'The badge in the site header. Turn it off when you stop taking work.', 'folio-core' ) . '</p>';
		},
		'folio-settings'
	);

	add_settings_field(
		'available',
		__( 'Show the badge', 'folio-core' ),
		'folio_core_field_available',
		'folio-settings',
		'folio_core_availability'
	);

	add_settings_field(
		'availability',
		__( 'Badge text', 'folio-core' ),
		'folio_core_field_availability',
		'folio-settings',
		'folio_core_availability'
	);
}
add_action( 'admin_init', 'folio_core_register_settings' );

/**
 * Sanitise the whole settings array.
 *
 * Returns the *previous* value for any field that fails validation, so a typo in
 * the recipient address cannot blank it out.
 */
function folio_core_sanitize_settings( $input ): array {
	$previous = get_option( 'folio_core_settings', array() );
	$previous = is_array( $previous ) ? $previous : array();
	$input    = is_array( $input ) ? $input : array();
	$clean    = $previous;

	// recipient: must be a real email, or keep the old one.
	if ( isset( $input['recipient'] ) ) {
		$email = sanitize_email( (string) $input['recipient'] );

		if ( is_email( $email ) ) {
			$clean['recipient'] = $email;
		} elseif ( function_exists( 'add_settings_error' ) ) {
			// add_settings_error() is admin-only (wp-admin/includes/template.php).
			// A sanitize_callback can be run outside wp-admin — a WP-CLI import,
			// a REST call, a unit test — and an unguarded call fatals there.
			add_settings_error(
				'folio_core_settings',
				'recipient',
				__( 'That email address was not valid, so the previous one was kept.', 'folio-core' ),
				'error'
			);
		}
	}

	// Booleans: a checkbox that is absent means off.
	$clean['enquiries_open'] = ! empty( $input['enquiries_open'] ) ? '1' : '0';
	$clean['available']      = ! empty( $input['available'] ) ? '1' : '0';

	// min_length: clamp to a sane range instead of trusting the number input.
	$min                 = isset( $input['min_length'] ) ? absint( $input['min_length'] ) : 30;
	$clean['min_length'] = max( 10, min( 2000, $min ) );

	// Text: plain text, with a length cap.
	if ( isset( $input['thank_you_text'] ) ) {
		$clean['thank_you_text'] = mb_substr( sanitize_textarea_field( (string) $input['thank_you_text'] ), 0, 400 );
	}

	if ( isset( $input['availability'] ) ) {
		$clean['availability'] = mb_substr( sanitize_text_field( (string) $input['availability'] ), 0, 120 );
	}

	return $clean;
}

/** Field: recipient. */
function folio_core_field_recipient(): void {
	$value = (string) folio_core_setting( 'recipient', get_option( 'admin_email' ) );
	?>
	<input type="email" class="regular-text" id="folio_recipient" name="folio_core_settings[recipient]"
		value="<?php echo esc_attr( $value ); ?>" required>
	<p class="description">
		<?php esc_html_e( 'Every enquiry is stored in the database regardless. This address is used if you wire up an email notification.', 'folio-core' ); ?>
	</p>
	<?php
}

/** Field: enquiries open. */
function folio_core_field_enquiries_open(): void {
	$value = '1' === (string) folio_core_setting( 'enquiries_open', '1' );
	?>
	<label for="folio_enquiries_open">
		<input type="checkbox" id="folio_enquiries_open" name="folio_core_settings[enquiries_open]" value="1" <?php checked( $value ); ?>>
		<?php esc_html_e( 'Accept new enquiries from the contact form', 'folio-core' ); ?>
	</label>
	<?php
}

/** Field: minimum message length. */
function folio_core_field_min_length(): void {
	$value = (int) folio_core_setting( 'min_length', 30 );
	?>
	<input type="number" class="small-text" id="folio_min_length" name="folio_core_settings[min_length]"
		value="<?php echo esc_attr( (string) $value ); ?>" min="10" max="2000" step="5">
	<p class="description"><?php esc_html_e( 'Characters. Short enquiries are usually "hi" — a floor of 30–50 filters them out.', 'folio-core' ); ?></p>
	<?php
}

/** Field: thank-you text. */
function folio_core_field_thank_you(): void {
	$value = (string) folio_core_setting( 'thank_you_text', '' );
	?>
	<textarea class="large-text" rows="2" id="folio_thank_you" name="folio_core_settings[thank_you_text]"><?php echo esc_textarea( $value ); ?></textarea>
	<?php
}

/** Field: show the availability badge. */
function folio_core_field_available(): void {
	$value = '1' === (string) folio_core_setting( 'available', '1' );
	?>
	<label for="folio_available">
		<input type="checkbox" id="folio_available" name="folio_core_settings[available]" value="1" <?php checked( $value ); ?>>
		<?php esc_html_e( 'Show "available for work" in the header', 'folio-core' ); ?>
	</label>
	<?php
}

/** Field: badge text. */
function folio_core_field_availability(): void {
	$value = (string) folio_core_setting( 'availability', '' );
	?>
	<input type="text" class="regular-text" id="folio_availability" name="folio_core_settings[availability]"
		value="<?php echo esc_attr( $value ); ?>" maxlength="120">
	<?php
}

/** The page itself. */
function folio_core_render_settings_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to change these settings.', 'folio-core' ) );
	}

	$new = folio_core_count_new();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Folio settings', 'folio-core' ); ?></h1>

		<?php settings_errors( 'folio_core_settings' ); ?>

		<?php if ( $new > 0 ) : ?>
			<div class="notice notice-info inline">
				<p>
					<?php
					printf(
						/* translators: %d: number of unread enquiries. */
						esc_html( _n( '%d unread enquiry is waiting.', '%d unread enquiries are waiting.', $new, 'folio-core' ) ),
						(int) $new
					);
					?>
					<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=folio_project&page=folio-enquiries' ) ); ?>">
						<?php esc_html_e( 'Open the inbox', 'folio-core' ); ?>
					</a>
				</p>
			</div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
			<?php
			settings_fields( FOLIO_CORE_SETTINGS_GROUP );
			do_settings_sections( 'folio-settings' );
			submit_button( __( 'Save settings', 'folio-core' ) );
			?>
		</form>
	</div>
	<?php
}
