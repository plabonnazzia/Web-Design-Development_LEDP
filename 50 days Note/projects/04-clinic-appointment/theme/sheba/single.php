<?php
/**
 * Single post.
 *
 * @package Sheba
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
						<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
						<?php
						$sheba_cats = get_the_category_list( ', ' );

						if ( $sheba_cats ) :
							?>
							<span aria-hidden="true">·</span><span><?php echo wp_kses_post( $sheba_cats ); ?></span>
						<?php endif; ?>
					</p>
					<h1 class="entry__title"><?php the_title(); ?></h1>
				</header>

				<?php if ( has_post_thumbnail() ) : ?>
					<figure class="entry__media"><?php the_post_thumbnail( 'sheba-card', array( 'fetchpriority' => 'high' ) ); ?></figure>
				<?php endif; ?>

				<div class="prose"><?php the_content(); ?></div>

				<?php if ( function_exists( 'sheba_core_is_active' ) ) : ?>
					<aside class="entry__cta" aria-label="<?php esc_attr_e( 'Book an appointment', 'sheba' ); ?>">
						<p><?php esc_html_e( 'Reading about a symptom is not a diagnosis. If it worries you, book a slot.', 'sheba' ); ?></p>
						<a class="btn btn--primary btn--sm" href="<?php echo esc_url( home_url( '/#book' ) ); ?>">
							<?php esc_html_e( 'Book an appointment', 'sheba' ); ?>
						</a>
					</aside>
				<?php endif; ?>

				<footer class="entry__foot"><?php the_tags( '<ul class="tag-list"><li>', '</li><li>', '</li></ul>' ); ?></footer>
			</article>

			<?php
			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
		endwhile;
		?>
	</div>

	<?php get_sidebar(); ?>
</div>

<?php
get_footer();
