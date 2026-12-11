<?php
/**
 * Day 46 additions — append to functions.php.
 *
 * Menu locations (recap from day 44, now with the third "legal" location used by
 * the footer), a third footer widget area, and the Customizer include.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 1. Menu locations — three, because the design spec has three link groups.
 */
function shikkha_register_menus(): void {
	register_nav_menus(
		array(
			'primary' => esc_html__( 'Primary menu (header)', 'shikkha' ),
			'footer'  => esc_html__( 'Footer menu', 'shikkha' ),
			'legal'   => esc_html__( 'Legal links (very bottom)', 'shikkha' ),
		)
	);
}
add_action( 'after_setup_theme', 'shikkha_register_menus' );

/**
 * 2. Third footer widget area (footer-1 and footer-2 are registered in day 44).
 */
function shikkha_register_extra_sidebar(): void {
	register_sidebar(
		array(
			'name'          => esc_html__( 'Footer column 3', 'shikkha' ),
			'id'            => 'footer-3',
			'description'   => esc_html__( 'Contact details in the demo site.', 'shikkha' ),
			'before_widget' => '<div id="%1$s" class="widget %2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '<h2 class="widget-title h6">',
			'after_title'   => '</h2>',
		)
	);
}
add_action( 'widgets_init', 'shikkha_register_extra_sidebar' );

/**
 * 3. Customizer include.
 */
require_once get_template_directory() . '/inc/customizer.php';

/**
 * 4. Print the legal menu in the footer only if it exists (checked in footer.php
 *    with has_nav_menu( 'legal' )). No code needed here beyond registration.
 */

/**
 * 5. Make the "Start in dark mode" setting reach the pre-paint script.
 *
 * The script in day 44 reads localStorage or prefers-color-scheme. If the owner
 * chose dark as the default, that becomes the fallback — but an explicit visitor
 * choice still wins.
 */
function shikkha_theme_mode_default(): void {
	if ( ! get_theme_mod( 'shikkha_dark_by_default', false ) ) {
		return;
	}
	?>
	<script>
	( function () {
		var stored = null;
		try {
			stored = window.localStorage.getItem( 'shikkha.theme' );
		} catch ( e ) {
			stored = null;
		}
		if ( ! stored ) {
			document.documentElement.setAttribute( 'data-theme', 'dark' );
		}
	}() );
	</script>
	<?php
}
add_action( 'wp_head', 'shikkha_theme_mode_default', 2 );
