<?php
/**
 * Customizer: agency details, hero copy, and the notice above the listing grid.
 *
 * @package Basha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Sanitise: a phone number keeps digits, spaces, +, - and brackets. */
function basha_sanitize_phone( $value ): string {
	$clean = preg_replace( '/[^0-9+()\-\s]/', '', (string) $value );
	$clean = trim( (string) $clean );

	return '' === $clean ? '01XXXXXXXXX' : $clean;
}

/** Sanitise: keep newlines, strip tags. */
function basha_sanitize_textarea( $value ): string {
	return sanitize_textarea_field( (string) $value );
}

/** Register. */
function basha_customize_register( WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_panel(
		'basha_agency',
		array(
			'title'    => __( 'Agency details', 'basha' ),
			'priority' => 30,
		)
	);

	$wp_customize->add_section(
		'basha_contact',
		array(
			'title' => __( 'Contact and hero', 'basha' ),
			'panel' => 'basha_agency',
		)
	);

	$fields = array(
		'basha_hero_title' => array(
			'label'   => __( 'Hero heading', 'basha' ),
			'default' => __( 'Find a place in Chattogram that fits the budget you actually have', 'basha' ),
			'type'    => 'text',
		),
		'basha_hero_text'  => array(
			'label'    => __( 'Hero paragraph', 'basha' ),
			'default'  => __( 'Every listing below is fictional and every price is invented, but the filters work: pick an area, a type and a price, and the results change without a page reload script.', 'basha' ),
			'type'     => 'textarea',
			'sanitize' => 'basha_sanitize_textarea',
		),
		'basha_phone'      => array(
			'label'    => __( 'Office phone', 'basha' ),
			'default'  => '01XXXXXXXXX',
			'type'     => 'text',
			'sanitize' => 'basha_sanitize_phone',
		),
		'basha_address'    => array(
			'label'   => __( 'Office address', 'basha' ),
			'default' => __( 'Demo Tower, Agrabad, Chattogram (demo address)', 'basha' ),
			'type'    => 'text',
		),
		'basha_hours'      => array(
			'label'   => __( 'Opening hours', 'basha' ),
			'default' => __( 'Sat–Thu, 10:00 am – 7:00 pm', 'basha' ),
			'type'    => 'text',
		),
		'basha_notice'     => array(
			'label'    => __( 'Notice above the listings', 'basha' ),
			'default'  => __( 'Demo data: the agency, the properties and the prices are invented for a course project.', 'basha' ),
			'type'     => 'textarea',
			'sanitize' => 'basha_sanitize_textarea',
		),
	);

	foreach ( $fields as $id => $field ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $field['default'],
				'sanitize_callback' => $field['sanitize'] ?? 'sanitize_text_field',
				'transport'         => 'refresh',
			)
		);

		$wp_customize->add_control(
			$id,
			array(
				'label'   => $field['label'],
				'section' => 'basha_contact',
				'type'    => $field['type'],
			)
		);
	}
}
add_action( 'customize_register', 'basha_customize_register' );
