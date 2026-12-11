<?php
/**
 * Single post.
 *
 * @package Swad
 */

get_header();
?>

<div class="wrap layout">
	<div class="layout__main">
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'entry' ); ?>>
				<header class="entry__head">
					<p class="entry__meta">
						<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>">
							<?php echo esc_html( get_the_date() ); ?>
						</time>
						<?php
						$swad_cats = get_the_category_list( ', ' );

						if ( $swad_cats ) :
							?>
							<span class="entry__sep" aria-hidden="true">·</span>
							<span class="entry__cats"><?php echo wp_kses_post( $swad_cats ); ?></span>
						<?php endif; ?>
					</p>

					<h1 class="entry__title"><?php the_title(); ?></h1>
				</header>

				<?php if ( has_post_thumbnail() ) : ?>
					<figure class="entry__media">
						<?php the_post_thumbnail( 'swad-dish', array( 'fetchpriority' => 'high' ) ); ?>
					</figure>
				<?php endif; ?>

				<div class="entry__content prose">
					<?php
					the_content();

					wp_link_pages(
						array(
							'before' => '<nav class="entry__pages" aria-label="' . esc_attr__( 'Page navigation', 'swad' ) . '">',
							'after'  => '</nav>',
						)
					);
					?>
				</div>

				<footer class="entry__foot">
					<?php the_tags( '<ul class="tag-list"><li>', '</li><li>', '</li></ul>' ); ?>
				</footer>
			</article>

			<?php
			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}

			the_post_navigation(
				array(
					'prev_text' => '<span class="nav-post__label">' . esc_html__( 'Previous', 'swad' ) . '</span><span class="nav-post__title">%title</span>',
					'next_text' => '<span class="nav-post__label">' . esc_html__( 'Next', 'swad' ) . '</span><span class="nav-post__title">%title</span>',
					'class'     => 'nav-post',
				)
			);
		endwhile;
		?>
	</div>

	<?php get_sidebar(); ?>
</div>

<?php
get_footer();
