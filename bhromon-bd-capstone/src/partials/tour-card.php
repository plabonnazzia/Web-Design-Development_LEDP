<?php
/**
 * One tour card. Used by the home page, the tours list, the wishlist page and
 * the admin preview, so a card is identical everywhere it appears.
 *
 * @var array<string,mixed> $tour
 */

declare( strict_types=1 );

$tourId   = (int) $tour['id'];
$title    = (string) $tour['title'];
$image    = (string) ( $tour['image'] ?? '' );
$imageAlt = (string) ( $tour['image_alt'] ?? '' );
$inWish   = isset( $wishlist_ids ) && is_array( $wishlist_ids ) && in_array( $tourId, $wishlist_ids, true );
?>
<article class="tour-card reveal">
	<div class="tour-card__media">
		<a href="<?php echo e( url( '/tour.php?slug=' . rawurlencode( (string) $tour['slug'] ) ) ); ?>" tabindex="-1" aria-hidden="true">
			<?php if ( '' !== $image ) : ?>
				<img src="<?php echo e( image_url( $image ) ); ?>" alt="" loading="lazy" width="800" height="450">
			<?php else : ?>
				<img src="<?php echo e( asset( 'img/div/' . ( $tour['division_slug'] ?? 'dhaka' ) . '.svg' ) ); ?>" alt="" loading="lazy" width="800" height="450">
			<?php endif; ?>
		</a>
		<?php if ( (int) ( $tour['is_sample'] ?? 1 ) === 1 ) : ?>
			<span class="badge text-bg-warning text-dark tour-card__badge sample-flag">Sample data</span>
		<?php endif; ?>
	</div>

	<div class="tour-card__body">
		<h3 class="tour-card__title">
			<a href="<?php echo e( url( '/tour.php?slug=' . rawurlencode( (string) $tour['slug'] ) ) ); ?>">
				<?php echo e( $title ); ?>
			</a>
		</h3>

		<p class="tour-card__meta mb-0">
			<span><i class="bi bi-geo-alt" aria-hidden="true"></i> <?php echo e( $tour['division_name'] ?? '' ); ?></span>
			<span><i class="bi bi-clock" aria-hidden="true"></i> <?php echo e( plural( (int) $tour['duration_days'], 'day' ) ); ?></span>
		</p>

		<p class="small text-secondary mb-0"><?php echo e( excerpt( (string) ( $tour['summary'] ?? '' ), 16 ) ); ?></p>

		<div class="tour-card__footer">
			<p class="mb-0">
				<span class="tour-card__price"><?php echo e( money( (int) $tour['price'] ) ); ?></span>
				<span class="small text-secondary">/ person</span>
			</p>

			<?php if ( isset( $wishlist_ids ) ) : ?>
				<button type="button" class="wish-btn" data-wish-toggle="<?php echo e( $tourId ); ?>"
					aria-pressed="<?php echo $inWish ? 'true' : 'false'; ?>"
					aria-label="<?php echo $inWish ? 'Remove from wishlist' : 'Save to wishlist'; ?>"
					title="<?php echo $inWish ? 'Saved' : 'Save to wishlist'; ?>">
					<i class="bi <?php echo $inWish ? 'bi-heart-fill' : 'bi-heart'; ?>" aria-hidden="true"></i>
				</button>
			<?php endif; ?>
		</div>
	</div>
</article>
