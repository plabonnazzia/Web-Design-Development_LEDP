<?php
/**
 * Shikkha theme setup.
 *
 * Responsibilities: theme supports, menus, widget areas, asset loading,
 * dark-mode boot script, and includes for Customizer / template tags / patterns.
 *
 * Presentation only. Content types and shortcodes live in the shikkha-core
 * plugin so that switching themes never destroys data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SHIKKHA_THEME_VERSION', '1.0.0' );
define( 'SHIKKHA_THEME_DIR', get_template_directory() );
define( 'SHIKKHA_THEME_URI', get_template_directory_uri() );

/* -------------------------------------------------------------------------
 * 1. Setup
 * ---------------------------------------------------------------------- */
/**
 * Theme supports, menus, image sizes, translations.
 */
function shikkha_setup(): void {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support(
		'custom-header',
		array(
			'width'       => 1440,
			'height'      => 540,
			'flex-height' => true,
			'header-text' => false,
		)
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
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'block-template-parts' );

	// Card + hero sizes match the design spec (640×400 and 1440×810)
	add_image_size( 'shikkha-card', 640, 400, true );
	add_image_size( 'shikkha-hero', 1440, 810, true );

	register_nav_menus(
		array(
			'primary' => __( 'Primary menu', 'shikkha' ),
			'footer'  => __( 'Footer menu', 'shikkha' ),
			'legal'   => __( 'Legal links', 'shikkha' ),
		)
	);

	load_theme_textdomain( 'shikkha', SHIKKHA_THEME_DIR . '/languages' );
}
add_action( 'after_setup_theme', 'shikkha_setup' );

/**
 * Content width for oEmbeds / wide blocks.
 */
function shikkha_content_width(): void {
	$GLOBALS['content_width'] = 1140;
}
add_action( 'after_setup_theme', 'shikkha_content_width', 0 );

/* -------------------------------------------------------------------------
 * 2. Widget areas
 * ---------------------------------------------------------------------- */
/**
 * Sidebar + three footer columns.
 */
function shikkha_widgets_init(): void {
	$areas = array(
		'sidebar-1' => __( 'Sidebar', 'shikkha' ),
		'footer-1'  => __( 'Footer column 1', 'shikkha' ),
		'footer-2'  => __( 'Footer column 2', 'shikkha' ),
		'footer-3'  => __( 'Footer column 3', 'shikkha' ),
	);

	foreach ( $areas as $id => $name ) {
		register_sidebar(
			array(
				'name'          => $name,
				'id'            => $id,
				'before_widget' => '<section id="%1$s" class="widget %2$s">',
				'after_widget'  => '</section>',
				'before_title'  => '<h2 class="widget-title h6">',
				'after_title'   => '</h2>',
			)
		);
	}
}
add_action( 'widgets_init', 'shikkha_widgets_init' );

/* -------------------------------------------------------------------------
 * 3. Assets
 * ---------------------------------------------------------------------- */
/**
 * Enqueue styles and scripts.
 *
 * Bootstrap 5.3.3 comes from cdnjs with the SHA-384 integrity hash computed by
 * downloading the file (day 29). Fonts are Poppins (Latin) + Hind Siliguri
 * (Bangla), both open-licensed.
 */
function shikkha_enqueue_assets(): void {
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
		SHIKKHA_THEME_VERSION
	);

	$theme_css = SHIKKHA_THEME_DIR . '/assets/css/theme.css';
	wp_enqueue_style(
		'shikkha-theme',
		SHIKKHA_THEME_URI . '/assets/css/theme.css',
		array( 'shikkha-bootstrap' ),
		file_exists( $theme_css ) ? (string) filemtime( $theme_css ) : SHIKKHA_THEME_VERSION
	);

	wp_enqueue_script(
		'shikkha-bootstrap',
		'https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/5.3.3/js/bootstrap.bundle.min.js',
		array(),
		'5.3.3',
		true
	);

	$theme_js = SHIKKHA_THEME_DIR . '/assets/js/theme.js';
	wp_enqueue_script(
		'shikkha-theme',
		SHIKKHA_THEME_URI . '/assets/js/theme.js',
		array( 'shikkha-bootstrap' ),
		file_exists( $theme_js ) ? (string) filemtime( $theme_js ) : SHIKKHA_THEME_VERSION,
		true
	);

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'shikkha_enqueue_assets' );

/**
 * Add integrity + crossorigin to the two Bootstrap CDN tags.
 *
 * @param string $tag    The tag HTML.
 * @param string $handle Style handle.
 * @return string
 */
