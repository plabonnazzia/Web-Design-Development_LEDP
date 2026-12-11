<?php
/**
 * Single post / single CPT item — day 45.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<main id="main" class="site-main" role="main">
	<div class="container">
		<div class="row g-4">
			<div class="col-lg-8">

				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<article id="post-<?php the_ID(); ?>" <?php post_class( 'single-entry' ); ?>>

						<header class="entry-header">
							<h1 class="entry-title"><?php the_title(); ?></h1>
							<p class="entry-meta small">
								<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>">
									<?php echo esc_html( get_the_date() ); ?>
								</time>
								<?php
								$terms = get_the_term_list( get_the_ID(), 'shikkha_course_category', ' · ', ', ' );
								if ( $terms && ! is_wp_error( $terms ) ) {
									echo wp_kses_post( $terms );
								}
								?>
							</p>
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

						<footer class="entry-footer small">
							<?php
							$tags = get_the_tag_list( '', ' ' );
							if ( $tags ) {
								echo '<p>' . wp_kses_post( $tags ) . '</p>';
							}
							?>
						</footer>
					</article>

					<?php
					the_post_navigation(
						array(
							'prev_text' => '<span class="nav-label small">' . esc_html__( 'Previous', 'shikkha' ) . '</span><br>%title',
							'next_text' => '<span class="nav-label small">' . esc_html__( 'Next', 'shikkha' ) . '</span><br>%title',
						)
					);

					// Comment form only when the discussion settings allow it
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
</main>

<?php
get_footer();
