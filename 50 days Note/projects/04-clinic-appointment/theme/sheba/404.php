<?php
/**
 * 404 — keeps the 404 status, offers the two things a patient needs.
 *
 * @package Sheba
 */

get_header();
?>

<div class="wrap section">
	<div class="notfound">
		<p class="notfound__code" aria-hidden="true">404</p>
		<h1 class="notfound__title"><?php esc_html_e( 'This page is not here', 'sheba' ); ?></h1>
		<p class="notfound__text">
			<?php esc_html_e( 'The link is old or mistyped. If you were trying to book, the form is one click away — and so is the phone number.', 'sheba' ); ?>
		</p>

		<ul class="notfound__links">
			<li><a class="link-arrow" href="<?php echo esc_url( home_url( '/#book' ) ); ?>"><?php esc_html_e( 'Book an appointment', 'sheba' ); ?></a></li>
			<li><a class="link-arrow" href="<?php echo esc_url( home_url( '/doctors/' ) ); ?>"><?php esc_html_e( 'See the doctors', 'sheba' ); ?></a></li>
			<li><a class="link-arrow" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'sheba' ); ?></a></li>
		</ul>

		<p class="notfound__phone"><?php sheba_phone_link(); ?></p>
	</div>
</div>

<?php
get_footer();
