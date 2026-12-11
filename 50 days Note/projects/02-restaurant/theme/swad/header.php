<?php
/**
 * Header: skip link, brand, navigation, opening state and a booking button.
 *
 * The <head> order matters here: charset first, then viewport, then title,
 * then wp_head() last — the order WordPress documents, and the order browsers
 * actually want for the preload scanner.
 *
 * @package Swad
 */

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

<a class="skip-link" href="#main"><?php esc_html_e( 'Skip to content', 'swad' ); ?></a>

<header class="site-header" id="top">
	<div class="wrap site-header__inner">
		<div class="brand">
			<?php swad_brand( 'header' ); ?>
		</div>

		<button class="nav-toggle" type="button"
			aria-expanded="false"
			aria-controls="primary-nav"
			data-nav-toggle>
			<span class="nav-toggle__bars" aria-hidden="true"></span>
			<span class="nav-toggle__label"><?php esc_html_e( 'Menu', 'swad' ); ?></span>
		</button>

		<nav class="nav" id="primary-nav" aria-label="<?php esc_attr_e( 'Primary navigation', 'swad' ); ?>" data-nav>
			<?php swad_primary_nav(); ?>
		</nav>

		<div class="site-header__aside">
			<?php swad_open_badge(); ?>

			<?php
			$booking_page = get_page_by_path( 'book-a-table' );
			$booking_url  = $booking_page ? get_permalink( $booking_page ) : home_url( '/#book' );
			?>
			<a class="btn btn--primary btn--sm" href="<?php echo esc_url( $booking_url ); ?>">
				<?php esc_html_e( 'Book a table', 'swad' ); ?>
			</a>
		</div>
	</div>
</header>

<main id="main" class="site-main">
