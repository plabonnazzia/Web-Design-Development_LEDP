<?php
/**
 * 404.
 *
 * @package Kajkhoj_Starter
 */

get_header();
?>

<div class="wrap section">
	<h1 class="page-hero__title"><?php esc_html_e( 'That page is not here', 'kajkhoj-starter' ); ?></h1>
	<p class="page-hero__text">
		<?php esc_html_e( 'Job links go stale when a vacancy closes. The board itself is current — and a closed job still answers on its own URL with the date it closed.', 'kajkhoj-starter' ); ?>
	</p>

	<p class="notfound__actions">
		<a class="btn btn--primary" href="<?php echo esc_url( kajkhoj_starter_board_url() ); ?>"><?php esc_html_e( 'Browse jobs', 'kajkhoj-starter' ); ?></a>
		<a class="btn btn--ghost" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'kajkhoj-starter' ); ?></a>
	</p>
</div>

<?php
get_footer();
