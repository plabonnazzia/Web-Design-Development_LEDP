<?php
/**
 * Customizer settings — day 46.
 *
 * Pattern for each option:
 *   setting( id, data )  +  control( id, section, label )  +  sanitize_callback
 *
 * All values are read with get_theme_mod( $id, $default ) so a fresh install
 * renders something sensible without the owner visiting the Customizer.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the panel-less section and its five settings.
 *
 * @param WP_Customize_Manager $wp_customize Customizer instance.
 */
function shikkha_customize_register( WP_Customize_Manager $wp_customize ): void {

	$wp_customize->add_section(
		'shikkha_options',
		array(
			'title'       => esc_html__( 'Shikkha options', 'shikkha' ),
			'description' => esc_html__( 'Hero copy, call-to-action and footer text. Content (courses, notices) is managed elsewhere — not here.', 'shikkha' ),
			'priority'    => 30,
		)
	);

	/* ---------------- 1. Hero title ---------------- */
	$wp_customize->add_setting(
		'shikkha_hero_title',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'refresh',
		)
	);

	$wp_customize->add_control(
		'shikkha_hero_title',
		array(
			'label'       => esc_html__( 'Hero title', 'shikkha' ),
			'description' => esc_html__( 'Leave empty to use the site title.', 'shikkha' ),
			'section'     => 'shikkha_options',
			'type'        => 'text',
		)
	);

	/* ---------------- 2. Hero text ---------------- */
	$wp_customize->add_setting(
		'shikkha_hero_text',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_textarea_field',
			'transport'         => 'refresh',
		)
	);

	$wp_customize->add_control(
		'shikkha_hero_text',
		array(
			'label'       => esc_html__( 'Hero text', 'shikkha' ),
			'description' => esc_html__( 'One or two sentences. Leave empty to use the tagline.', 'shikkha' ),
			'section'     => 'shikkha_options',
			'type'        => 'textarea',
		)
	);

	/* ---------------- 3. CTA label ---------------- */
	$wp_customize->add_setting(
		'shikkha_cta_label',
		array(
			'default'           => esc_html__( 'Apply now', 'shikkha' ),
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'refresh',
		)
	);

	$wp_customize->add_control(
		'shikkha_cta_label',
		array(
			'label'   => esc_html__( 'CTA button label', 'shikkha' ),
			'section' => 'shikkha_options',
			'type'    => 'text',
		)
	);

	/* ---------------- 4. CTA URL ---------------- */
	$wp_customize->add_setting(
		'shikkha_cta_url',
		array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',   // stored URL, not an HTML-escaped one
			'transport'         => 'refresh',
		)
	);

	$wp_customize->add_control(
		'shikkha_cta_url',
		array(
			'label'       => esc_html__( 'CTA button URL', 'shikkha' ),
			'description' => esc_html__( 'Leave empty to point at the contact page.', 'shikkha' ),
			'section'     => 'shikkha_options',
			'type'        => 'url',
		)
	);

	/* ---------------- 5. Footer note ---------------- */
	$wp_customize->add_setting(
		'shikkha_footer_note',
		array(
			'default'           => '',
			'sanitize_callback' => 'wp_kses_post',  // limited HTML is allowed here on purpose
			'transport'         => 'refresh',
		)
	);

	$wp_customize->add_control(
		'shikkha_footer_note',
		array(
			'label'       => esc_html__( 'Footer note', 'shikkha' ),
			'description' => esc_html__( 'Basic HTML allowed. Leave empty for the demo disclaimer.', 'shikkha' ),
			'section'     => 'shikkha_options',
			'type'        => 'textarea',
		)
	);

	/* ---------------- 6. Dark mode default ---------------- */
	$wp_customize->add_setting(
		'shikkha_dark_by_default',
		array(
			'default'           => false,
			'sanitize_callback' => 'shikkha_sanitize_checkbox',
			'transport'         => 'refresh',
		)
	);

	$wp_customize->add_control(
		'shikkha_dark_by_default',
		array(
			'label'       => esc_html__( 'Start in dark mode', 'shikkha' ),
			'description' => esc_html__( 'Visitors can still toggle it; this only sets the first impression.', 'shikkha' ),
			'section'     => 'shikkha_options',
			'type'        => 'checkbox',
		)
	);
}
add_action( 'customize_register', 'shikkha_customize_register' );

/**
 * Checkbox sanitiser — Customizer sends the string '1' or nothing at all.
 *
 * @param mixed $checked Raw value.
 * @return bool
 */
function shikkha_sanitize_checkbox( $checked ): bool {
	return (bool) $checked;
}

/**
 * Helper: read a theme mod with the site defaults applied in one place.
 *
 * @param string $key Setting id without the prefix.
 * @return string
 */
function shikkha_mod( string $key ): string {
	$defaults = array(
		'hero_title'  => get_bloginfo( 'name' ),
		'hero_text'   => get_bloginfo( 'description' ),
		'cta_label'   => __( 'Apply now', 'shikkha' ),
		'cta_url'     => home_url( '/contact/' ),
		'footer_note' => __( 'Demo site — no real institution is represented.', 'shikkha' ),
	);

	$default = $defaults[ $key ] ?? '';
	$value   = get_theme_mod( 'shikkha_' . $key, $default );

	return is_string( $value ) && '' !== $value ? $value : (string) $default;
}
