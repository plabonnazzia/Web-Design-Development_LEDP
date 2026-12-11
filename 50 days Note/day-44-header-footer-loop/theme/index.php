<?php
/**
 * Blog index / final fallback — day 44.
 *
 * The Loop, moved into a template part so every other template can reuse it.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<main id="main" class="site-main" role="main">
	<div class="container">

		<?php if ( is_home() && ! is_front_page() ) : ?>
			<header class="page-header">
				<h1 class="page-title"><?php single_post_title(); ?></h1>
			</header>
		<?php endif; ?>

		<div class="row g-4">
			<div class="col-lg-8">

				<?php if ( have_posts() ) : ?>

					<div class="post-list">
						<?php
						while ( have_posts() ) :
							the_post();
							// Loads template-parts/content-{post_type}.php if it exists
							get_template_part( 'template-parts/content', get_post_type() );
						endwhile;
						?>
					</div>

					<?php
					the_posts_pagination(
						array(
							'mid_size'  => 2,
							'prev_text' => esc_html__( 'Previous', 'shikkha' ),
							'next_text' => esc_html__( 'Next', 'shikkha' ),
							'class'     => 'pagination-wrap',
						)
					);
					?>

				<?php else : ?>
					<?php get_template_part( 'template-parts/content', 'none' ); ?>
				<?php endif; ?>

			</div>

			<?php if ( is_active_sidebar( 'sidebar-1' ) ) : ?>
				<aside class="col-lg-4" aria-label="<?php esc_attr_e( 'Sidebar', 'shikkha' ); ?>">
					<?php dynamic_sidebar( 'sidebar-1' ); ?>
				</aside>
			<?php endif; ?>
		</div>
	</div>
</main>

<?php
get_footer();
