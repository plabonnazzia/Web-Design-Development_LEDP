<?php
/**
 * Child theme functions — day 42.
 *
 * The single most common child-theme bug is a missing parent stylesheet, and the
 * second most common is enqueueing it with a hardcoded parent name/version.
 * This file does it the way the handbook recommends.
 *
 * Remember: the PARENT's functions.php also runs. Nothing here replaces it.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueue the parent stylesheet, then this theme's overrides.
 *
 * - get_template_directory_uri()  → parent theme (the one named in `Template:`)
 * - get_stylesheet_directory_uri() → this child theme
 * - filemtime() as the version     → cache-busting on every edit, no manual bump
 */
function tt5_demo_child_enqueue_styles(): void {
	$parent_style = 'tt5-demo-child-parent';

	// Twenty Twenty-Five registers/enqueues its own style; we only need to make
	// sure it is present before our overrides. If the parent ever stops doing so,
	// this line still loads it from the parent directory.
	$parent_css = get_template_directory() . '/style.css';
	if ( file_exists( $parent_css ) ) {
		wp_enqueue_style(
			$parent_style,
			get_template_directory_uri() . '/style.css',
			array(),
			(string) filemtime( $parent_css )
		);
	}

	$child_css = get_stylesheet_directory() . '/style.css';
	wp_enqueue_style(
		'tt5-demo-child',
		get_stylesheet_directory_uri() . '/style.css',
		array( $parent_style ),          // dependency = parent loads first
		(string) filemtime( $child_css ) // cache-bust on edit
	);
}
add_action( 'wp_enqueue_scripts', 'tt5_demo_child_enqueue_styles' );

/**
 * Example of an additive behaviour: a visible badge so the exercise is obvious.
 * (Filtering `the_title` is a lazy demo device — never do this on a client site.)
 */
function tt5_demo_child_title_marker( string $title ): string {
	if ( ! is_singular() || is_admin() ) {
		return $title;
	}
	return $title . ' <span class="demo-child-marker">' . esc_html__( 'child theme', 'tt5-demo-child' ) . '</span>';
}
add_filter( 'the_title', 'tt5_demo_child_title_marker' );

/**
 * A child theme can add a template the parent does not have, e.g. a wide page
 * template. Uncomment to try it (the file must exist alongside this one).
 */
// require_once get_stylesheet_directory() . '/inc/page-templates.php';
