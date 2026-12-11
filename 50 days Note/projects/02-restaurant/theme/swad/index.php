<?php
/**
 * The fallback template — every URL that has no more specific template ends up
 * here. It has to work for a blog index, an archive and a search result.
 *
 * @package Swad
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
						esc_html__( 'Results for “%s”', 'swad' ),
						esc_html( get_search_query() )
					);
				} elseif ( is_archive() ) {
					the_archive_title();
				} elseif ( is_home() && ! is_front_page() ) {
					single_post_title();
				} else {
					esc_html_e( 'Latest', 'swad' );
				}
				?>
			</h1>

			<?php the_archive_description( '<div class="page-head__desc">', '</div>' ); ?>
		</header>

		<?php if ( have_posts() ) : ?>
			<div class="card-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/content', 'card' );
				endwhile;
				?>
			</div>

			<?php swad_pagination(); ?>
		<?php else : ?>
			<?php get_template_part( 'template-parts/content', 'none' ); ?>
		<?php endif; ?>
	</div>

	<?php get_sidebar(); ?>
</div>

<?php
get_footer();
