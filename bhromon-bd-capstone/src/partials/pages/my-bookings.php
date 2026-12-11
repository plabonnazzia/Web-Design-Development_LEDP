<?php
/**
 * "My bookings" body.
 *
 * @var list<array<string,mixed>> $bookings
 * @var string $new_ref
 */
declare( strict_types=1 );

$badges = array(
	'pending'   => 'text-bg-warning text-dark',
	'confirmed' => 'text-bg-success',
	'cancelled' => 'text-bg-secondary',
);
?>
<div class="container py-4 py-md-5">
	<header class="mb-4 d-flex flex-wrap align-items-baseline justify-content-between gap-2">
		<div>
			<h1 class="h2 mb-1">My bookings</h1>
			<p class="text-secondary mb-0">
				Requests you have sent. A request starts as <strong>pending</strong> and nothing
				has been paid — this site takes no payment at all.
			</p>
		</div>
		<a class="btn btn-outline-secondary" href="<?php echo e( url( '/tours.php' ) ); ?>">Find another tour</a>
	</header>

	<?php if ( array() === $bookings ) : ?>
		<div class="empty-state text-center p-4 p-md-5 rounded-4">
			<p class="display-6 mb-2" aria-hidden="true"><i class="bi bi-journal-check"></i></p>
			<h2 class="h5">No requests yet</h2>
			<p class="text-secondary mb-3">When you send one from a tour page it will appear here, with a reference to quote.</p>
			<a class="btn btn-primary" href="<?php echo e( url( '/tours.php' ) ); ?>">Browse the tours</a>
		</div>
	<?php else : ?>
		<div class="table-responsive">
			<table class="table align-middle bookings-table">
				<caption class="visually-hidden">Your booking requests, newest first</caption>
				<thead>
					<tr>
						<th scope="col">Reference</th>
						<th scope="col">Tour</th>
						<th scope="col">Travel date</th>
						<th scope="col" class="text-end">Guests</th>
						<th scope="col" class="text-end">Total</th>
						<th scope="col">Status</th>
						<th scope="col"><span class="visually-hidden">Actions</span></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $bookings as $booking ) : ?>
						<?php
						$isNew  = '' !== $new_ref && $new_ref === $booking['reference'];
						$status = (string) $booking['status'];
						?>
						<tr<?php echo $isNew ? ' class="table-active"' : ''; ?>>
							<td data-label="Reference">
								<code><?php echo e( $booking['reference'] ); ?></code>
								<?php if ( $isNew ) : ?>
									<span class="badge text-bg-primary ms-1">new</span>
								<?php endif; ?>
								<div class="small text-secondary"><?php echo e( nice_date( (string) $booking['created_at'] ) ); ?></div>
							</td>
							<td data-label="Tour">
								<a href="<?php echo e( url( '/tour.php?slug=' . rawurlencode( (string) $booking['tour_slug'] ) ) ); ?>">
									<?php echo e( $booking['tour_title'] ); ?>
								</a>
								<div class="small text-secondary"><?php echo e( plural( (int) $booking['duration_days'], 'day' ) ); ?></div>
							</td>
							<td data-label="Travel date"><?php echo e( nice_date( (string) $booking['travel_date'] ) ); ?></td>
							<td class="text-end" data-label="Guests"><?php echo e( (string) (int) $booking['guests'] ); ?></td>
							<td class="text-end" data-label="Total"><?php echo e( money( (int) $booking['total_price'] ) ); ?></td>
							<td data-label="Status">
								<span class="badge <?php echo e( $badges[ $status ] ?? 'text-bg-secondary' ); ?>">
									<?php echo e( ucfirst( $status ) ); ?>
								</span>
							</td>
							<td class="text-end" data-label="Actions">
								<?php if ( 'pending' === $status ) : ?>
									<form method="post" action="<?php echo e( url( '/my-bookings.php' ) ); ?>" class="d-inline"
										data-confirm="Cancel this request? This cannot be undone.">
										<?php echo Csrf::field(); ?>
										<input type="hidden" name="action" value="cancel">
										<input type="hidden" name="booking_id" value="<?php echo e( (string) (int) $booking['id'] ); ?>">
										<button class="btn btn-sm btn-outline-danger" type="submit">Cancel</button>
									</form>
								<?php else : ?>
									<span class="small text-secondary">—</span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<p class="small text-secondary">
			Cancelling is only possible while a request is pending, and only once — the
			database update carries the status in its WHERE clause, so a double click
			cannot cancel anything else.
		</p>
	<?php endif; ?>
</div>
