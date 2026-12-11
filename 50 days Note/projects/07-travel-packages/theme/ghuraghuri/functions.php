<?php
/**
 * Ghuraghuri — a travel theme that assumes very little.
 *
 * @package Ghuraghuri
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GHURAGHURI_THEME_VERSION', '1.0.0' );

require_once get_template_directory() . '/inc/template-tags.php';
require_once get_template_directory() . '/inc/customizer.php';
require_once get_template_directory() . '/inc/block-patterns.php';

/** Setup. */
function ghuraghuri_theme_setup(): void {
	load_theme_textdomain( 'ghuraghuri', get_template_directory() . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 60,
			'width'       => 220,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'responsive-embeds' );
	add_editor_style( 'assets/css/editor.css' );

	add_image_size( 'ghuraghuri-card', 720, 460, true );
	add_image_size( 'ghuraghuri-hero', 1600, 900, true );

	register_nav_menus(
		array(
			'primary' => __( 'Primary menu', 'ghuraghuri' ),
			'footer'  => __( 'Footer menu', 'ghuraghuri' ),
		)
	);
}
add_action( 'after_setup_theme', 'ghuraghuri_theme_setup' );

/** Widget areas. */
function ghuraghuri_theme_widgets(): void {
	register_sidebar(
		array(
			'name'          => __( 'Footer', 'ghuraghuri' ),
			'id'            => 'footer-1',
			'description'   => __( 'Sits beside the contact details in the footer.', 'ghuraghuri' ),
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="widget__title">',
			'after_title'   => '</h2>',
		)
	);
}
add_action( 'widgets_init', 'ghuraghuri_theme_widgets' );

/** Assets. */
function ghuraghuri_theme_assets(): void {
	$dir = get_template_directory();
	$uri = get_template_directory_uri();

	wp_enqueue_style(
		'ghuraghuri-fonts',
		'https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Work+Sans:wght@400;500;600&display=swap',
		array(),
		GHURAGHURI_THEME_VERSION
	);

	// Cache-busting by modification time, in a variable: one stat per file
	// instead of one per enqueue call.
	$style_version = (string) filemtime( $dir . '/style.css' );
	$css_version   = (string) filemtime( $dir . '/assets/css/theme.css' );
	$js_version    = (string) filemtime( $dir . '/assets/js/theme.js' );

	wp_enqueue_style( 'ghuraghuri-style', get_stylesheet_uri(), array(), $style_version );
	wp_enqueue_style( 'ghuraghuri-theme', $uri . '/assets/css/theme.css', array( 'ghuraghuri-style' ), $css_version );

	wp_enqueue_script( 'ghuraghuri-theme', $uri . '/assets/js/theme.js', array(), $js_version, true );

	// The only thing the script needs to know that PHP has not already printed.
	wp_localize_script(
		'ghuraghuri-theme',
		'ghuraghuriData',
		array(
			'quoteUrl' => esc_url_raw( rest_url( 'ghuraghuri/v1/quote' ) ),
			'toursUrl' => esc_url_raw( rest_url( 'ghuraghuri/v1/tours' ) ),
			'money'    => '৳',
		)
	);

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'ghuraghuri_theme_assets' );

/** Body classes. */
function ghuraghuri_theme_body_class( array $classes ): array {
	$classes[] = 'ghuraghuri';

	if ( is_singular( 'ghuraghuri_package' ) ) {
		$classes[] = 'is-tour';
	}

	return $classes;
}
add_filter( 'body_class', 'ghuraghuri_theme_body_class' );

/** Preload the two web fonts the design leans on. */
function ghuraghuri_theme_resource_hints( array $urls, string $relation ): array {
	if ( 'preconnect' === $relation ) {
		$urls[] = array(
			'href' => 'https://fonts.gstatic.com',
			'crossorigin',
		);
	}

	return $urls;
}
add_filter( 'wp_resource_hints', 'ghuraghuri_theme_resource_hints', 10, 2 );

/** Say something when the plugin is missing instead of showing an empty site. */
function ghuraghuri_theme_plugin_notice(): void {
	if ( ! current_user_can( 'activate_plugins' ) || function_exists( 'ghuraghuri_is_active' ) ) {
		return;
	}

	printf(
		'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s</p></div>',
		esc_html__( 'Ghuraghuri:', 'ghuraghuri' ),
		esc_html__( 'the Ghuraghuri Core plugin is not active, so there are no tours to show. The theme still renders.', 'ghuraghuri' )
	);
}
add_action( 'admin_notices', 'ghuraghuri_theme_plugin_notice' );

/** The text domain is shared with the plugin on purpose — one project, one .pot each. */
function ghuraghuri_theme_excerpt_length(): int {
	return 26;
}
add_filter( 'excerpt_length', 'ghuraghuri_theme_excerpt_length' );
