<?php
/**
 * 404.
 *
 * @package Ghuraghuri
 */

get_header();
?>

<div class="wrap section">
	<h1 class="page-hero__title"><?php esc_html_e( 'We cannot find that trail', 'ghuraghuri' ); ?></h1>
	<p class="page-hero__text"><?php esc_html_e( 'The page may have been a departure date that has since left. The calendar is current.', 'ghuraghuri' ); ?></p>
	<p class="notfound__actions">
		<a class="btn btn--primary" href="<?php echo esc_url( ghuraghuri_tours_url() ); ?>"><?php esc_html_e( 'See all tours', 'ghuraghuri' ); ?></a>
		<a class="btn btn--ghost" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'ghuraghuri' ); ?></a>
	</p>
</div>

<?php
get_footer();
