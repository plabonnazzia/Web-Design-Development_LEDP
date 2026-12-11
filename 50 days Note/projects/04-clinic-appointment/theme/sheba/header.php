<?php
/**
 * Header with a top utility bar (phone, hours, emergency note) over the main nav.
 *
 * @package Sheba
 */

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#0F766E">
	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link" href="#main"><?php esc_html_e( 'Skip to content', 'sheba' ); ?></a>

<div class="topbar">
	<div class="wrap topbar__inner">
		<p class="topbar__hours">
			<span class="topbar__dot" aria-hidden="true"></span>
			<?php echo esc_html( get_theme_mod( 'sheba_hours', __( 'Sat–Thu, 9:00 am – 8:00 pm (demo)', 'sheba' ) ) ); ?>
		</p>

		<?php
		$sheba_emergency = (string) get_theme_mod( 'sheba_emergency', '' );

		if ( '' !== $sheba_emergency ) :
			?>
			<p class="topbar__emergency"><?php echo esc_html( $sheba_emergency ); ?></p>
		<?php endif; ?>

		<?php sheba_phone_link(); ?>
	</div>
</div>

<header class="site-header" id="top">
	<div class="wrap site-header__inner">
		<?php sheba_brand(); ?>

		<button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" data-nav-toggle>
			<span class="nav-toggle__icon" aria-hidden="true"></span>
			<span class="nav-toggle__text"><?php esc_html_e( 'Menu', 'sheba' ); ?></span>
		</button>

		<nav class="nav" id="primary-nav" aria-label="<?php esc_attr_e( 'Primary navigation', 'sheba' ); ?>" data-nav>
			<?php sheba_primary_nav(); ?>
		</nav>

		<div class="site-header__aside">
			<a class="btn btn--primary" href="<?php echo esc_url( home_url( '/#book' ) ); ?>">
				<?php esc_html_e( 'Book appointment', 'sheba' ); ?>
			</a>
		</div>
	</div>
</header>

<main id="main" class="site-main">
