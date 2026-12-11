<?php
/**
 * Three block patterns.
 *
 * Patterns are block markup strings the editor offers in the inserter, so an
 * editor can lay out a page without knowing the theme. They use core blocks
 * only — no plugin dependency, no custom block registration.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the pattern category and the three patterns.
 */
function shikkha_register_block_patterns(): void {
	// Only run when the block editor functions exist (WP 5.5+)
	if ( ! function_exists( 'register_block_pattern' ) ) {
		return;
	}

	register_block_pattern_category(
		'shikkha',
		array( 'label' => __( 'Shikkha', 'shikkha' ) )
	);

	/* ---------------- 1. Hero with CTA ---------------- */
	register_block_pattern(
		'shikkha/hero-cta',
		array(
			'title'       => __( 'Hero with call to action', 'shikkha' ),
			'description' => __( 'Headline, one sentence of copy and two buttons. Use it at the top of a page.', 'shikkha' ),
			'categories'  => array( 'shikkha' ),
			'content'     => '<!-- wp:group {"className":"shikkha-pattern-hero","style":{"spacing":{"padding":{"top":"3rem","bottom":"3rem","left":"2rem","right":"2rem"}}},"backgroundColor":"primary"} -->
<div class="wp-block-group shikkha-pattern-hero has-primary-background-color has-background" style="padding-top:3rem;padding-right:2rem;padding-bottom:3rem;padding-left:2rem"><!-- wp:paragraph {"textColor":"white","className":"shikkha-eyebrow"} -->
<p class="shikkha-eyebrow has-white-color has-text-color">' . esc_html__( 'DEMO COACHING CENTRE', 'shikkha' ) . '</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1,"textColor":"white"} -->
<h1 class="wp-block-heading has-white-color has-text-color">' . esc_html__( 'Admission open for the 2026 batch', 'shikkha' ) . '</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"textColor":"white"} -->
<p class="has-white-color has-text-color">' . esc_html__( 'Fifty days of hands-on web design. This is a demo site: no real institution, no real fees.', 'shikkha' ) . '</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"backgroundColor":"accent","textColor":"black"} -->
<div class="wp-block-button"><a class="wp-block-button__link has-black-color has-accent-background-color has-text-color has-background wp-element-button">' . esc_html__( 'View courses', 'shikkha' ) . '</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button">' . esc_html__( 'Contact us', 'shikkha' ) . '</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->',
		)
	);

	/* ---------------- 2. Notice board + callout ---------------- */
	register_block_pattern(
		'shikkha/notice-board-callout',
		array(
			'title'       => __( 'Notice board with a callout', 'shikkha' ),
			'description' => __( 'Two columns: announcements on the left, an admission callout on the right.', 'shikkha' ),
			'categories'  => array( 'shikkha' ),
			'content'     => '<!-- wp:columns {"className":"shikkha-pattern-notices"} -->
<div class="wp-block-columns shikkha-pattern-notices"><!-- wp:column {"width":"66.66%"} -->
<div class="wp-block-column" style="flex-basis:66.66%"><!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">' . esc_html__( 'Notice board', 'shikkha' ) . '</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>' . esc_html__( 'Add the [shikkha_notices count="4"] shortcode here — it prints the latest notices with a NEW badge for anything posted in the last seven days.', 'shikkha' ) . '</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"width":"33.33%"} -->
<div class="wp-block-column" style="flex-basis:33.33%"><!-- wp:group {"className":"shikkha-callout","style":{"spacing":{"padding":{"top":"1.25rem","bottom":"1.25rem","left":"1.25rem","right":"1.25rem"}}},"backgroundColor":"surface-alt"} -->
<div class="wp-block-group shikkha-callout has-surface-alt-background-color has-background" style="padding-top:1.25rem;padding-right:1.25rem;padding-bottom:1.25rem;padding-left:1.25rem"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">' . esc_html__( 'Admission open (demo)', 'shikkha' ) . '</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>' . esc_html__( 'Call 01XXXXXXXXX or use the admission form. All contact details in this demo are fictional.', 'shikkha' ) . '</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->',
		)
	);

	/* ---------------- 3. Three course cards ---------------- */
	register_block_pattern(
		'shikkha/three-cards',
		array(
			'title'       => __( 'Three course cards', 'shikkha' ),
			'description' => __( 'Three equal columns with a heading, a short description and a link. Good for a page that is not using the course archive.', 'shikkha' ),
			'categories'  => array( 'shikkha' ),
			'content'     => '<!-- wp:columns {"className":"shikkha-pattern-cards"} -->
<div class="wp-block-columns shikkha-pattern-cards"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:group {"className":"shikkha-card","style":{"border":{"radius":"12px","width":"1px"},"spacing":{"padding":{"top":"1.25rem","bottom":"1.25rem","left":"1.25rem","right":"1.25rem"}}},"borderColor":"line"} -->
<div class="wp-block-group shikkha-card has-border-color has-line-border-color" style="border-width:1px;border-radius:12px;padding-top:1.25rem;padding-right:1.25rem;padding-bottom:1.25rem;padding-left:1.25rem"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">' . esc_html__( 'Web Design Professional', 'shikkha' ) . '</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>' . esc_html__( 'HTML, CSS, Bootstrap, JavaScript and WordPress. 50 days (demo).', 'shikkha' ) . '</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:group {"className":"shikkha-card","style":{"border":{"radius":"12px","width":"1px"},"spacing":{"padding":{"top":"1.25rem","bottom":"1.25rem","left":"1.25rem","right":"1.25rem"}}},"borderColor":"line"} -->
<div class="wp-block-group shikkha-card has-border-color has-line-border-color" style="border-width:1px;border-radius:12px;padding-top:1.25rem;padding-right:1.25rem;padding-bottom:1.25rem;padding-left:1.25rem"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">' . esc_html__( 'Graphic Design Basics', 'shikkha' ) . '</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>' . esc_html__( 'Layout, colour and typography fundamentals. 30 days (demo).', 'shikkha' ) . '</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:group {"className":"shikkha-card","style":{"border":{"radius":"12px","width":"1px"},"spacing":{"padding":{"top":"1.25rem","bottom":"1.25rem","left":"1.25rem","right":"1.25rem"}}},"borderColor":"line"} -->
<div class="wp-block-group shikkha-card has-border-color has-line-border-color" style="border-width:1px;border-radius:12px;padding-top:1.25rem;padding-right:1.25rem;padding-bottom:1.25rem;padding-left:1.25rem"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">' . esc_html__( 'WordPress Development', 'shikkha' ) . '</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>' . esc_html__( 'Themes, plugins and custom post types. 40 days (demo).', 'shikkha' ) . '</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->',
		)
	);
}
add_action( 'init', 'shikkha_register_block_patterns' );

