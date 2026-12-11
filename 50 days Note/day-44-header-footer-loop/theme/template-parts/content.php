<?php
/**
 * One post card — day 44.
 *
 * Used by index.php, archive.php and search.php. Keep it free of query logic:
 * this file must work for whatever post the Loop is currently pointing at.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'card post-card mb-4' ); ?>>

	<?php if ( has_post_thumbnail() ) : ?>
		<div class="post-card-thumb">
			<a href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
				<?php
				the_post_thumbnail(
					'shikkha-card',
					array(
						'class'   => 'card-img-top',
						'loading' => 'lazy',
					)
				);
				?>
			</a>
		</div>
	<?php endif; ?>

	<div class="card-body">

		<h2 class="entry-title h4">
			<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
		</h2>

		<p class="entry-meta small">
			<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>">
				<?php echo esc_html( get_the_date() ); ?>
			</time>
			<?php
			$categories = get_the_category_list( ', ' );
			if ( $categories ) {
				echo ' · ';
				echo wp_kses_post( $categories );
			}
			?>
		</p>

		<div class="entry-summary">
			<?php the_excerpt(); ?>
		</div>

		<a class="btn btn-outline-primary btn-sm" href="<?php the_permalink(); ?>">
			<?php esc_html_e( 'Read more', 'shikkha' ); ?>
			<span class="screen-reader-text">
				<?php
				/* translators: %s: post title (read by screen readers only). */
				printf( esc_html__( 'about %s', 'shikkha' ), esc_html( get_the_title() ) );
				?>
			</span>
		</a>
	</div>
</article>
