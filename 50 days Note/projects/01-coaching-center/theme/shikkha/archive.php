<?php
/**
 * Archive: course archive, notice archive, categories, tags, dates, authors.
 *
 * @package Shikkha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$shikkha_sidebar           = is_active_sidebar( 'sidebar-1' );
$shikkha_is_course_archive = is_post_type_archive( 'shikkha_course' );
?>

<div class="container section">

	<header class="page-header">
		<?php
		add_filter( 'get_the_archive_title_prefix', '__return_empty_string' );
		the_archive_title( '<h1 class="page-title">', '</h1>' );
		remove_filter( 'get_the_archive_title_prefix', '__return_empty_string' );

		the_archive_description( '<div class="archive-description">', '</div>' );
		?>
	</header>

	<div class="row g-4">
		<div class="<?php echo $shikkha_sidebar ? 'col-lg-8' : 'col-12'; ?>">

			<?php if ( have_posts() ) : ?>

				<div class="row g-4">
					<?php
					while ( have_posts() ) :
						the_post();
						?>
						<div class="<?php echo $shikkha_is_course_archive ? 'col-md-6' : 'col-md-6'; ?>">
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

		<?php if ( $shikkha_sidebar ) : ?>
			<aside class="col-lg-4" aria-label="<?php esc_attr_e( 'Sidebar', 'shikkha' ); ?>">
				<?php get_sidebar(); ?>
			</aside>
		<?php endif; ?>
	</div>
</div>

<?php
get_footer();
