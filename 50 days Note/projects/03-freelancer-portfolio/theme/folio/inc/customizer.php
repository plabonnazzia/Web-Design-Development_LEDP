<?php
/**
 * Customizer: four settings, each sanitised.
 *
 * @package Folio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the section and its four settings. */
function folio_customize_register( WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_section(
		'folio_intro',
		array(
			'title'       => __( 'Intro and contact', 'folio' ),
			'description' => __( 'The hero text and the contact details in the footer.', 'folio' ),
			'priority'    => 25,
		)
	);

	$fields = array(
		'folio_hero_title'  => array(
			'label'    => __( 'Hero heading', 'folio' ),
			'type'     => 'text',
			'sanitize' => 'sanitize_text_field',
			'help'     => __( 'Leave empty to use the site title.', 'folio' ),
		),
		'folio_hero_text'   => array(
			'label'    => __( 'Hero paragraph', 'folio' ),
			'type'     => 'textarea',
			'sanitize' => 'sanitize_textarea_field',
			'help'     => '',
		),
		'folio_footer_text' => array(
			'label'    => __( 'Footer line', 'folio' ),
			'type'     => 'textarea',
			'sanitize' => 'sanitize_textarea_field',
			'help'     => '',
		),
		'folio_email'       => array(
			'label'    => __( 'Contact email', 'folio' ),
			'type'     => 'email',
			'sanitize' => 'sanitize_email',
			'help'     => __( 'Used in the footer and the "prefer email?" line.', 'folio' ),
		),
		'folio_location'    => array(
			'label'    => __( 'Location', 'folio' ),
			'type'     => 'text',
			'sanitize' => 'sanitize_text_field',
			'help'     => '',
		),
	);

	foreach ( $fields as $id => $field ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => '',
				'sanitize_callback' => $field['sanitize'],
				'transport'         => 'refresh',
			)
		);

		$wp_customize->add_control(
			$id,
			array(
				'label'       => $field['label'],
				'description' => $field['help'],
				'section'     => 'folio_intro',
				'type'        => $field['type'],
			)
		);
	}
}
add_action( 'customize_register', 'folio_customize_register' );
