<?php
/**
 * Block patterns for Folio.
 *
 * @package Folio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Category. */
function folio_pattern_category(): void {
	if ( ! function_exists( 'register_block_pattern_category' ) ) {
		return;
	}

	register_block_pattern_category( 'folio', array( 'label' => __( 'Folio sections', 'folio' ) ) );
}
add_action( 'init', 'folio_pattern_category' );

/** Two patterns: a case-study intro and a contact call-to-action. */
function folio_block_patterns(): void {
	if ( ! function_exists( 'register_block_pattern' ) ) {
		return;
	}

	register_block_pattern(
		'folio/case-study-intro',
		array(
			'title'       => __( 'Case study intro', 'folio' ),
			'description' => __( 'The brief, the constraint and the outcome, in three paragraphs.', 'folio' ),
			'categories'  => array( 'folio' ),
			'content'     => '<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">' . esc_html__( 'The brief', 'folio' ) . '</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>' . esc_html__( 'One paragraph on what the client needed and why the old site was not doing it.', 'folio' ) . '</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">' . esc_html__( 'The build', 'folio' ) . '</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>' . esc_html__( 'What you actually made: the theme, the plugin, the data model. Name the hard part.', 'folio' ) . '</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">' . esc_html__( 'What broke', 'folio' ) . '</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>' . esc_html__( 'The honest section. The bug you shipped and how you found it is more convincing than a perfect story.', 'folio' ) . '</p>
<!-- /wp:paragraph -->',
		)
	);

	register_block_pattern(
		'folio/contact-band',
		array(
			'title'       => __( 'Contact band', 'folio' ),
			'description' => __( 'A short invitation with the enquiry form.', 'folio' ),
			'categories'  => array( 'folio' ),
			'content'     => '<!-- wp:group {"className":"callout"} -->
<div class="wp-block-group callout"><!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">' . esc_html__( 'Have a project in mind?', 'folio' ) . '</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>' . esc_html__( 'Tell me the problem and the deadline. Demo form — nothing is emailed.', 'folio' ) . '</p>
<!-- /wp:paragraph -->

<!-- wp:shortcode -->
[folio_contact title=""]
<!-- /wp:shortcode --></div>
<!-- /wp:group -->',
		)
	);
}
add_action( 'init', 'folio_block_patterns' );
