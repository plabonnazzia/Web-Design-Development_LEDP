<?php
/**
 * 404 — and it must send a 404 status, which WordPress does by itself as long as
 * nothing calls status_header( 200 ). No redirect to the home page: that breaks
 * the back button and hides broken links from you.
 *
 * @package Swad
 */

get_header();
?>

<div class="wrap section">
	<div class="notfound">
		<p class="notfound__code" aria-hidden="true">404</p>

		<h1 class="notfound__title"><?php esc_html_e( 'That dish is not on the menu', 'swad' ); ?></h1>

		<p class="notfound__text">
			<?php esc_html_e( 'The page you were looking for has moved or never existed. Nothing has been charged and nothing is booked — here are three better ways to go.', 'swad' ); ?>
		</p>

		<ul class="notfound__links">
			<li><a class="link-arrow" href="<?php echo esc_url( home_url( '/menu/' ) ); ?>"><?php esc_html_e( 'Read the full menu', 'swad' ); ?></a></li>
			<li><a class="link-arrow" href="<?php echo esc_url( home_url( '/#book' ) ); ?>"><?php esc_html_e( 'Book a table', 'swad' ); ?></a></li>
			<li><a class="link-arrow" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to the home page', 'swad' ); ?></a></li>
		</ul>

		<div class="notfound__search">
			<h2 class="notfound__subtitle"><?php esc_html_e( 'Or search', 'swad' ); ?></h2>
			<?php get_search_form(); ?>
		</div>

		<?php if ( shortcode_exists( 'swad_hours' ) ) : ?>
			<div class="notfound__hours">
				<h2 class="notfound__subtitle"><?php esc_html_e( 'We are open', 'swad' ); ?></h2>
				<?php echo do_shortcode( '[swad_hours compact="yes"]' ); ?>
			</div>
		<?php endif; ?>
	</div>
</div>

<?php
get_footer();
