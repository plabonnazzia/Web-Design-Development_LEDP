<?php
/**
 * Wishlist body.
 *
 * @var list<array<string,mixed>> $tours
 * @var list<int> $wishlist_ids
 */
declare( strict_types=1 );
?>
<div class="container py-4 py-md-5">
	<header class="mb-4">
		<h1 class="h2 mb-1">Wishlist</h1>
		<p class="text-secondary mb-0">
			Tours you saved. The heart on any tour card toggles the same list over AJAX.
		</p>
	</header>

	<?php if ( array() === $tours ) : ?>
		<div class="empty-state text-center p-4 p-md-5 rounded-4">
			<p class="display-6 mb-2" aria-hidden="true"><i class="bi bi-heart"></i></p>
			<h2 class="h5">Nothing saved yet</h2>
			<p class="text-secondary mb-3">Press the heart on a tour to keep it here for later.</p>
			<a class="btn btn-primary" href="<?php echo e( url( '/tours.php' ) ); ?>">Browse the tours</a>
		</div>
	<?php else : ?>
		<div class="row g-4">
			<?php foreach ( $tours as $tour ) : ?>
				<div class="col-12 col-md-6 col-lg-4">
					<?php partial( 'tour-card', array( 'tour' => $tour, 'wishlist_ids' => $wishlist_ids ) ); ?>
					<form method="post" action="<?php echo e( url( '/wishlist.php' ) ); ?>" class="mt-2 text-end">
						<?php echo Csrf::field(); ?>
						<input type="hidden" name="action" value="remove">
						<input type="hidden" name="tour_id" value="<?php echo e( (string) (int) $tour['id'] ); ?>">
						<button class="btn btn-sm btn-link text-secondary p-0" type="submit">
							Remove from wishlist
						</button>
					</form>
				</div>
			<?php endforeach; ?>
		</div>
		<p class="small text-secondary mt-4 mb-0">
			These buttons work without JavaScript. With it on, the heart saves you the round trip.
		</p>
	<?php endif; ?>
</div>
