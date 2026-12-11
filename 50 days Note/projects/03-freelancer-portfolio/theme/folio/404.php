<?php
/**
 * 404. Keeps the 404 status — no redirect home.
 *
 * @package Folio
 */

get_header();
?>

<div class="wrap section">
	<div class="notfound">
		<p class="notfound__code" aria-hidden="true">404</p>
		<h1 class="notfound__title"><?php esc_html_e( 'No project at this address', 'folio' ); ?></h1>
		<p class="notfound__text">
			<?php esc_html_e( 'The link is broken or the page moved. The work index is one click away, and there is a search box below.', 'folio' ); ?>
		</p>

		<ul class="notfound__links">
			<li><a class="link-arrow" href="<?php echo esc_url( home_url( '/work/' ) ); ?>"><?php esc_html_e( 'See the work', 'folio' ); ?></a></li>
			<li><a class="link-arrow" href="<?php echo esc_url( home_url( '/#contact' ) ); ?>"><?php esc_html_e( 'Start a project', 'folio' ); ?></a></li>
			<li><a class="link-arrow" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'folio' ); ?></a></li>
		</ul>

		<div class="notfound__search"><?php get_search_form(); ?></div>
	</div>
</div>

<?php
get_footer();
