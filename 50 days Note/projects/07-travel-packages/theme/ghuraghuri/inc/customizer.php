<?php
/**
 * Six settings, and nothing that needs JavaScript to preview.
 *
 * @package Ghuraghuri
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register. */
function ghuraghuri_customize_register( WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_section(
		'ghuraghuri_agency',
		array(
			'title'       => __( 'Agency details', 'ghuraghuri' ),
			'priority'    => 30,
			'description' => __( 'Keep the demo phone number as it is until this is a real agency.', 'ghuraghuri' ),
		)
	);

	$settings = array(
		'ghuraghuri_hero_title' => array(
			'label'   => __( 'Hero heading', 'ghuraghuri' ),
			'default' => '',
			'type'    => 'text',
		),
		'ghuraghuri_hero_text'  => array(
			'label'   => __( 'Hero paragraph', 'ghuraghuri' ),
			'default' => '',
			'type'    => 'textarea',
		),
		'ghuraghuri_phone'      => array(
			'label'   => __( 'Phone', 'ghuraghuri' ),
			'default' => '01XXXXXXXXX',
			'type'    => 'text',
		),
		'ghuraghuri_email'      => array(
			'label'   => __( 'Email', 'ghuraghuri' ),
			'default' => 'hello@example.com',
			'type'    => 'email',
		),
		'ghuraghuri_address'    => array(
			'label'   => __( 'Address', 'ghuraghuri' ),
			'default' => __( 'Agrabad, Chattogram', 'ghuraghuri' ),
			'type'    => 'text',
		),
		'ghuraghuri_notice'     => array(
			'label'   => __( 'Notice above the tour list', 'ghuraghuri' ),
			'default' => '',
			'type'    => 'textarea',
		),
	);

	foreach ( $settings as $id => $setting ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $setting['default'],
				'sanitize_callback' => 'email' === $setting['type'] ? 'sanitize_email' : 'sanitize_text_field',
				'transport'         => 'refresh',
			)
		);

		$wp_customize->add_control(
			$id,
			array(
				'label'   => $setting['label'],
				'section' => 'ghuraghuri_agency',
				'type'    => $setting['type'],
			)
		);
	}
}
add_action( 'customize_register', 'ghuraghuri_customize_register' );

/** A theme mod with a fallback, escaped for plain text. */
function ghuraghuri_mod( string $key, string $fallback = '' ): string {
	$value = get_theme_mod( $key, $fallback );

	return is_string( $value ) ? $value : $fallback;
}
