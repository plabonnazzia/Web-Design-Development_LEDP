<?php
/**
 * Swad — theme setup.
 *
 * Design rule for this theme: nothing here decides what a *booking* is or what
 * a *dish* costs. Those live in the Swad Core plugin. The theme reads, renders
 * and never writes, so a restaurant can change theme without losing a booking.
 *
 * Every call into the plugin is wrapped in function_exists(), so activating
 * this theme before the plugin shows a friendly notice instead of a fatal.
 *
 * @package Swad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SWAD_VERSION', '1.0.0' );

/**
 * Setup.
 */
function swad_setup(): void {
	load_theme_textdomain( 'swad', get_template_directory() . '/languages' );

	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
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
			'height'      => 56,
			'width'       => 200,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);

	// A dish photo is 4:3 on the menu page and square in the card grid.
	add_image_size( 'swad-dish', 720, 540, true );
	add_image_size( 'swad-card', 560, 420, true );

	register_nav_menus(
		array(
			'primary' => __( 'Primary menu (header)', 'swad' ),
			'footer'  => __( 'Footer menu', 'swad' ),
			'legal'   => __( 'Legal links (footer bottom)', 'swad' ),
		)
	);

	// Editor colour palette mirrors the CSS custom properties, so a client
	// cannot pick a colour that the theme has no token for.
	add_theme_support(
		'editor-color-palette',
		array(
			array(
				'name'  => __( 'Maroon', 'swad' ),
				'slug'  => 'brand',
				'color' => '#8B1E2D',
			),
			array(
				'name'  => __( 'Saffron', 'swad' ),
				'slug'  => 'gold',
				'color' => '#C98A16',
			),
			array(
				'name'  => __( 'Ink', 'swad' ),
				'slug'  => 'ink',
				'color' => '#221A16',
			),
			array(
				'name'  => __( 'Paper', 'swad' ),
				'slug'  => 'paper',
				'color' => '#FFFDF8',
			),
			array(
				'name'  => __( 'Almond', 'swad' ),
				'slug'  => 'almond',
				'color' => '#F7EFE4',
			),
		)
	);

	add_theme_support( 'disable-custom-colors' );
}
add_action( 'after_setup_theme', 'swad_setup' );

/**
 * Content width — used by oEmbeds and wide blocks.
 */
function swad_content_width(): void {
	$GLOBALS['content_width'] = apply_filters( 'swad_content_width', 1180 );
}
add_action( 'after_setup_theme', 'swad_content_width', 0 );

/**
 * Front-end assets.
 *
 * No framework, no jQuery. One stylesheet, one deferred script, two fonts.
 * Versions come from filemtime() so a deploy never serves a stale cache.
 */
function swad_enqueue_assets(): void {
	$theme_uri = get_template_directory_uri();
	$theme_dir = get_template_directory();

	// Fonts: Fraunces for display, Inter for text, Hind Siliguri for Bangla.
	// Two families + one: three requests, all display=swap.
	wp_enqueue_style(
		'swad-fonts',
		'https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,700&family=Inter:wght@400;500;600&family=Hind+Siliguri:wght@400;600&display=swap',
		array(),
		SWAD_VERSION
	);

	wp_enqueue_style(
		'swad-theme',
		$theme_uri . '/assets/css/theme.css',
		array( 'swad-fonts' ),
		(string) filemtime( $theme_dir . '/assets/css/theme.css' )
	);

	wp_enqueue_script(
		'swad-theme',
		$theme_uri . '/assets/js/theme.js',
		array(),
		(string) filemtime( $theme_dir . '/assets/js/theme.js' ),
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'swad_enqueue_assets' );

/**
 * Preconnect to the font host — saves a round trip on the first paint.
 */
function swad_resource_hints( array $hints, string $relation ): array {
	if ( 'preconnect' === $relation ) {
		$hints[] = array(
			'href'        => 'https://fonts.gstatic.com',
			'crossorigin' => 'anonymous',
		);
		$hints[] = 'https://fonts.googleapis.com';
	}

	return $hints;
}
add_filter( 'wp_resource_hints', 'swad_resource_hints', 10, 2 );

/**
 * Widget areas: one sidebar, three footer columns.
 */
function swad_widgets_init(): void {
	register_sidebar(
		array(
			'name'          => __( 'Blog sidebar', 'swad' ),
			'id'            => 'sidebar-1',
			'description'   => __( 'Shown beside blog posts and archives.', 'swad' ),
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
				'name'          => sprintf( __( 'Footer column %d', 'swad' ), $i ),
				'id'            => 'footer-' . $i,
				'description'   => __( 'One of the three footer columns.', 'swad' ),
				'before_widget' => '<section id="%1$s" class="widget %2$s">',
				'after_widget'  => '</section>',
				'before_title'  => '<h2 class="widget__title">',
				'after_title'   => '</h2>',
			)
		);
	}
}
add_action( 'widgets_init', 'swad_widgets_init' );

/**
 * Body classes that describe state the CSS needs.
 */
function swad_body_classes( array $classes ): array {
	if ( ! is_active_sidebar( 'sidebar-1' ) || is_front_page() ) {
		$classes[] = 'no-sidebar';
	}

	if ( is_singular( 'swad_dish' ) ) {
		$classes[] = 'is-dish';
	}

	return $classes;
}
add_filter( 'body_class', 'swad_body_classes' );

/**
 * Excerpt tweaks: the menu uses the excerpt as a description, so it should be
 * a sentence, not a truncated paragraph with an ellipsis glued on.
 */
function swad_excerpt_length(): int {
	return 28;
}
add_filter( 'excerpt_length', 'swad_excerpt_length' );

function swad_excerpt_more(): string {
	return '…';
}
add_filter( 'excerpt_more', 'swad_excerpt_more' );

require_once get_template_directory() . '/inc/template-tags.php';
require_once get_template_directory() . '/inc/customizer.php';
require_once get_template_directory() . '/inc/block-patterns.php';

/**
 * Admin notice when the companion plugin is missing.
 *
 * A theme that silently renders nothing where the menu should be is a support
 * ticket. This says exactly what is wrong and links to the fix.
 */
function swad_plugin_notice(): void {
	if ( function_exists( 'swad_core_table' ) ) {
		return;
	}

	$screen = get_current_screen();

	if ( ! $screen || 'themes' !== $screen->id ) {
		return;
	}
	?>
	<div class="notice notice-warning">
		<p>
			<strong><?php esc_html_e( 'Swad Core is not active.', 'swad' ); ?></strong>
			<?php esc_html_e( 'This theme renders the menu, opening hours and booking form from the Swad Core plugin. Activate it, or those sections will stay empty.', 'swad' ); ?>
		</p>
	</div>
	<?php
}
add_action( 'admin_notices', 'swad_plugin_notice' );
