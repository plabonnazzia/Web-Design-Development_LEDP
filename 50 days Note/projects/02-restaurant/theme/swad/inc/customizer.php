<?php
/**
 * Customizer: five settings, each with a sanitize callback.
 *
 * A setting without a sanitize_callback is a stored-XSS invitation, so there are
 * no unsanitised settings in this file — including the two free-text ones.
 *
 * @package Swad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the panel.
 */
function swad_customize_register( WP_Customize_Manager $wp_customize ): void {
	// Everything theme-specific goes in one section, not scattered.
	$wp_customize->add_section(
		'swad_restaurant',
		array(
			'title'       => __( 'Restaurant details', 'swad' ),
			'description' => __( 'Shown in the header, footer and sidebar. These are demo defaults — replace them with your own.', 'swad' ),
			'priority'    => 30,
		)
	);

	// --- hero title -------------------------------------------------------
	$wp_customize->add_setting(
		'swad_hero_title',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);

	$wp_customize->add_control(
		'swad_hero_title',
		array(
			'label'       => __( 'Hero heading', 'swad' ),
			'description' => __( 'Leave empty to use the site title.', 'swad' ),
			'section'     => 'swad_restaurant',
			'type'        => 'text',
		)
	);

	// --- hero text --------------------------------------------------------
	$wp_customize->add_setting(
		'swad_hero_text',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_textarea_field',
			'transport'         => 'postMessage',
		)
	);

	$wp_customize->add_control(
		'swad_hero_text',
		array(
			'label'   => __( 'Hero paragraph', 'swad' ),
			'section' => 'swad_restaurant',
			'type'    => 'textarea',
		)
	);

	// --- phone ------------------------------------------------------------
	$wp_customize->add_setting(
		'swad_phone',
		array(
			'default'           => '01XXXXXXXXX',
			'sanitize_callback' => 'swad_sanitize_phone',
			'transport'         => 'refresh',
		)
	);

	$wp_customize->add_control(
		'swad_phone',
		array(
			'label'       => __( 'Phone number', 'swad' ),
			'description' => __( 'Digits, spaces and a leading + are allowed. Used in tel: links.', 'swad' ),
			'section'     => 'swad_restaurant',
			'type'        => 'text',
			'input_attrs' => array( 'inputmode' => 'tel' ),
		)
	);

	// --- address ----------------------------------------------------------
	$wp_customize->add_setting(
		'swad_address',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'refresh',
		)
	);

	$wp_customize->add_control(
		'swad_address',
		array(
			'label'   => __( 'Address', 'swad' ),
			'section' => 'swad_restaurant',
			'type'    => 'text',
		)
	);

	// --- footer note ------------------------------------------------------
	$wp_customize->add_setting(
		'swad_footer_note',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_textarea_field',
			'transport'         => 'refresh',
		)
	);

	$wp_customize->add_control(
		'swad_footer_note',
		array(
			'label'       => __( 'Footer note', 'swad' ),
			'description' => __( 'A line under the footer columns — opening days, parking, anything.', 'swad' ),
			'section'     => 'swad_restaurant',
			'type'        => 'textarea',
		)
	);
}
add_action( 'customize_register', 'swad_customize_register' );

/**
 * Phone sanitizer: keep a leading + and the digits, drop everything else.
 * Returning the default on an empty value keeps tel: links from breaking.
 */
function swad_sanitize_phone( $value ): string {
	$value = is_string( $value ) ? trim( $value ) : '';
	$plus  = str_starts_with( $value, '+' ) ? '+' : '';
	$clean = $plus . preg_replace( '/[^0-9]/', '', $value );

	if ( strlen( preg_replace( '/[^0-9]/', '', $clean ) ) < 6 ) {
		return '01XXXXXXXXX';
	}

	return $clean;
}

/**
 * Live preview for the two hero fields. Without this, changing the hero text
 * does nothing until refresh — and the client assumes it is broken.
 */
function swad_customize_preview_js(): void {
	wp_enqueue_script(
		'swad-customize-preview',
		get_template_directory_uri() . '/assets/js/customize-preview.js',
		array( 'customize-preview' ),
		SWAD_VERSION,
		array( 'in_footer' => true )
	);
}
add_action( 'customize_preview_init', 'swad_customize_preview_js' );
