<?php
/**
 * Header.
 *
 * @package Kajkhoj_Starter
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

<a class="skip-link" href="#main"><?php esc_html_e( 'Skip to content', 'kajkhoj-starter' ); ?></a>

<header class="site-header">
	<div class="wrap site-header__inner">
		<?php kajkhoj_starter_brand(); ?>

		<button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" data-nav-toggle>
			<?php esc_html_e( 'Menu', 'kajkhoj-starter' ); ?>
		</button>

		<nav class="nav" id="primary-nav" aria-label="<?php esc_attr_e( 'Primary navigation', 'kajkhoj-starter' ); ?>" data-nav>
			<?php kajkhoj_starter_nav(); ?>
		</nav>

		<p class="site-header__cta">
			<a class="btn btn--primary btn--sm" href="<?php echo esc_url( home_url( '/post-a-job/' ) ); ?>">
				<?php esc_html_e( 'Post a job', 'kajkhoj-starter' ); ?>
			</a>
		</p>
	</div>
</header>

<main id="main" class="site-main">
