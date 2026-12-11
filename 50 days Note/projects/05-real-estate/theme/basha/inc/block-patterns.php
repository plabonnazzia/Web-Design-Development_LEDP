<?php
/**
 * Block patterns.
 *
 * @package Basha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Category. */
function basha_pattern_category(): void {
	if ( function_exists( 'register_block_pattern_category' ) ) {
		register_block_pattern_category( 'basha', array( 'label' => __( 'Basha sections', 'basha' ) ) );
	}
}
add_action( 'init', 'basha_pattern_category' );

/** Two patterns: a filtered grid and a calculator page. */
function basha_block_patterns(): void {
	if ( ! function_exists( 'register_block_pattern' ) ) {
		return;
	}

	register_block_pattern(
		'basha/filtered-grid',
		array(
			'title'       => __( 'Search and filtered grid', 'basha' ),
			'description' => __( 'The filter form above a nine-property grid.', 'basha' ),
			'categories'  => array( 'basha' ),
			'content'     => '<!-- wp:heading -->
<h2 class="wp-block-heading">' . esc_html__( 'Browse properties', 'basha' ) . '</h2>
<!-- /wp:heading -->

<!-- wp:shortcode -->
[basha_search compact="1"]
<!-- /wp:shortcode -->

<!-- wp:shortcode -->
[basha_listings count="9" columns="3"]
<!-- /wp:shortcode -->',
		)
	);

	register_block_pattern(
		'basha/calculator-page',
		array(
			'title'       => __( 'Budget check page', 'basha' ),
			'description' => __( 'The instalment calculator with a note about its limits.', 'basha' ),
			'categories'  => array( 'basha' ),
			'content'     => '<!-- wp:paragraph -->
<p>' . esc_html__( 'A rough check before you talk to a bank. The maths is done on the server, so it works without JavaScript.', 'basha' ) . '</p>
<!-- /wp:paragraph -->

<!-- wp:shortcode -->
[basha_calculator]
<!-- /wp:shortcode -->',
		)
	);
}
add_action( 'init', 'basha_block_patterns' );
