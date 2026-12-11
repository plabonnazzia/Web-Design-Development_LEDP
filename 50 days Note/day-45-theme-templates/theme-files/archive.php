<?php
/**
 * Archive — day 45.
 *
 * Serves categories, tags, authors, dates AND custom post type archives, because
 * this file is further down the hierarchy than any archive-*.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<main id="main" class="site-main" role="main">
	<div class="container">

		<header class="page-header">
			<?php
			// the_archive_title() prints "Category: News"; strip the prefix.
			add_filter( 'get_the_archive_title_prefix', '__return_empty_string' );
			the_archive_title( '<h1 class="page-title">', '</h1>' );
			remove_filter( 'get_the_archive_title_prefix', '__return_empty_string' );

			the_archive_description( '<div class="archive-description">', '</div>' );
			?>
		</header>

		<div class="row g-4">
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
							'screen_reader_text' => esc_html__( 'Archive pages', 'shikkha' ),
						)
					);
					?>

				<?php else : ?>
					<?php get_template_part( 'template-parts/content', 'none' ); ?>
				<?php endif; ?>

			</div>

			<?php if ( is_active_sidebar( 'sidebar-1' ) ) : ?>
				<aside class="col-lg-4" aria-label="<?php esc_attr_e( 'Sidebar', 'shikkha' ); ?>">
					<?php get_sidebar(); ?>
				</aside>
			<?php endif; ?>
		</div>
	</div>
</main>

<?php
get_footer();
