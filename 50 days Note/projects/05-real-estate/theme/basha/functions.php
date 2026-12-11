<?php
/**
 * Basha setup.
 *
 * @package Basha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Theme supports, menus, image sizes. */
define( 'BASHA_VERSION', '1.0.0' );

function basha_setup(): void {
	load_theme_textdomain( 'basha', get_template_directory() . '/languages' );

	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 64,
			'width'       => 240,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/editor.css' );

	add_image_size( 'basha-card', 720, 480, true );
	add_image_size( 'basha-hero', 1440, 720, true );

	register_nav_menus(
		array(
			'primary' => __( 'Primary menu', 'basha' ),
			'footer'  => __( 'Footer menu', 'basha' ),
			'legal'   => __( 'Legal menu', 'basha' ),
		)
	);
}
add_action( 'after_setup_theme', 'basha_setup' );

/** Content width. */
function basha_content_width(): void {
	$GLOBALS['content_width'] = 760;
}
add_action( 'after_setup_theme', 'basha_content_width', 0 );

/** Widget areas. */
function basha_widgets(): void {
	register_sidebar(
		array(
			'name'          => __( 'Sidebar', 'basha' ),
			'id'            => 'sidebar-1',
			'description'   => __( 'Shown next to notes and search results.', 'basha' ),
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="widget__title">',
			'after_title'   => '</h2>',
		)
	);

	foreach ( array( 1, 2, 3 ) as $i ) {
		register_sidebar(
			array(
				/* translators: %d: footer column number. */
				'name'          => sprintf( __( 'Footer column %d', 'basha' ), $i ),
				'id'            => 'footer-' . $i,
				'before_widget' => '<section id="%1$s" class="widget %2$s">',
				'after_widget'  => '</section>',
				'before_title'  => '<h2 class="widget__title">',
				'after_title'   => '</h2>',
			)
		);
	}
}
add_action( 'widgets_init', 'basha_widgets' );

/** Styles and scripts. */
function basha_assets(): void {
	$dir = get_template_directory();
	$uri = get_template_directory_uri();

	wp_enqueue_style(
		'basha-fonts',
		'https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,700&family=Inter:wght@400;500;600&family=Hind+Siliguri:wght@400;600&display=swap',
		array(),
		BASHA_VERSION
	);

	wp_enqueue_style( 'basha-style', get_stylesheet_uri(), array(), (string) filemtime( $dir . '/style.css' ) );
	wp_enqueue_style( 'basha-theme', $uri . '/assets/css/theme.css', array( 'basha-style' ), (string) filemtime( $dir . '/assets/css/theme.css' ) );

	wp_enqueue_script(
		'basha-theme',
		$uri . '/assets/js/theme.js',
		array(),
		(string) filemtime( $dir . '/assets/js/theme.js' ),
		true
	);

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'basha_assets' );

/** Body classes. */
function basha_body_classes( array $classes ): array {
	$classes[] = 'basha';

	if ( ! is_active_sidebar( 'sidebar-1' ) ) {
		$classes[] = 'no-sidebar';
	}

	if ( is_post_type_archive( 'basha_property' ) || is_tax( array( 'basha_area', 'basha_type' ) ) ) {
		$classes[] = 'is-listing';
	}

	return $classes;
}
add_filter( 'body_class', 'basha_body_classes' );

/** Excerpt length for property cards. */
function basha_excerpt_length(): int {
	return 24;
}
add_filter( 'excerpt_length', 'basha_excerpt_length' );

/** Admin notice while the plugin is off — the theme renders, it just has no data. */
function basha_plugin_notice(): void {
	if ( ! current_user_can( 'activate_plugins' ) || function_exists( 'basha_core_is_active' ) ) {
		return;
	}

	printf(
		'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s</p></div>',
		esc_html__( 'Basha:', 'basha' ),
		esc_html__( 'the Basha Core plugin is not active, so there are no properties, no search form and no viewing requests. The pages still render.', 'basha' )
	);
}
add_action( 'admin_notices', 'basha_plugin_notice' );

/** The archive lives at /properties/ whatever the site's permalink setting is. */
function basha_archive_url(): string {
	$link = get_post_type_archive_link( 'basha_property' );

	return $link ? $link : home_url( '/properties/' );
}

require_once get_template_directory() . '/inc/template-tags.php';
require_once get_template_directory() . '/inc/customizer.php';
require_once get_template_directory() . '/inc/block-patterns.php';
