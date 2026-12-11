<?php
/**
 * A tour card.
 *
 * @package Ghuraghuri
 */

$gh_id      = get_the_ID();
$gh_regions = get_the_terms( $gh_id, 'ghuraghuri_region' );
$gh_next    = function_exists( 'ghuraghuri_next_departure' ) ? ghuraghuri_next_departure( $gh_id ) : '';
$gh_seats   = 0;

if ( function_exists( 'ghuraghuri_get_departure' ) && '' !== $gh_next ) {
	$gh_dep   = ghuraghuri_get_departure( $gh_id, $gh_next );
	$gh_seats = $gh_dep ? (int) $gh_dep['seats'] : 0;
}
?>
<article id="tour-<?php echo esc_attr( (string) $gh_id ); ?>" <?php post_class( 'tour-card' ); ?>>
	<?php if ( has_post_thumbnail() ) : ?>
		<a class="tour-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
			<?php the_post_thumbnail( 'ghuraghuri-card', array( 'loading' => 'lazy' ) ); ?>
		</a>
	<?php endif; ?>

	<div class="tour-card__body">
		<p class="tour-card__kicker">
			<?php echo esc_html( is_array( $gh_regions ) && $gh_regions ? $gh_regions[0]->name : '' ); ?>
			<?php if ( function_exists( 'ghuraghuri_fact' ) ) : ?>
				<span class="tour-card__len"><?php echo esc_html( ghuraghuri_length_line( $gh_id ) ); ?></span>
			<?php endif; ?>
		</p>

		<h2 class="tour-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>

		<?php if ( function_exists( 'ghuraghuri_fact' ) ) : ?>
			<p class="tour-card__summary"><?php echo esc_html( (string) ghuraghuri_fact( $gh_id, 'summary' ) ); ?></p>
		<?php else : ?>
			<p class="tour-card__summary"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( get_the_excerpt() ), 24 ) ); ?></p>
		<?php endif; ?>

		<p class="tour-card__foot">
			<?php if ( function_exists( 'ghuraghuri_from_price' ) ) : ?>
				<span class="tour-card__price">
					<?php
					printf(
						/* translators: %s: price. */
						esc_html__( 'from %s', 'ghuraghuri' ),
						esc_html( ghuraghuri_money( ghuraghuri_from_price( $gh_id ) ) )
					);
					?>
				</span>
			<?php endif; ?>

			<?php if ( '' !== $gh_next ) : ?>
				<span class="tour-card__next">
					<?php echo esc_html( ghuraghuri_date( $gh_next ) ); ?>
					<?php if ( 0 === $gh_seats ) : ?>
						<span class="badge badge--full"><?php esc_html_e( 'Full', 'ghuraghuri' ); ?></span>
					<?php elseif ( $gh_seats <= 3 ) : ?>
						<span class="badge badge--few">
							<?php
							printf(
								/* translators: %d: seats left. */
								esc_html( _n( '%d seat', '%d seats', $gh_seats, 'ghuraghuri' ) ),
								esc_html( (string) $gh_seats )
							);
							?>
						</span>
					<?php endif; ?>
				</span>
			<?php endif; ?>
		</p>
	</div>
</article>
