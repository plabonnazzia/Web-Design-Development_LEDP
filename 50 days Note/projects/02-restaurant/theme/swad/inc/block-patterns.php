<?php
/**
 * Block patterns.
 *
 * Three patterns, each one a section the client is likely to want on a page:
 * a text-plus-image intro, a two-column "about the kitchen" and a callout that
 * drops the booking shortcode into a page.
 *
 * Patterns are cheaper than page templates here: the client can insert them in
 * any order, any number of times, and still edit the text like normal content.
 *
 * @package Swad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the category first — a pattern pointing at an unregistered category
 * never appears in the inserter.
 */
function swad_register_pattern_category(): void {
	if ( ! function_exists( 'register_block_pattern_category' ) ) {
		return;
	}

	register_block_pattern_category(
		'swad',
		array( 'label' => __( 'Swad sections', 'swad' ) )
	);
}
add_action( 'init', 'swad_register_pattern_category' );

/**
 * The patterns themselves.
 */
function swad_register_block_patterns(): void {
	if ( ! function_exists( 'register_block_pattern' ) ) {
		return;
	}

	register_block_pattern(
		'swad/intro-split',
		array(
			'title'       => __( 'Intro: text and photo', 'swad' ),
			'description' => __( 'A two-column introduction with a heading, a paragraph and a photo placeholder.', 'swad' ),
			'categories'  => array( 'swad' ),
			'keywords'    => array( 'about', 'intro', 'split' ),
			'content'     => '<!-- wp:columns {"align":"wide"} -->
<div class="wp-block-columns alignwide"><!-- wp:column {"width":"55%"} -->
<div class="wp-block-column" style="flex-basis:55%"><!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">' . esc_html__( 'Cooked the way home cooks do it', 'swad' ) . '</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>' . esc_html__( 'Two sentences about the kitchen, the market run at dawn, and the one thing you do differently. Replace this text with your own.', 'swad' ) . '</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><a class="link-arrow" href="#">' . esc_html__( 'Read our story', 'swad' ) . '</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"width":"45%"} -->
<div class="wp-block-column" style="flex-basis:45%"><!-- wp:image {"sizeSlug":"large"} -->
<figure class="wp-block-image size-large"><img alt="' . esc_attr__( 'Placeholder for a kitchen photo', 'swad' ) . '"/></figure>
<!-- /wp:image --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->',
		)
	);

	register_block_pattern(
		'swad/booking-callout',
		array(
			'title'       => __( 'Booking callout', 'swad' ),
			'description' => __( 'A short callout with the reservation form inside it.', 'swad' ),
			'categories'  => array( 'swad' ),
			'keywords'    => array( 'booking', 'reservation', 'form' ),
			'content'     => '<!-- wp:group {"className":"callout"} -->
<div class="wp-block-group callout"><!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">' . esc_html__( 'A table for tonight?', 'swad' ) . '</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>' . esc_html__( 'We confirm every booking by phone. Bookings are for the demo site — no real table is held.', 'swad' ) . '</p>
<!-- /wp:paragraph -->

<!-- wp:shortcode -->
[swad_reservation title=""]
<!-- /wp:shortcode --></div>
<!-- /wp:group -->',
		)
	);

	register_block_pattern(
		'swad/hours-and-map',
		array(
			'title'       => __( 'Hours and finding us', 'swad' ),
			'description' => __( 'Two columns: the week\u2019s opening hours and the address with a phone link.', 'swad' ),
			'categories'  => array( 'swad' ),
			'keywords'    => array( 'hours', 'contact', 'address' ),
			'content'     => '<!-- wp:columns -->
<div class="wp-block-columns"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">' . esc_html__( 'Opening hours', 'swad' ) . '</h2>
<!-- /wp:heading -->

<!-- wp:shortcode -->
[swad_hours]
<!-- /wp:shortcode --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">' . esc_html__( 'Find us', 'swad' ) . '</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>' . esc_html__( 'Demo Plaza, Agrabad, Chattogram (demo address). Free parking after 18:00.', 'swad' ) . '</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><a href="tel:01XXXXXXXXX">01XXXXXXXXX</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->',
		)
	);
}
add_action( 'init', 'swad_register_block_patterns' );
