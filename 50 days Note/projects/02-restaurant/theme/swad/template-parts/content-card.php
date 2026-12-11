<?php
/**
 * Card for a post or a page in a grid. Used by index, archive, search and the
 * front page news strip.
 *
 * @package Swad
 */

?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'card' ); ?>>
	<?php if ( has_post_thumbnail() ) : ?>
		<a class="card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
			<?php the_post_thumbnail( 'swad-card', array( 'loading' => 'lazy' ) ); ?>
		</a>
	<?php endif; ?>

	<div class="card__body">
		<p class="card__meta">
			<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
		</p>

		<h2 class="card__title">
			<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
		</h2>

		<p class="card__text"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 24, '…' ) ); ?></p>

		<a class="link-arrow card__more" href="<?php the_permalink(); ?>">
			<?php
			printf(
				/* translators: %s: post title (screen-reader context). */
				esc_html__( 'Read more%s', 'swad' ),
				'<span class="screen-reader-text"> ' . esc_html( get_the_title() ) . '</span>'
			);
			?>
		</a>
	</div>
</article>
