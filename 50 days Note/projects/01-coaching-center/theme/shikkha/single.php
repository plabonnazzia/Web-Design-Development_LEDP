<?php
/**
 * Single post / single course / single notice.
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

			<?php
			while ( have_posts() ) :
				the_post();
				$shikkha_type = get_post_type();
				?>
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'single-entry' ); ?>>

					<header class="entry-header">
						<?php if ( 'shikkha_notice' === $shikkha_type ) : ?>
							<p class="notice-header-meta">
								<?php
								shikkha_new_badge( (int) get_the_ID() );
								shikkha_pinned_marker( (int) get_the_ID() );
								?>
							</p>
						<?php endif; ?>

						<h1 class="entry-title"><?php the_title(); ?></h1>

						<?php shikkha_entry_meta(); ?>

						<?php if ( 'shikkha_course' === $shikkha_type ) : ?>
							<?php shikkha_course_facts( (int) get_the_ID() ); ?>
							<p>
								<a class="btn btn-warning fw-semibold" href="<?php echo esc_url( home_url( '/#admission' ) ); ?>">
									<?php esc_html_e( 'Apply for this course (demo)', 'shikkha' ); ?>
								</a>
							</p>
						<?php endif; ?>
					</header>

					<?php if ( has_post_thumbnail() ) : ?>
						<figure class="entry-thumbnail">
							<?php
							the_post_thumbnail(
								'shikkha-hero',
								array(
									'class'   => 'img-fluid rounded',
									'loading' => 'eager',
								)
							);
							?>
						</figure>
					<?php endif; ?>

					<div class="entry-content">
						<?php
						the_content();

						wp_link_pages(
							array(
								'before' => '<nav class="page-links" aria-label="' . esc_attr__( 'Page', 'shikkha' ) . '">',
								'after'  => '</nav>',
							)
						);
						?>
					</div>

					<?php if ( 'shikkha_teacher' === $shikkha_type ) : ?>
						<?php
						$shikkha_designation = (string) get_post_meta( get_the_ID(), '_shikkha_designation', true );
						if ( '' !== $shikkha_designation ) :
							?>
							<p class="teacher-designation">
								<?php echo esc_html( $shikkha_designation ); ?>
							</p>
						<?php endif; ?>
					<?php endif; ?>
				</article>

				<?php
				the_post_navigation(
					array(
						'prev_text' => '<span class="small">' . esc_html__( 'Previous', 'shikkha' ) . '</span><br>%title',
						'next_text' => '<span class="small">' . esc_html__( 'Next', 'shikkha' ) . '</span><br>%title',
					)
				);

				if ( comments_open() || get_comments_number() ) {
					comments_template();
				}
			endwhile;
			?>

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
