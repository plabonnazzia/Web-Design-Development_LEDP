<?php
/**
 * Block patterns for Sheba.
 *
 * @package Sheba
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Category. */
function sheba_pattern_category(): void {
	if ( function_exists( 'register_block_pattern_category' ) ) {
		register_block_pattern_category( 'sheba', array( 'label' => __( 'Sheba sections', 'sheba' ) ) );
	}
}
add_action( 'init', 'sheba_pattern_category' );

/** Two patterns: a "how it works" trio and a booking callout. */
function sheba_block_patterns(): void {
	if ( ! function_exists( 'register_block_pattern' ) ) {
		return;
	}

	register_block_pattern(
		'sheba/how-it-works',
		array(
			'title'       => __( 'Three steps', 'sheba' ),
			'description' => __( 'Three numbered steps explaining how to book.', 'sheba' ),
			'categories'  => array( 'sheba' ),
			'content'     => '<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">' . esc_html__( 'How booking works', 'sheba' ) . '</h2>
<!-- /wp:heading -->

<!-- wp:columns -->
<div class="wp-block-columns"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">1. ' . esc_html__( 'Pick a doctor', 'sheba' ) . '</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>' . esc_html__( 'Each card shows the next free slot, so you can see the wait before you choose.', 'sheba' ) . '</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">2. ' . esc_html__( 'Pick a time', 'sheba' ) . '</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>' . esc_html__( 'Only genuinely free slots can be selected. A taken slot is shown, greyed out, and cannot be chosen.', 'sheba' ) . '</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">3. ' . esc_html__( 'Keep the reference', 'sheba' ) . '</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>' . esc_html__( 'You get a reference like SHB-4K7QP2 and a phone call to confirm. Bring both.', 'sheba' ) . '</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->',
		)
	);

	register_block_pattern(
		'sheba/booking-callout',
		array(
			'title'       => __( 'Booking callout', 'sheba' ),
			'description' => __( 'The appointment form inside a bordered callout.', 'sheba' ),
			'categories'  => array( 'sheba' ),
			'content'     => '<!-- wp:group {"className":"callout"} -->
<div class="wp-block-group callout"><!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">' . esc_html__( 'Book an appointment', 'sheba' ) . '</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>' . esc_html__( 'Demo clinic — no real appointment is booked by this form.', 'sheba' ) . '</p>
<!-- /wp:paragraph -->

<!-- wp:shortcode -->
[sheba_booking title=""]
<!-- /wp:shortcode --></div>
<!-- /wp:group -->',
		)
	);
}
add_action( 'init', 'sheba_block_patterns' );
