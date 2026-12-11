<?php
/**
 * Search results — day 45.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<main id="main" class="site-main" role="main">
	<div class="container">

		<header class="page-header">
			<h1 class="page-title">
				<?php
				/* translators: %s: search query. */
				printf( esc_html__( 'Search results for “%s”', 'shikkha' ), esc_html( get_search_query() ) );
				?>
			</h1>
			<p class="small">
				<?php
				/* translators: %s: number of results found. */
				printf(
					esc_html( _n( '%s result found.', '%s results found.', (int) $wp_query->found_posts, 'shikkha' ) ),
					esc_html( number_format_i18n( (int) $wp_query->found_posts ) )
				);
				?>
			</p>
			<?php get_search_form(); ?>
		</header>

		<div class="<?php echo is_active_sidebar( 'sidebar-1' ) ? 'col-lg-8' : 'col-12'; ?>">

			<?php if ( have_posts() ) : ?>
				<div class="row g-4">
					<?php
					while ( have_posts() ) :
						the_post();
						?>
						<div class="col-md-6">
							<?php get_template_part( 'template-parts/content', get_post_type() ); ?>
						</div>
					<?php endwhile; ?>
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

			<?php else : ?>
				<?php get_template_part( 'template-parts/content', 'none' ); ?>
			<?php endif; ?>

		</div>
	</div>
</main>

<?php
get_footer();
