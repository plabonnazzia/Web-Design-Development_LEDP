<?php
/**
 * Header: a thin utility bar, then the brand, nav and a call button.
 *
 * @package Basha
 */

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#132A3A">
	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link" href="#main"><?php esc_html_e( 'Skip to content', 'basha' ); ?></a>

<div class="topbar">
	<div class="wrap topbar__inner">
		<p class="topbar__hours"><?php echo esc_html( get_theme_mod( 'basha_hours', __( 'Sat–Thu, 10:00 am – 7:00 pm', 'basha' ) ) ); ?></p>
		<p class="topbar__address"><?php echo esc_html( get_theme_mod( 'basha_address', __( 'Demo Tower, Agrabad, Chattogram (demo address)', 'basha' ) ) ); ?></p>
		<?php basha_phone_link( 'topbar__phone' ); ?>
	</div>
</div>

<header class="site-header">
	<div class="wrap site-header__inner">
		<?php basha_brand(); ?>

		<button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" data-nav-toggle>
			<span class="nav-toggle__bars" aria-hidden="true"></span>
			<span><?php esc_html_e( 'Menu', 'basha' ); ?></span>
		</button>

		<nav class="nav" id="primary-nav" aria-label="<?php esc_attr_e( 'Primary navigation', 'basha' ); ?>" data-nav>
			<?php basha_primary_nav(); ?>
		</nav>

		<div class="site-header__aside">
			<a class="btn btn--primary btn--sm" href="<?php echo esc_url( basha_archive_url() ); ?>">
				<?php esc_html_e( 'See all properties', 'basha' ); ?>
			</a>
		</div>
	</div>
</header>

<main id="main" class="site-main">
