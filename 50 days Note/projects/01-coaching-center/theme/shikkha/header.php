<?php
/**
 * Site header.
 *
 * @package Shikkha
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

<a class="skip-link" href="#main"><?php esc_html_e( 'Skip to main content', 'shikkha' ); ?></a>

<header class="site-header navbar navbar-expand-lg sticky-top" role="banner">
	<div class="container">

		<?php shikkha_brand(); ?>

		<button class="navbar-toggler" type="button"
				data-bs-toggle="collapse" data-bs-target="#primaryNav"
				aria-controls="primaryNav" aria-expanded="false"
				aria-label="<?php esc_attr_e( 'Toggle primary navigation', 'shikkha' ); ?>">
			<span class="navbar-toggler-icon"></span>
		</button>

		<nav class="collapse navbar-collapse" id="primaryNav"
			aria-label="<?php esc_attr_e( 'Primary navigation', 'shikkha' ); ?>">

			<?php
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

			<div class="header-tools d-flex align-items-center gap-2">
				<button type="button" id="theme-toggle" class="btn btn-sm theme-toggle"
						aria-pressed="false"
						aria-label="<?php esc_attr_e( 'Switch theme', 'shikkha' ); ?>">
					<span aria-hidden="true">◐</span>
					<span class="theme-toggle-text"><?php esc_html_e( 'Theme', 'shikkha' ); ?></span>
				</button>

				<a class="btn btn-warning btn-sm fw-semibold header-cta"
					href="<?php echo esc_url( shikkha_option( 'cta_url' ) ); ?>">
					<?php echo esc_html( shikkha_option( 'cta_label' ) ); ?>
				</a>
			</div>
		</nav>
	</div>
</header>

<main id="main" class="site-main" role="main">
