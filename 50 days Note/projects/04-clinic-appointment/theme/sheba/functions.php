<?php
/**
 * Sheba — theme setup.
 *
 * Division of labour, same as every project in this repo: the plugin decides
 * who is bookable and when, this theme only renders it. Every call into the
 * plugin is guarded, so the theme works (with emptier pages) if it is off.
 *
 * @package Sheba
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SHEBA_VERSION', '1.0.0' );

/** Setup. */
function sheba_setup(): void {
	load_theme_textdomain( 'sheba', get_template_directory() . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/editor.css' );

	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' )
	);

	add_theme_support(
		'custom-logo',
		array(
			'height'      => 52,
			'width'       => 200,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);

	// Portrait crop for doctors, landscape for articles.
	add_image_size( 'sheba-portrait', 480, 560, true );
	add_image_size( 'sheba-card', 720, 480, true );

	register_nav_menus(
		array(
			'primary' => __( 'Primary menu (header)', 'sheba' ),
			'footer'  => __( 'Footer menu', 'sheba' ),
			'legal'   => __( 'Legal links', 'sheba' ),
		)
	);

	add_theme_support(
		'editor-color-palette',
		array(
			array(
				'name'  => __( 'Teal', 'sheba' ),
				'slug'  => 'teal',
				'color' => '#0F766E',
			),
			array(
				'name'  => __( 'Sky', 'sheba' ),
				'slug'  => 'sky',
				'color' => '#0EA5E9',
			),
			array(
				'name'  => __( 'Ink', 'sheba' ),
				'slug'  => 'ink',
				'color' => '#0F172A',
			),
			array(
				'name'  => __( 'Mist', 'sheba' ),
				'slug'  => 'mist',
				'color' => '#F1F5F9',
			),
		)
	);

	add_theme_support( 'disable-custom-colors' );
}
add_action( 'after_setup_theme', 'sheba_setup' );

/** Content width. */
function sheba_content_width(): void {
	$GLOBALS['content_width'] = apply_filters( 'sheba_content_width', 1160 );
}
add_action( 'after_setup_theme', 'sheba_content_width', 0 );

/** Assets. */
function sheba_enqueue_assets(): void {
	$uri = get_template_directory_uri();
	$dir = get_template_directory();

	wp_enqueue_style(
		'sheba-fonts',
		'https://fonts.googleapis.com/css2?family=Manrope:wght@500;600;700;800&family=Inter:wght@400;500;600&family=Hind+Siliguri:wght@400;600&display=swap',
		array(),
		SHEBA_VERSION
	);

	wp_enqueue_style(
		'sheba-theme',
		$uri . '/assets/css/theme.css',
		array( 'sheba-fonts' ),
		(string) filemtime( $dir . '/assets/css/theme.css' )
	);

	wp_enqueue_script(
		'sheba-theme',
		$uri . '/assets/js/theme.js',
		array(),
		(string) filemtime( $dir . '/assets/js/theme.js' ),
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'sheba_enqueue_assets' );

/** Preconnect for the font host. */
function sheba_resource_hints( array $hints, string $relation ): array {
	if ( 'preconnect' === $relation ) {
		$hints[] = array(
			'href'        => 'https://fonts.gstatic.com',
			'crossorigin' => 'anonymous',
		);
	}

	return $hints;
}
add_filter( 'wp_resource_hints', 'sheba_resource_hints', 10, 2 );

/** Widget areas. */
function sheba_widgets_init(): void {
	register_sidebar(
		array(
			'name'          => __( 'Blog sidebar', 'sheba' ),
			'id'            => 'sidebar-1',
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="widget__title">',
			'after_title'   => '</h2>',
		)
	);

	for ( $i = 1; $i <= 3; $i++ ) {
		register_sidebar(
			array(
				/* translators: %d: footer column number. */
				'name'          => sprintf( __( 'Footer column %d', 'sheba' ), $i ),
				'id'            => 'footer-' . $i,
				'before_widget' => '<section id="%1$s" class="widget %2$s">',
				'after_widget'  => '</section>',
				'before_title'  => '<h2 class="widget__title">',
				'after_title'   => '</h2>',
			)
		);
	}
}
add_action( 'widgets_init', 'sheba_widgets_init' );

/** Body classes. */
function sheba_body_classes( array $classes ): array {
	if ( ! is_active_sidebar( 'sidebar-1' ) ) {
		$classes[] = 'no-sidebar';
	}

	if ( is_singular( 'sheba_doctor' ) ) {
		$classes[] = 'is-doctor';
	}

	return $classes;
}
add_filter( 'body_class', 'sheba_body_classes' );

/** Excerpt length. */
function sheba_excerpt_length(): int {
	return 26;
}
add_filter( 'excerpt_length', 'sheba_excerpt_length' );

function sheba_excerpt_more(): string {
	return '…';
}
add_filter( 'excerpt_more', 'sheba_excerpt_more' );

require_once get_template_directory() . '/inc/template-tags.php';
require_once get_template_directory() . '/inc/customizer.php';
require_once get_template_directory() . '/inc/block-patterns.php';

/** Admin notice when the plugin is missing. */
function sheba_plugin_notice(): void {
	if ( function_exists( 'sheba_core_is_active' ) ) {
		return;
	}

	$screen = get_current_screen();

	if ( ! $screen || 'themes' !== $screen->id ) {
		return;
	}
	?>
	<div class="notice notice-warning">
		<p>
			<strong><?php esc_html_e( 'Sheba Core is not active.', 'sheba' ); ?></strong>
			<?php esc_html_e( 'Doctor profiles, departments and the appointment form come from the Sheba Core plugin. Activate it, or those sections stay empty.', 'sheba' ); ?>
		</p>
	</div>
	<?php
}
add_action( 'admin_notices', 'sheba_plugin_notice' );
