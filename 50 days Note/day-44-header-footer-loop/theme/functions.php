<?php
/**
 * Shikkha theme functions — day 44.
 *
 * Adds on top of day 43: widget areas, the dark-mode no-flash script, and the
 * primary-menu fallback used by header.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SHIKKHA_VERSION', '1.0.0' );

/* -------------------------------------------------------------------------
 * 1. Theme setup (day 43)
 * ---------------------------------------------------------------------- */
function shikkha_setup(): void {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_image_size( 'shikkha-card', 640, 400, true );
	add_image_size( 'shikkha-hero', 1440, 810, true );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'custom-logo', array( 'height' => 48, 'width' => 180, 'flex-height' => true, 'flex-width' => true ) );

	register_nav_menus(
		array(
			'primary' => esc_html__( 'Primary menu', 'shikkha' ),
			'footer'  => esc_html__( 'Footer menu', 'shikkha' ),
		)
	);

	load_theme_textdomain( 'shikkha', get_template_directory() . '/languages' );
}
add_action( 'after_setup_theme', 'shikkha_setup' );

function shikkha_content_width(): void {
	$GLOBALS['content_width'] = 1140;
}
add_action( 'after_setup_theme', 'shikkha_content_width', 0 );

/* -------------------------------------------------------------------------
 * 2. Widget areas
 * ---------------------------------------------------------------------- */
function shikkha_widgets_init(): void {
	register_sidebar(
		array(
			'name'          => esc_html__( 'Sidebar', 'shikkha' ),
			'id'            => 'sidebar-1',
			'description'   => esc_html__( 'Shown beside the blog index and on single posts.', 'shikkha' ),
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="widget-title h6">',
			'after_title'   => '</h2>',
		)
	);

	register_sidebar(
		array(
			'name'          => esc_html__( 'Footer column 1', 'shikkha' ),
			'id'            => 'footer-1',
			'before_widget' => '<div id="%1$s" class="widget %2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '<h2 class="widget-title h6">',
			'after_title'   => '</h2>',
		)
	);

	register_sidebar(
		array(
			'name'          => esc_html__( 'Footer column 2', 'shikkha' ),
			'id'            => 'footer-2',
			'before_widget' => '<div id="%1$s" class="widget %2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '<h2 class="widget-title h6">',
			'after_title'   => '</h2>',
		)
	);
}
add_action( 'widgets_init', 'shikkha_widgets_init' );

/* -------------------------------------------------------------------------
 * 3. Enqueue (day 43) — CDN with SRI + own assets
 * ---------------------------------------------------------------------- */
function shikkha_enqueue(): void {
	wp_enqueue_style(
		'shikkha-bootstrap',
		'https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/5.3.3/css/bootstrap.min.css',
		array(),
		'5.3.3'
	);

	wp_enqueue_style(
		'shikkha-fonts',
		'https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600&family=Poppins:wght@400;600;700&display=swap',
		array(),
		null
	);

	wp_enqueue_style(
		'shikkha-style',
		get_stylesheet_uri(),
		array( 'shikkha-bootstrap' ),
		(string) filemtime( get_stylesheet_directory() . '/style.css' )
	);

	wp_enqueue_script(
		'shikkha-bootstrap',
		'https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/5.3.3/js/bootstrap.bundle.min.js',
		array(),
		'5.3.3',
		true
	);

	$theme_js = get_template_directory() . '/assets/js/theme.js';
	if ( file_exists( $theme_js ) ) {
		wp_enqueue_script(
			'shikkha-theme',
			get_template_directory_uri() . '/assets/js/theme.js',
			array( 'shikkha-bootstrap' ),
			(string) filemtime( $theme_js ),
			true
		);
	}
}
add_action( 'wp_enqueue_scripts', 'shikkha_enqueue' );

/**
 * SRI on the Bootstrap CSS/JS tags (wp_enqueue has no integrity argument).
 */
