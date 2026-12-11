<?php
/**
 * Kajkhoj Starter — a small theme, on purpose.
 *
 * The idea of a starter theme is that it does the boring parts (header, footer,
 * loop, menus) and gets out of the way. Anything specific to jobs lives in the
 * Kajkhoj plugin, so the theme survives the plugin being switched off.
 *
 * @package Kajkhoj_Starter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KAJKHOJ_STARTER_VERSION', '1.0.0' );

/** Setup. */
function kajkhoj_starter_setup(): void {
	load_theme_textdomain( 'kajkhoj-starter', get_template_directory() . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 56,
			'width'       => 220,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/editor.css' );

	register_nav_menus(
		array(
			'primary' => __( 'Primary menu', 'kajkhoj-starter' ),
			'footer'  => __( 'Footer menu', 'kajkhoj-starter' ),
		)
	);
}
add_action( 'after_setup_theme', 'kajkhoj_starter_setup' );

/** Widget areas: a sidebar and one footer strip. */
function kajkhoj_starter_widgets(): void {
	register_sidebar(
		array(
			'name'          => __( 'Sidebar', 'kajkhoj-starter' ),
			'id'            => 'sidebar-1',
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="widget__title">',
			'after_title'   => '</h2>',
		)
	);

	register_sidebar(
		array(
			'name'          => __( 'Footer', 'kajkhoj-starter' ),
			'id'            => 'footer-1',
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="widget__title">',
			'after_title'   => '</h2>',
		)
	);
}
add_action( 'widgets_init', 'kajkhoj_starter_widgets' );

/** Assets. One stylesheet, one small script, both versioned by file time. */
function kajkhoj_starter_assets(): void {
	$dir = get_template_directory();
	$uri = get_template_directory_uri();

	wp_enqueue_style(
		'kajkhoj-fonts',
		'https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;700&family=Inter:wght@400;500;600&display=swap',
		array(),
		KAJKHOJ_STARTER_VERSION
	);

	wp_enqueue_style( 'kajkhoj-starter', get_stylesheet_uri(), array(), (string) filemtime( $dir . '/style.css' ) );
	wp_enqueue_style( 'kajkhoj-theme', $uri . '/assets/css/theme.css', array( 'kajkhoj-starter' ), (string) filemtime( $dir . '/assets/css/theme.css' ) );

	wp_enqueue_script( 'kajkhoj-theme', $uri . '/assets/js/theme.js', array(), (string) filemtime( $dir . '/assets/js/theme.js' ), true );

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'kajkhoj_starter_assets' );

/** Body classes. */
function kajkhoj_starter_body_class( array $classes ): array {
	$classes[] = 'kajkhoj-starter';

	if ( ! is_active_sidebar( 'sidebar-1' ) ) {
		$classes[] = 'no-sidebar';
	}

	return $classes;
}
add_filter( 'body_class', 'kajkhoj_starter_body_class' );

/** A plain notice when the job plugin is missing — a starter theme should say so. */
function kajkhoj_starter_plugin_notice(): void {
	if ( ! current_user_can( 'activate_plugins' ) || function_exists( 'kajkhoj_is_active' ) ) {
		return;
	}

	printf(
		'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s</p></div>',
		esc_html__( 'Kajkhoj Starter:', 'kajkhoj-starter' ),
		esc_html__( 'the Kajkhoj plugin is not active. The theme still renders, but there are no jobs, no filters and no applications.', 'kajkhoj-starter' )
	);
}
add_action( 'admin_notices', 'kajkhoj_starter_plugin_notice' );

require_once get_template_directory() . '/inc/template-tags.php';
