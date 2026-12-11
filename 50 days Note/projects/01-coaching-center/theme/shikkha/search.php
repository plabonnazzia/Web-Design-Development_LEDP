<?php
/**
 * Search results.
 *
 * @package Shikkha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<div class="container section">
	<header class="page-header">
		<h1 class="page-title">
			<?php
			printf(
				/* translators: %s: search query. */
				esc_html__( 'Search results for “%s”', 'shikkha' ),
				esc_html( get_search_query() )
			);
			?>
		</h1>

		<p class="small">
			<?php
			printf(
				/* translators: %s: number of results. */
				esc_html( _n( '%s result found.', '%s results found.', (int) $GLOBALS['wp_query']->found_posts, 'shikkha' ) ),
				esc_html( number_format_i18n( (int) $GLOBALS['wp_query']->found_posts ) )
			);
			?>
		</p>

		<div class="search-wrap"><?php get_search_form(); ?></div>
	</header>

	<div class="row g-4">
		<?php if ( have_posts() ) : ?>
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<div class="col-md-6">
					<?php get_template_part( 'template-parts/content', get_post_type() ); ?>
				</div>
			<?php endwhile; ?>
		<?php else : ?>
			<div class="col-12">
				<?php get_template_part( 'template-parts/content', 'none' ); ?>
			</div>
		<?php endif; ?>
	</div>

	<?php
	the_posts_pagination(
		array(
			'mid_size'           => 2,
			'prev_text'          => esc_html__( 'Previous', 'shikkha' ),
			'next_text'          => esc_html__( 'Next', 'shikkha' ),
			'screen_reader_text' => esc_html__( 'Search pages', 'shikkha' ),
		)
	);
	?>
</div>

<?php
get_footer();
