<?php
/**
 * Static page — day 45.
 *
 * Column width adapts: with no widgets in the sidebar the content takes the full
 * grid instead of leaving a hole.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$has_sidebar = is_active_sidebar( 'sidebar-1' );
$content_col = $has_sidebar ? 'col-lg-8' : 'col-12';
?>

<main id="main" class="site-main" role="main">
	<div class="container">
		<div class="row g-4">
			<div class="<?php echo esc_attr( $content_col ); ?>">

				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<article id="post-<?php the_ID(); ?>" <?php post_class( 'page-entry' ); ?>>
						<header class="entry-header">
							<h1 class="entry-title"><?php the_title(); ?></h1>
						</header>

						<?php if ( has_post_thumbnail() ) : ?>
							<figure class="entry-thumbnail">
								<?php the_post_thumbnail( 'shikkha-hero', array( 'class' => 'img-fluid rounded', 'loading' => 'lazy' ) ); ?>
							</figure>
						<?php endif; ?>

						<div class="entry-content">
							<?php the_content(); ?>
						</div>

						<?php
						// Pages can be paginated too (<!--nextpage-->)
						wp_link_pages(
							array(
								'before' => '<nav class="page-links" aria-label="' . esc_attr__( 'Page', 'shikkha' ) . '">',
								'after'  => '</nav>',
							)
						);
						?>
					</article>

					<?php
					if ( comments_open() || get_comments_number() ) {
						comments_template();
					}
				endwhile;
				?>

			</div>

			<?php if ( $has_sidebar ) : ?>
				<aside class="col-lg-4" aria-label="<?php esc_attr_e( 'Sidebar', 'shikkha' ); ?>">
					<?php get_sidebar(); ?>
				</aside>
			<?php endif; ?>
		</div>
	</div>
</main>

<?php
get_footer();