function shikkha_sri_style( string $tag, string $handle ): string {
	if ( 'shikkha-bootstrap' !== $handle || str_contains( $tag, 'integrity=' ) ) {
		return $tag;
	}
	$hash = 'sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH';
	// Match "<link " rather than a quoted attribute order (WP versions differ)
	return (string) preg_replace( '/<link\s/', '<link integrity="' . $hash . '" crossorigin="anonymous" ', $tag, 1 );
}
add_filter( 'style_loader_tag', 'shikkha_sri_style', 10, 2 );

function shikkha_sri_script( string $tag, string $handle, string $src ): string {
	if ( 'shikkha-bootstrap' !== $handle || ! str_contains( $src, '.js' ) || str_contains( $tag, 'integrity=' ) ) {
		return $tag;
	}
	$hash = 'sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz';
	return (string) preg_replace( '/<script\s/', '<script integrity="' . $hash . '" crossorigin="anonymous" ', $tag, 1 );
}
add_filter( 'script_loader_tag', 'shikkha_sri_script', 10, 3 );

/* -------------------------------------------------------------------------
 * 4. Dark mode, without a flash of the wrong theme
 *
 * The stored choice must be applied BEFORE first paint, so the script is
 * printed in <head> (wp_head) and runs immediately — not on DOMContentLoaded.
 * ---------------------------------------------------------------------- */
function shikkha_theme_mode_script(): void {
	?>
	<script>
	( function () {
		try {
			var stored = window.localStorage.getItem( 'shikkha.theme' );
			var prefersDark = window.matchMedia( '(prefers-color-scheme: dark)' ).matches;
			var mode = stored === 'dark' || stored === 'light' ? stored : ( prefersDark ? 'dark' : 'light' );
			document.documentElement.setAttribute( 'data-theme', mode );
		} catch ( e ) {
			// localStorage can throw in private mode: fall back to light, silently
			document.documentElement.setAttribute( 'data-theme', 'light' );
		}
	}() );
	</script>
	<?php
}
add_action( 'wp_head', 'shikkha_theme_mode_script', 1 );

/* -------------------------------------------------------------------------
 * 5. Primary menu fallback
 * ---------------------------------------------------------------------- */
/**
 * Menu shown before the user builds one in Appearance → Menus.
 * Keeps the site navigable instead of printing "no menu assigned".
 */
function shikkha_primary_menu_fallback(): void {
	$items = array(
		array(
			'label' => esc_html__( 'Home', 'shikkha' ),
			'url'   => home_url( '/' ),
		),
		array(
			'label' => esc_html__( 'Courses', 'shikkha' ),
			'url'   => home_url( '/courses/' ),
		),
		array(
			'label' => esc_html__( 'Teachers', 'shikkha' ),
			'url'   => home_url( '/teachers/' ),
		),
		array(
			'label' => esc_html__( 'Notices', 'shikkha' ),
			'url'   => home_url( '/notices/' ),
		),
		array(
			'label' => esc_html__( 'Contact', 'shikkha' ),
			'url'   => home_url( '/contact/' ),
		),
	);

	echo '<ul class="navbar-nav mx-auto mb-2 mb-lg-0">';
	foreach ( $items as $item ) {
		echo '<li class="nav-item"><a class="nav-link" href="' . esc_url( $item['url'] ) . '">'
			. esc_html( $item['label'] ) . '</a></li>';
	}
	echo '</ul>';
}

/* -------------------------------------------------------------------------
 * 6. Body classes (day 43) + drop the "no-sidebar" class when a sidebar exists
 * ---------------------------------------------------------------------- */
function shikkha_body_classes( array $classes ): array {
	$classes[] = 'shikkha';

	if ( ! is_active_sidebar( 'sidebar-1' ) ) {
		$classes[] = 'no-sidebar';
	}

	if ( is_singular() && has_post_thumbnail() ) {
		$classes[] = 'has-featured-image';
	}

	return $classes;
}
add_filter( 'body_class', 'shikkha_body_classes' );
