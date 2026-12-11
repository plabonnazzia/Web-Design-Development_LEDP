<?php
/**
 * Admin feedback — the small touches that make a plugin feel finished.
 *
 * 1. A dashboard notice after activation pointing at the settings page.
 * 2. An "Enquiries" column marker so unread-looking rows stand out.
 *
 * Both are dismissible and capability-checked.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One-time activation notice (stored as a transient so it never nags).
 */
function day48_kit_activation_notice(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	if ( ! get_transient( 'day48_kit_activated' ) ) {
		return;
	}

	delete_transient( 'day48_kit_activated' );

	$url = admin_url( 'options-general.php?page=day48-kit' );
	?>
	<div class="notice notice-success is-dismissible">
		<p>
			<?php
			printf(
				/* translators: %s: settings page URL. */
				wp_kses_post( __( 'Day 48 Kit is active. <a href="%s">Open the settings</a> and add <code>[day48_enquiry]</code> to a page.', 'day48-kit' ) ),
				esc_url( $url )
			);
			?>
		</p>
	</div>
	<?php
}
add_action( 'admin_notices', 'day48_kit_activation_notice' );

/**
 * Set the transient on activation (hooked from the main file's activate function
 * indirectly: simplest is to set it here on first admin_init after activation).
 */
function day48_kit_maybe_set_activation_flag(): void {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	$option = get_option( DAY48_KIT_OPTION, null );
	if ( null === $option ) {
		return;
	}

	// Flag is set by the activation hook via update_option(); this guards
	// against re-flagging on every request.
	if ( ! get_option( 'day48_kit_flag_set' ) ) {
		update_option( 'day48_kit_flag_set', 1 );
		set_transient( 'day48_kit_activated', 1, 60 );
	}
}
add_action( 'admin_init', 'day48_kit_maybe_set_activation_flag' );
