<?php
/**
 * Two shortcodes that demonstrate the safe pattern:
 *   shortcode_atts() for defaults → escape each value for its context → return HTML.
 *
 * [demo_button url="…" label="…" style="primary|secondary|warning" target="_blank"]
 * [demo_notice type="info|warning|success"]content[/demo_notice]
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * [demo_button]
 *
 * @param array|string $atts    Shortcode attributes.
 * @param string|null  $content Enclosed content (unused).
 * @return string Escaped HTML.
 */
function demo_kit_shortcode_button( $atts, $content = null ): string {
	$atts = shortcode_atts(
		array(
			'url'    => '',
			'label'  => __( 'Learn more', 'demo-kit' ),
			'style'  => 'primary',
			'target' => '',
		),
		$atts,
		'demo_button'
	);

	// Allow-list the style so a typo (or an injection attempt) falls back to primary
	$allowed_styles = array( 'primary', 'secondary', 'warning' );
	$style          = in_array( $atts['style'], $allowed_styles, true ) ? $atts['style'] : 'primary';

	$classes = 'demo-btn demo-btn--' . $style;

	// _blank without rel="noopener noreferrer" is a security hole
	$target = ( '_blank' === $atts['target'] ) ? ' target="_blank" rel="noopener noreferrer"' : '';
	$href   = esc_url( $atts['url'] );

	// A button without a URL is a <button>-less span: render nothing rather than dead markup
	if ( '' === $href ) {
		return '';
	}

	return sprintf(
		'<a class="%1$s" href="%2$s"%3$s>%4$s</a>',
		esc_attr( $classes ),
		$href,
		$target,                      // already-escaped, fixed string
		esc_html( $atts['label'] )
	);
}
add_shortcode( 'demo_button', 'demo_kit_shortcode_button' );

/**
 * [demo_notice]…[/demo_notice]
 *
 * @param array|string $atts    Shortcode attributes.
 * @param string|null  $content Enclosed content.
 * @return string Escaped HTML.
 */
function demo_kit_shortcode_notice( $atts, $content = null ): string {
	$atts = shortcode_atts(
		array( 'type' => 'info' ),
		$atts,
		'demo_notice'
	);

	$allowed_types = array( 'info', 'warning', 'success' );
	$type          = in_array( $atts['type'], $allowed_types, true ) ? $atts['type'] : 'info';

	// Enclosed content is author HTML: allow post-level tags, strip the rest
	$inner = wp_kses_post( do_shortcode( (string) $content ) );

	return sprintf(
		'<div class="demo-notice demo-notice--%1$s" role="note">%2$s</div>',
		esc_attr( $type ),
		$inner
	);
}
add_shortcode( 'demo_notice', 'demo_kit_shortcode_notice' );

/**
 * Minimal front-end styles for the two shortcodes.
 * Enqueued only where needed via wp_enqueue_scripts.
 */
function demo_kit_shortcode_styles(): void {
	$css = '
	.demo-btn{display:inline-block;padding:.6rem 1.1rem;border-radius:.375rem;font-weight:600;text-decoration:none}
	.demo-btn--primary{background:#0b3d91;color:#fff}
	.demo-btn--secondary{background:#e5eaf0;color:#1a202c}
	.demo-btn--warning{background:#f59e0b;color:#1a202c}
	.demo-notice{border-left:4px solid #2563eb;background:#eef4ff;padding:.75rem 1rem;border-radius:.375rem;margin:1rem 0}
	.demo-notice--warning{border-color:#f59e0b;background:#fff7ed}
	.demo-notice--success{border-color:#16a34a;background:#dcfce7}
	';

	// Inline registration keeps the teaching plugin single-purpose (no extra file to load)
	wp_register_style( 'demo-kit-shortcodes', false, array(), DEMO_KIT_VERSION );
	wp_enqueue_style( 'demo-kit-shortcodes' );
	wp_add_inline_style( 'demo-kit-shortcodes', $css );
}
add_action( 'wp_enqueue_scripts', 'demo_kit_shortcode_styles' );
