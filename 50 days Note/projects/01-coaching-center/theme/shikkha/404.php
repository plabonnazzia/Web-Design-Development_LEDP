<?php
/**
 * 404 — a navigation page. The status stays 404 on purpose.
 *
 * @package Shikkha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<div class="container section">
	<div class="row justify-content-center">
		<div class="col-lg-8 text-center">

			<p class="display-1 fw-bold" aria-hidden="true">404</p>
			<h1 class="page-title"><?php esc_html_e( 'That page is not here', 'shikkha' ); ?></h1>

			<p>
				<?php esc_html_e( 'The link may be old, or the page may have been renamed. Try a search, or use the menu above.', 'shikkha' ); ?>
			</p>

			<div class="mx-auto my-4" style="max-width: 420px;">
				<?php get_search_form(); ?>
			</div>

			<p class="mb-5">
				<a class="btn btn-outline-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>">
					<?php esc_html_e( 'Back to the homepage', 'shikkha' ); ?>
				</a>
			</p>

			<?php if ( post_type_exists( 'shikkha_notice' ) ) : ?>
				<h2 class="h5"><?php esc_html_e( 'Latest notices', 'shikkha' ); ?></h2>
				<?php echo do_shortcode( '[shikkha_notices count="3"]' ); ?>
			<?php endif; ?>
		</div>
	</div>
</div>

<?php
get_footer();