function shikkha_bootstrap_css_sri( string $tag, string $handle ): string {
	if ( 'shikkha-bootstrap' !== $handle || str_contains( $tag, 'integrity=' ) ) {
		return $tag;
	}

	$hash = 'sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH';

	// Match "<link " rather than a quoted attribute order: WordPress formats the
	// tag differently across versions (id/href order, single vs double quotes).
	return (string) preg_replace( '/<link\s/', '<link integrity="' . $hash . '" crossorigin="anonymous" ', $tag, 1 );
}
add_filter( 'style_loader_tag', 'shikkha_bootstrap_css_sri', 10, 2 );

/**
 * SRI for the Bootstrap bundle.
 *
 * @param string $tag    The tag HTML.
 * @param string $handle Script handle.
 * @param string $src    Script src.
 * @return string
 */
function shikkha_bootstrap_js_sri( string $tag, string $handle, string $src ): string {
	if ( 'shikkha-bootstrap' !== $handle || ! str_contains( $src, 'bootstrap' ) || str_contains( $tag, 'integrity=' ) ) {
		return $tag;
	}

	$hash = 'sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz';

	// Same reasoning as the stylesheet: match "<script " and insert the attributes,
	// so an id or a different quoting style cannot silently disable SRI.
	return (string) preg_replace( '/<script\s/', '<script integrity="' . $hash . '" crossorigin="anonymous" ', $tag, 1 );
}
add_filter( 'script_loader_tag', 'shikkha_bootstrap_js_sri', 10, 3 );

/**
 * Preconnect to the font host.
 *
 * @param array  $hints    Existing hints.
 * @param string $relation Relation type.
 * @return array
 */
function shikkha_resource_hints( array $hints, string $relation ): array {
	if ( 'preconnect' === $relation ) {
		$hints[] = array(
			'href'        => 'https://fonts.gstatic.com',
			'crossorigin' => 'anonymous',
		);
	}

	return $hints;
}
add_filter( 'wp_resource_hints', 'shikkha_resource_hints', 10, 2 );

/* -------------------------------------------------------------------------
 * 4. Dark mode — applied BEFORE first paint to avoid a flash
 * ---------------------------------------------------------------------- */
/**
 * Print the theme-mode boot script in the head.
 *
 * Priority order: explicit visitor choice (localStorage) → site default
 * (Customizer) → OS preference. Never a footer script: that flashes.
 */
function shikkha_theme_mode_boot(): void {
	$site_default = get_theme_mod( 'shikkha_dark_by_default', false ) ? 'dark' : 'light';
	?>
	<script>
	( function () {
		try {
			var stored = window.localStorage.getItem( 'shikkha.theme' );
			var siteDefault = <?php echo wp_json_encode( $site_default ); ?>;
			var prefersDark = window.matchMedia && window.matchMedia( '(prefers-color-scheme: dark)' ).matches;
			var mode = ( stored === 'dark' || stored === 'light' )
				? stored
				: ( siteDefault === 'dark' ? 'dark' : ( prefersDark ? 'dark' : 'light' ) );
			document.documentElement.setAttribute( 'data-theme', mode );
		} catch ( e ) {
			document.documentElement.setAttribute( 'data-theme', 'light' );
		}
	}() );
	</script>
	<?php
}
add_action( 'wp_head', 'shikkha_theme_mode_boot', 2 );

/* -------------------------------------------------------------------------
 * 5. Body classes
 * ---------------------------------------------------------------------- */
/**
 * Helpers for CSS that depends on context, not markup.
 *
 * @param array $classes Body classes.
 * @return array
 */
function shikkha_body_classes( array $classes ): array {
	$classes[] = 'shikkha';

	if ( ! is_active_sidebar( 'sidebar-1' ) ) {
		$classes[] = 'no-sidebar';
	}

	if ( is_singular() && has_post_thumbnail() ) {
		$classes[] = 'has-thumbnail';
	}

	if ( is_front_page() ) {
		$classes[] = 'is-front';
	}

	return $classes;
}
add_filter( 'body_class', 'shikkha_body_classes' );

/* -------------------------------------------------------------------------
 * 6. Includes
 * ---------------------------------------------------------------------- */
require_once SHIKKHA_THEME_DIR . '/inc/template-tags.php';
require_once SHIKKHA_THEME_DIR . '/inc/customizer.php';
require_once SHIKKHA_THEME_DIR . '/inc/block-patterns.php';

/* -------------------------------------------------------------------------
 * 7. Plugin dependency: degrade, never fatal
 * ---------------------------------------------------------------------- */
/**
 * Tell the editor when shikkha-core is missing instead of showing empty sections.
 */
function shikkha_plugin_notice(): void {
	if ( ! current_user_can( 'install_plugins' ) || post_type_exists( 'shikkha_course' ) ) {
		return;
	}

	echo '<div class="notice notice-warning"><p>';
	esc_html_e( 'The Shikkha Core plugin is not active, so courses, teachers, notices and the admission form are unavailable. Install and activate it to complete this demo site.', 'shikkha' );
	echo '</p></div>';
}
add_action( 'admin_notices', 'shikkha_plugin_notice' );
