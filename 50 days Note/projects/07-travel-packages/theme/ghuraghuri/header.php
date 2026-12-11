<?php
/**
 * Header.
 *
 * @package Ghuraghuri
 */

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link" href="#main"><?php esc_html_e( 'Skip to content', 'ghuraghuri' ); ?></a>

<header class="site-header">
	<div class="wrap site-header__inner">
		<?php ghuraghuri_brand(); ?>

		<button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" data-nav-toggle>
			<?php esc_html_e( 'Menu', 'ghuraghuri' ); ?>
		</button>

		<nav class="nav" id="primary-nav" aria-label="<?php esc_attr_e( 'Primary navigation', 'ghuraghuri' ); ?>" data-nav>
			<?php ghuraghuri_nav(); ?>
		</nav>

		<p class="site-header__phone">
			<a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', ghuraghuri_mod( 'ghuraghuri_phone', '01XXXXXXXXX' ) ) ); ?>">
				<?php echo esc_html( ghuraghuri_mod( 'ghuraghuri_phone', '01XXXXXXXXX' ) ); ?>
			</a>
		</p>
	</div>
</header>

<main id="main" class="site-main">