/**
 * Register the editor colour palette so the patterns' colours exist in the UI.
 */
function shikkha_editor_palette(): void {
	add_theme_support(
		'editor-color-palette',
		array(
			array(
				'name'  => __( 'Primary blue', 'shikkha' ),
				'slug'  => 'primary',
				'color' => '#0B3D91',
			),
			array(
				'name'  => __( 'Accent amber', 'shikkha' ),
				'slug'  => 'accent',
				'color' => '#F59E0B',
			),
			array(
				'name'  => __( 'Ink', 'shikkha' ),
				'slug'  => 'ink',
				'color' => '#1A202C',
			),
			array(
				'name'  => __( 'Muted text', 'shikkha' ),
				'slug'  => 'muted',
				'color' => '#4A5568',
			),
			array(
				'name'  => __( 'Line', 'shikkha' ),
				'slug'  => 'line',
				'color' => '#E5EAF0',
			),
			array(
				'name'  => __( 'Surface', 'shikkha' ),
				'slug'  => 'surface',
				'color' => '#FFFFFF',
			),
			array(
				'name'  => __( 'Surface alt', 'shikkha' ),
				'slug'  => 'surface-alt',
				'color' => '#F5F7FA',
			),
			array(
				'name'  => __( 'White', 'shikkha' ),
				'slug'  => 'white',
				'color' => '#FFFFFF',
			),
			array(
				'name'  => __( 'Black', 'shikkha' ),
				'slug'  => 'black',
				'color' => '#000000',
			),
		)
	);
}
add_action( 'after_setup_theme', 'shikkha_editor_palette' );
