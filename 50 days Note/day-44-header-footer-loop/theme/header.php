<?php
/**
 * Site header — day 44.
 *
 * Responsibilities: doctype, <head> hooks, skip link, navigation, body classes.
 * Nothing here renders page content; that is the template's job.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link" href="#content"><?php esc_html_e( 'Skip to content', 'shikkha' ); ?></a>

<header class="site-header navbar navbar-expand-lg sticky-top" role="banner">
	<div class="container">

		<div class="navbar-brand-wrap d-flex align-items-center">
			<?php if ( has_custom_logo() ) : ?>
				<?php the_custom_logo(); ?>
			<?php else : ?>
				<a class="navbar-brand site-title" href="<?php echo esc_url( home_url( '/' ) ); ?>"
				   rel="home"><?php bloginfo( 'name' ); ?></a>
			<?php endif; ?>
		</div>

		<button class="navbar-toggler" type="button"
		        data-bs-toggle="collapse" data-bs-target="#primaryNav"
		        aria-controls="primaryNav" aria-expanded="false"
		        aria-label="<?php esc_attr_e( 'Toggle primary navigation', 'shikkha' ); ?>">
			<span class="navbar-toggler-icon"></span>
		</button>

		<nav class="collapse navbar-collapse" id="primaryNav"
		     aria-label="<?php esc_attr_e( 'Primary navigation', 'shikkha' ); ?>">
			<?php
			// wp_nav_menu() prints <ul> with the theme's classes; the fallback keeps
			// the site navigable before the user creates a menu.
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'navbar-nav mx-auto mb-2 mb-lg-0',
					'depth'          => 2,
					'fallback_cb'    => 'shikkha_primary_menu_fallback',
				)
			);
			?>

			<div class="header-actions d-flex align-items-center gap-2">
				<button type="button" class="btn btn-sm theme-toggle"
				        id="theme-toggle"
				        aria-pressed="false"
				        aria-label="<?php esc_attr_e( 'Switch to dark theme', 'shikkha' ); ?>">
					<span class="theme-toggle-icon" aria-hidden="true">◐</span>
					<span class="theme-toggle-text"><?php esc_html_e( 'Theme', 'shikkha' ); ?></span>
				</button>

				<?php if ( has_nav_menu( 'primary' ) ) : ?>
					<a class="btn btn-warning btn-sm fw-semibold header-cta"
					   href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">
						<?php esc_html_e( 'Admission', 'shikkha' ); ?>
					</a>
				<?php endif; ?>
			</div>
		</nav>
	</div>
</header>

<div id="content" class="site-content">
