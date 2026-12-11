<?php
/**
 * Dish card — price, name, one line of description.
 *
 * The card is used on the "also in this section" strip and as a fallback grid;
 * the long menu itself is rendered by the [swad_menu] shortcode, which groups
 * dishes under section headings.
 *
 * @package Swad
 */

?>
<article id="dish-<?php the_ID(); ?>" <?php post_class( 'card card--dish' ); ?>>
	<?php if ( has_post_thumbnail() ) : ?>
		<a class="card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
			<?php the_post_thumbnail( 'swad-card', array( 'loading' => 'lazy' ) ); ?>
		</a>
	<?php endif; ?>

	<div class="card__body">
		<h3 class="card__title">
			<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
		</h3>

		<p class="card__text"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 16, '…' ) ); ?></p>

		<p class="card__price"><?php echo esc_html( swad_price_label( get_the_ID() ) ); ?></p>
	</div>
</article>
