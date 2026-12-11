<?php
/**
 * 404.
 *
 * @package Basha
 */

get_header();
?>

<div class="wrap section">
	<div class="notfound">
		<p class="notfound__code" aria-hidden="true">404</p>
		<h1 class="notfound__title"><?php esc_html_e( 'That listing has moved on', 'basha' ); ?></h1>
		<p class="notfound__text">
			<?php esc_html_e( 'Properties get sold and links get old. The archive is current, and the filters will get you back to something real.', 'basha' ); ?>
		</p>

		<ul class="notfound__links">
			<li><a class="link-arrow" href="<?php echo esc_url( basha_archive_url() ); ?>"><?php esc_html_e( 'All properties', 'basha' ); ?></a></li>
			<li><a class="link-arrow" href="<?php echo esc_url( add_query_arg( 'purpose', 'rent', basha_archive_url() ) ); ?>"><?php esc_html_e( 'Rentals', 'basha' ); ?></a></li>
			<li><a class="link-arrow" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'basha' ); ?></a></li>
		</ul>

		<p class="notfound__phone"><?php basha_phone_link( 'btn btn--ghost btn--sm' ); ?></p>
	</div>
</div>

<?php
get_footer();
