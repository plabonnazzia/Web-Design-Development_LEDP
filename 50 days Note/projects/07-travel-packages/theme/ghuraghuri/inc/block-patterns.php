<?php
/**
 * Two block patterns: a hero and a region strip.
 *
 * Patterns rather than hard-coded markup, because the point of a theme with a
 * block editor is that the editor can rearrange the page.
 *
 * @package Ghuraghuri
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the category and the patterns. */
function ghuraghuri_register_patterns(): void {
	if ( ! function_exists( 'register_block_pattern' ) ) {
		return;
	}

	register_block_pattern_category(
		'ghuraghuri',
		array( 'label' => __( 'Ghuraghuri', 'ghuraghuri' ) )
	);

	register_block_pattern(
		'ghuraghuri/hero',
		array(
			'title'       => __( 'Travel hero', 'ghuraghuri' ),
			'description' => __( 'A heading, a sentence and a button to the tour list.', 'ghuraghuri' ),
			'categories'  => array( 'ghuraghuri' ),
			'content'     => '<!-- wp:group {"className":"pattern-hero"} --><div class="wp-block-group pattern-hero"><!-- wp:heading {"level":1} --><h1 class="wp-block-heading">' . esc_html__( 'Small groups. Long horizons.', 'ghuraghuri' ) . '</h1><!-- /wp:heading --><!-- wp:paragraph --><p>' . esc_html__( 'Fixed departures across the Sundarbans, the haor and the hill tracts.', 'ghuraghuri' ) . '</p><!-- /wp:paragraph --><!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/tours/">' . esc_html__( 'See the tours', 'ghuraghuri' ) . '</a></div><!-- /wp:button --></div><!-- /wp:buttons --></div><!-- /wp:group -->',
		)
	);

	$items = '';

	foreach ( array(
		esc_html__( 'Sundarbans', 'ghuraghuri' )  => '/region/sundarbans/',
		esc_html__( 'Hill Tracts', 'ghuraghuri' ) => '/region/hill-tracts/',
		esc_html__( 'Haor', 'ghuraghuri' )        => '/region/haor/',
	) as $label => $url ) {
		$items .= '<!-- wp:column --><div class="wp-block-column"><!-- wp:heading {"level":3} --><h3 class="wp-block-heading"><a href="' . esc_url( $url ) . '">' . $label . '</a></h3><!-- /wp:heading --></div><!-- /wp:column -->';
	}

	register_block_pattern(
		'ghuraghuri/regions',
		array(
			'title'       => __( 'Region strip', 'ghuraghuri' ),
			'description' => __( 'Three regions as links.', 'ghuraghuri' ),
			'categories'  => array( 'ghuraghuri' ),
			'content'     => '<!-- wp:columns --><div class="wp-block-columns">' . $items . '</div><!-- /wp:columns -->',
		)
	);
}
add_action( 'init', 'ghuraghuri_register_patterns' );
