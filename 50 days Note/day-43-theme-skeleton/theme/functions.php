<?php
/**
 * Shikkha Skeleton — theme setup (day 43).
 *
 * Every function here is prefixed `shikkha_` to avoid collisions with plugins,
 * and every string is translatable with the `shikkha-skeleton` text domain.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SHIKKHA_SKELETON_VERSION', '1.0.0' );

/**
 * Theme supports, menus, image sizes, translations.
 * Runs on `after_setup_theme`: early enough for supports, late enough for WP to be ready.
 */
function shikkha_skeleton_setup(): void {
	// Let WordPress manage <title> (never hardcode it in header.php)
	add_theme_support( 'title-tag' );

	// Featured images + the sizes our cards need
	add_theme_support( 'post-thumbnails' );
	add_image_size( 'shikkha-card', 640, 400, true );   // course / teacher cards
	add_image_size( 'shikkha-hero', 1440, 810, true );  // front-page hero

	// Modern markup + sane editor defaults
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'custom-logo', array(
		'height'      => 48,
		'width'       => 180,
		'flex-height' => true,
		'flex-width'  => true,
	) );

	// Navigation locations printed later with wp_nav_menu()
	register_nav_menus(
		array(
			'primary' => esc_html__( 'Primary menu', 'shikkha-skeleton' ),
			'footer'  => esc_html__( 'Footer menu', 'shikkha-skeleton' ),
		)
	);

	// Translations: /languages/shikkha-skeleton-bn_BD.mo etc.
	load_theme_textdomain( 'shikkha-skeleton', get_template_directory() . '/languages' );
}
add_action( 'after_setup_theme', 'shikkha_skeleton_setup' );

/**
 * Front-end styles and scripts.
 *
 * CDN assets carry the same SHA-384 hashes computed (by downloading the files)
 * during day 29. When a CDN file changes, the hash changes — that is the point.
 */
function shikkha_skeleton_enqueue(): void {
	// Bootstrap 5.3.3 CSS (CDN, integrity pinned)
	wp_enqueue_style(
		'shikkha-bootstrap',
		'https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/5.3.3/css/bootstrap.min.css',
		array(),
		'5.3.3'
	);

	// Google Fonts: Poppins (Latin) + Hind Siliguri (Bangla)
	wp_enqueue_style(
		'shikkha-fonts',
		'https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600&family=Poppins:wght@400;600;700&display=swap',
		array(),
		null
	);

	// The theme stylesheet — filemtime() gives free cache-busting
	wp_enqueue_style(
		'shikkha-style',
		get_stylesheet_uri(),
		array( 'shikkha-bootstrap' ),
		(string) filemtime( get_stylesheet_directory() . '/style.css' )
	);

	// Bootstrap bundle in the footer (needs nothing before paint)
	wp_enqueue_script(
		'shikkha-bootstrap',
		'https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/5.3.3/js/bootstrap.bundle.min.js',
		array(),
		'5.3.3',
		true
	);

	// Theme JS, dependent on Bootstrap, also in the footer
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

	// Threaded comments only when the template will actually render them
	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'shikkha_skeleton_enqueue' );

/**
 * Add integrity + crossorigin to the two CDN tags.
 *
 * wp_enqueue_* has no SRI argument, so we filter the printed tag. This keeps the
 * SRI discipline from the static days without hand-writing <link> tags.
 */
function shikkha_skeleton_sri( string $tag, string $handle, string $href ): string {
	$map = array(
		'shikkha-bootstrap' => 'sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH',
	);
	// The same handle is used for CSS and JS, so decide by file extension.
	if ( ! isset( $map[ $handle ] ) || str_contains( $tag, 'integrity=' ) ) {
		return $tag;
	}
	if ( str_contains( $href, '.css' ) ) {
		// Match "<link " instead of a quoted attribute order (WP versions differ)
		return (string) preg_replace(
			'/<link\s/',
			'<link integrity="' . $map[ $handle ] . '" crossorigin="anonymous" ',
			$tag,
			1
		);
	}
	return $tag;
}
add_filter( 'style_loader_tag', 'shikkha_skeleton_sri', 10, 3 );

function shikkha_skeleton_sri_script( string $tag, string $handle, string $src ): string {
	$map = array(
		'shikkha-bootstrap' => 'sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz',
	);
	if ( ! isset( $map[ $handle ] ) || ! str_contains( $src, 'bootstrap' ) || str_contains( $tag, 'integrity=' ) ) {
		return $tag;
	}
	return (string) preg_replace(
		'/<script\s/',
		'<script integrity="' . $map[ $handle ] . '" crossorigin="anonymous" ',
		$tag,
		1
	);
}
add_filter( 'script_loader_tag', 'shikkha_skeleton_sri_script', 10, 3 );

/**
 * Resource hints for the Google Fonts origins (PERF: prerender the DNS + TLS).
 */
function shikkha_skeleton_resource_hints( array $urls, string $relation ): array {
	if ( 'preconnect' === $relation ) {
		$urls[] = array(
			'href'        => 'https://fonts.gstatic.com',
			'crossorigin' => 'anonymous',
		);
	}
	return $urls;
}
add_filter( 'wp_resource_hints', 'shikkha_skeleton_resource_hints', 10, 2 );

/**
 * Body classes that later templates use for styling without touching markup.
 */
function shikkha_skeleton_body_classes( array $classes ): array {
	$classes[] = 'shikkha';

	if ( is_singular() && has_post_thumbnail() ) {
		$classes[] = 'has-featured-image';
	}
	if ( ! is_active_sidebar( 'sidebar-1' ) ) {
		$classes[] = 'no-sidebar';
	}

	return $classes;
}
add_filter( 'body_class', 'shikkha_skeleton_body_classes' );

/**
 * Content width for oEmbeds and wide blocks (classic-theme requirement).
 */
function shikkha_skeleton_content_width(): void {
	$GLOBALS['content_width'] = 1140;
}
add_action( 'after_setup_theme', 'shikkha_skeleton_content_width', 0 );
