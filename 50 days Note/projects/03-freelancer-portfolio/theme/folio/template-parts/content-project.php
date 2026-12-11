<?php
/**
 * Project card — used when the grid shortcode is unavailable.
 *
 * @package Folio
 */

$folio_client = (string) get_post_meta( get_the_ID(), '_folio_client', true );
$folio_year   = (string) get_post_meta( get_the_ID(), '_folio_year', true );
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'work-card' ); ?>>
	<?php if ( has_post_thumbnail() ) : ?>
		<a class="work-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
			<?php the_post_thumbnail( 'folio-card', array( 'loading' => 'lazy' ) ); ?>
		</a>
	<?php endif; ?>

	<div class="work-card__body">
		<h3 class="work-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>

		<?php if ( $folio_client || $folio_year ) : ?>
			<p class="work-card__meta">
				<?php echo esc_html( trim( $folio_client . ( $folio_client && $folio_year ? ' · ' : '' ) . $folio_year ) ); ?>
			</p>
		<?php endif; ?>

		<p class="work-card__text"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 18, '…' ) ); ?></p>
	</div>
</article>
