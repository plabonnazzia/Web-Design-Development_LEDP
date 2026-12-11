<?php
/**
 * Folio — theme setup.
 *
 * Same division as the earlier projects: this file renders, the plugin decides.
 * The theme can be active without Folio Core: the portfolio sections simply do
 * not appear, and an admin notice says why.
 *
 * @package Folio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FOLIO_VERSION', '1.0.0' );

/** Setup. */
function folio_setup(): void {
	load_theme_textdomain( 'folio', get_template_directory() . '/languages' );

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
			'height'      => 48,
			'width'       => 180,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);

	// 16:10 covers read better in a tight grid than 4:3.
	add_image_size( 'folio-card', 800, 500, true );
	add_image_size( 'folio-hero', 1600, 900, true );

	register_nav_menus(
		array(
			'primary' => __( 'Primary menu (header)', 'folio' ),
			'footer'  => __( 'Footer menu', 'folio' ),
		)
	);

	add_theme_support(
		'editor-color-palette',
		array(
			array(
				'name'  => __( 'Ink', 'folio' ),
				'slug'  => 'ink',
				'color' => '#0B0B0F',
			),
			array(
				'name'  => __( 'Lime', 'folio' ),
				'slug'  => 'lime',
				'color' => '#D4FF3F',
			),
			array(
				'name'  => __( 'Paper', 'folio' ),
				'slug'  => 'paper',
				'color' => '#F4F4F0',
			),
			array(
				'name'  => __( 'Slate', 'folio' ),
				'slug'  => 'slate',
				'color' => '#8A8A96',
			),
		)
	);

	add_theme_support( 'disable-custom-colors' );
}
add_action( 'after_setup_theme', 'folio_setup' );

/** Content width. */
function folio_content_width(): void {
	$GLOBALS['content_width'] = apply_filters( 'folio_content_width', 1200 );
}
add_action( 'after_setup_theme', 'folio_content_width', 0 );

/**
 * Assets: one stylesheet, one script, two font families. No framework, no
 * jQuery on the front end.
 */
function folio_enqueue_assets(): void {
	$uri = get_template_directory_uri();
	$dir = get_template_directory();

	wp_enqueue_style(
		'folio-fonts',
		'https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;700&family=Inter:wght@400;500;600&display=swap',
		array(),
		FOLIO_VERSION
	);

	wp_enqueue_style(
		'folio-theme',
		$uri . '/assets/css/theme.css',
		array( 'folio-fonts' ),
		(string) filemtime( $dir . '/assets/css/theme.css' )
	);

	wp_enqueue_script(
		'folio-theme',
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
add_action( 'wp_enqueue_scripts', 'folio_enqueue_assets' );

/** Preconnect to the font host. */
function folio_resource_hints( array $hints, string $relation ): array {
	if ( 'preconnect' === $relation ) {
		$hints[] = array(
			'href'        => 'https://fonts.gstatic.com',
			'crossorigin' => 'anonymous',
		);
	}

	return $hints;
}
add_filter( 'wp_resource_hints', 'folio_resource_hints', 10, 2 );

/** One sidebar, two footer columns. */
function folio_widgets_init(): void {
	register_sidebar(
		array(
			'name'          => __( 'Blog sidebar', 'folio' ),
			'id'            => 'sidebar-1',
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="widget__title">',
			'after_title'   => '</h2>',
		)
	);

	for ( $i = 1; $i <= 2; $i++ ) {
		register_sidebar(
			array(
				/* translators: %d: footer column number. */
				'name'          => sprintf( __( 'Footer column %d', 'folio' ), $i ),
				'id'            => 'footer-' . $i,
				'before_widget' => '<section id="%1$s" class="widget %2$s">',
				'after_widget'  => '</section>',
				'before_title'  => '<h2 class="widget__title">',
				'after_title'   => '</h2>',
			)
		);
	}
}
add_action( 'widgets_init', 'folio_widgets_init' );

/** Body classes used by the CSS. */
function folio_body_classes( array $classes ): array {
	if ( ! is_active_sidebar( 'sidebar-1' ) ) {
		$classes[] = 'no-sidebar';
	}

	if ( is_singular( 'folio_project' ) ) {
		$classes[] = 'is-project';
	}

	return $classes;
}
add_filter( 'body_class', 'folio_body_classes' );

/** Excerpt length for cards. */
function folio_excerpt_length(): int {
	return 26;
}
add_filter( 'excerpt_length', 'folio_excerpt_length' );

function folio_excerpt_more(): string {
	return '…';
}
add_filter( 'excerpt_more', 'folio_excerpt_more' );

require_once get_template_directory() . '/inc/template-tags.php';
require_once get_template_directory() . '/inc/customizer.php';
require_once get_template_directory() . '/inc/block-patterns.php';

/**
 * Notice when the plugin is missing — on the themes screen and, once, on the
 * dashboard, because the front page will look emptier without it.
 */
function folio_plugin_notice(): void {
	if ( function_exists( 'folio_core_is_active' ) ) {
		return;
	}

	$screen = get_current_screen();

	if ( ! $screen || ! in_array( $screen->id, array( 'themes', 'dashboard' ), true ) ) {
		return;
	}

	if ( 'dashboard' === $screen->id && get_user_meta( get_current_user_id(), 'folio_notice_dismissed', true ) ) {
		return;
	}
	?>
	<div class="notice notice-warning">
		<p>
			<strong><?php esc_html_e( 'Folio Core is not active.', 'folio' ); ?></strong>
			<?php esc_html_e( 'The work grid, skills and enquiry form come from the Folio Core plugin. Activate it to fill the portfolio.', 'folio' ); ?>
		</p>
	</div>
	<?php
}
add_action( 'admin_notices', 'folio_plugin_notice' );

/**
 * "Available for work" badge, driven by a plugin setting.
 * Returns nothing when the plugin is off or the badge is disabled.
 */
function folio_availability_badge(): void {
	if ( ! function_exists( 'folio_core_setting' ) ) {
		return;
	}

	if ( '1' !== (string) folio_core_setting( 'available', '1' ) ) {
		return;
	}

	$text = (string) folio_core_setting( 'availability', __( 'Available for work', 'folio' ) );
	?>
<p class="badge-available">
	<span class="badge-available__dot" aria-hidden="true"></span>
	<?php echo esc_html( $text ); ?>
</p>
	<?php
}
