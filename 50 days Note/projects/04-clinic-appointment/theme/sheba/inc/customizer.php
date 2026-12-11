<?php
/**
 * Customizer: clinic contact details and hero copy.
 *
 * @package Sheba
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register. */
function sheba_customize_register( WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_section(
		'sheba_clinic',
		array(
			'title'       => __( 'Clinic details', 'sheba' ),
			'description' => __( 'Shown in the top bar, the hero and the footer.', 'sheba' ),
			'priority'    => 26,
		)
	);

	$fields = array(
		'sheba_hero_title' => array( __( 'Hero heading', 'sheba' ), 'text', 'sanitize_text_field', __( 'Empty uses the site title.', 'sheba' ) ),
		'sheba_hero_text'  => array( __( 'Hero paragraph', 'sheba' ), 'textarea', 'sanitize_textarea_field', '' ),
		'sheba_phone'      => array( __( 'Appointment phone', 'sheba' ), 'text', 'sheba_sanitize_phone', __( 'Digits and a leading + only.', 'sheba' ) ),
		'sheba_address'    => array( __( 'Address', 'sheba' ), 'text', 'sanitize_text_field', '' ),
		'sheba_hours'      => array( __( 'Opening line', 'sheba' ), 'text', 'sanitize_text_field', __( 'e.g. Sat–Thu, 9:00 am – 8:00 pm', 'sheba' ) ),
		'sheba_emergency'  => array( __( 'Emergency note', 'sheba' ), 'text', 'sanitize_text_field', __( 'Shown in the top bar. Leave empty to hide.', 'sheba' ) ),
	);

	foreach ( $fields as $id => $field ) {
		list( $label, $type, $sanitize, $help ) = $field;

		$wp_customize->add_setting(
			$id,
			array(
				'default'           => '',
				'sanitize_callback' => $sanitize,
				'transport'         => 'refresh',
			)
		);

		$wp_customize->add_control(
			$id,
			array(
				'label'       => $label,
				'description' => $help,
				'section'     => 'sheba_clinic',
				'type'        => $type,
			)
		);
	}
}
add_action( 'customize_register', 'sheba_customize_register' );

/** Phone sanitizer: keep a leading + and digits, else fall back to the sample. */
function sheba_sanitize_phone( $value ): string {
	$value = is_string( $value ) ? trim( $value ) : '';
	$plus  = str_starts_with( $value, '+' ) ? '+' : '';
	$clean = $plus . preg_replace( '/[^0-9]/', '', $value );

	return strlen( preg_replace( '/[^0-9]/', '', $clean ) ) >= 6 ? $clean : '01XXXXXXXXX';
}
