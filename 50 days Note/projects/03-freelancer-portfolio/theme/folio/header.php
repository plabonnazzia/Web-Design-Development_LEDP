<?php
/**
 * Header.
 *
 * @package Folio
 */

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#0B0B0F">
	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link" href="#main"><?php esc_html_e( 'Skip to content', 'folio' ); ?></a>

<header class="site-header" id="top">
	<div class="wrap site-header__inner">
		<?php folio_brand(); ?>

		<button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" data-nav-toggle>
			<span class="nav-toggle__icon" aria-hidden="true"></span>
			<span class="screen-reader-text"><?php esc_html_e( 'Menu', 'folio' ); ?></span>
		</button>

		<nav class="nav" id="primary-nav" aria-label="<?php esc_attr_e( 'Primary navigation', 'folio' ); ?>" data-nav>
			<?php folio_primary_nav(); ?>
		</nav>

		<div class="site-header__aside">
			<?php folio_availability_badge(); ?>

			<?php if ( function_exists( 'folio_core_setting' ) && '1' === (string) folio_core_setting( 'enquiries_open', '1' ) ) : ?>
				<a class="btn btn--accent btn--sm" href="<?php echo esc_url( home_url( '/#contact' ) ); ?>">
					<?php esc_html_e( 'Hire me', 'folio' ); ?>
				</a>
			<?php endif; ?>
		</div>
	</div>
</header>

<main id="main" class="site-main">
