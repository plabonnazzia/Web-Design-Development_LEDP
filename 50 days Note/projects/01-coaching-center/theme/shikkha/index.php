<?php
/**
 * Fallback template — blog index, and the last resort for every URL.
 *
 * @package Shikkha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<div class="container section">
	<div class="row g-4">
		<div class="<?php echo is_active_sidebar( 'sidebar-1' ) ? 'col-lg-8' : 'col-12'; ?>">

			<?php if ( is_home() && ! is_front_page() ) : ?>
				<header class="page-header">
					<h1 class="page-title"><?php single_post_title(); ?></h1>
				</header>
			<?php endif; ?>

			<?php if ( have_posts() ) : ?>

				<div class="post-list">
					<?php
					while ( have_posts() ) :
						the_post();
						get_template_part( 'template-parts/content', get_post_type() );
					endwhile;
					?>
				</div>

				<?php
				the_posts_pagination(
					array(
						'mid_size'           => 2,
						'prev_text'          => esc_html__( 'Previous', 'shikkha' ),
						'next_text'          => esc_html__( 'Next', 'shikkha' ),
						'screen_reader_text' => esc_html__( 'Posts navigation', 'shikkha' ),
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

<?php
get_footer();
