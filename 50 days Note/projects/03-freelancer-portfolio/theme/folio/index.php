<?php
/**
 * Fallback template: blog index, archives and search.
 *
 * @package Folio
 */

get_header();
?>

<div class="wrap layout">
	<div class="layout__main">
		<header class="page-head">
			<h1 class="page-head__title">
				<?php
				if ( is_search() ) {
					printf(
						/* translators: %s: search query. */
						esc_html__( 'Results for “%s”', 'folio' ),
						esc_html( get_search_query() )
					);
				} elseif ( is_archive() ) {
					the_archive_title();
				} elseif ( is_home() && ! is_front_page() ) {
					single_post_title();
				} else {
					esc_html_e( 'Latest', 'folio' );
				}
				?>
			</h1>
		</header>

		<?php if ( have_posts() ) : ?>
			<div class="card-grid card-grid--two">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/content', 'card' );
				endwhile;
				?>
			</div>

			<?php folio_pagination(); ?>
		<?php else : ?>
			<?php get_template_part( 'template-parts/content', 'none' ); ?>
		<?php endif; ?>
	</div>

	<?php get_sidebar(); ?>
</div>

<?php
get_footer();
