<?php
/**
 * Customizer options — presentation only.
 *
 * Content (courses, notices, teachers) is not here on purpose: it lives in
 * post types so search, export and the REST API can see it.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the section and its settings.
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function shikkha_customize_register( WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_section(
		'shikkha_theme_options',
		array(
			'title'       => __( 'Shikkha options', 'shikkha' ),
			'description' => __( 'Hero copy, the admission call-to-action, and dark-mode behaviour.', 'shikkha' ),
			'priority'    => 30,
		)
	);

	$settings = array(
		'shikkha_hero_title'  => array(
			'default'  => '',
			'sanitize' => 'sanitize_text_field',
			'label'    => __( 'Hero title', 'shikkha' ),
			'desc'     => __( 'Empty = site title.', 'shikkha' ),
			'type'     => 'text',
		),
		'shikkha_hero_text'   => array(
			'default'  => '',
			'sanitize' => 'sanitize_textarea_field',
			'label'    => __( 'Hero text', 'shikkha' ),
			'desc'     => __( 'Empty = site tagline.', 'shikkha' ),
			'type'     => 'textarea',
		),
		'shikkha_cta_label'   => array(
			'default'  => __( 'Apply now', 'shikkha' ),
			'sanitize' => 'sanitize_text_field',
			'label'    => __( 'Call-to-action label', 'shikkha' ),
			'desc'     => '',
			'type'     => 'text',
		),
		'shikkha_cta_url'     => array(
			'default'  => '',
			'sanitize' => 'esc_url_raw',
			'label'    => __( 'Call-to-action URL', 'shikkha' ),
			'desc'     => __( 'Empty = the contact page.', 'shikkha' ),
			'type'     => 'url',
		),
		'shikkha_footer_note' => array(
			'default'  => '',
			'sanitize' => 'wp_kses_post',
			'label'    => __( 'Footer note', 'shikkha' ),
			'desc'     => __( 'Basic HTML allowed.', 'shikkha' ),
			'type'     => 'textarea',
		),
	);

	foreach ( $settings as $id => $args ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $args['default'],
				'sanitize_callback' => $args['sanitize'],
				'transport'         => 'refresh',
			)
		);

		$wp_customize->add_control(
			$id,
			array(
				'label'       => $args['label'],
				'description' => $args['desc'],
				'section'     => 'shikkha_theme_options',
				'type'        => $args['type'],
			)
		);
	}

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
			'label'       => __( 'Start in dark mode', 'shikkha' ),
			'description' => __( 'Visitors can still toggle; this sets the first impression.', 'shikkha' ),
			'section'     => 'shikkha_theme_options',
			'type'        => 'checkbox',
		)
	);
}
add_action( 'customize_register', 'shikkha_customize_register' );

/**
 * Checkbox sanitiser.
 *
 * @param mixed $value Raw value.
 * @return bool
 */
function shikkha_sanitize_checkbox( $value ): bool {
	return (bool) $value;
}

/**
 * Read a theme option with the site defaults applied in one place.
 *
 * @param string $key Option suffix.
 * @return string
 */
function shikkha_option( string $key ): string {
	// A fresh install has no tagline, so hero_text needs a real fallback:
	// an empty <p class="lead"> is both ugly and an accessibility smell.
	$tagline = (string) get_bloginfo( 'description' );

	$defaults = array(
		'hero_title'  => get_bloginfo( 'name' ),
		'hero_text'   => '' !== $tagline
			? $tagline
			: __( 'A demo coaching centre in Chattogram, built as a course project — 50 days of web design.', 'shikkha' ),
		'cta_label'   => __( 'Apply now', 'shikkha' ),
		'cta_url'     => home_url( '/contact/' ),
		'footer_note' => __( 'Demo site — no real institution is represented.', 'shikkha' ),
	);

	$value = get_theme_mod( 'shikkha_' . $key, $defaults[ $key ] ?? '' );

	return is_string( $value ) && '' !== $value ? $value : (string) ( $defaults[ $key ] ?? '' );
}
