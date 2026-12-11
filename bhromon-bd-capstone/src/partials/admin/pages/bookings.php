<?php
/**
 * Admin booking list.
 *
 * @var list<array<string,mixed>> $bookings
 * @var string $status
 * @var array<string,int> $counts
 * @var int $pending
 */

declare( strict_types=1 );

$total = array_sum( $counts );
$tabs  = array(
	''          => array( 'label' => 'All', 'count' => $total ),
	'pending'   => array( 'label' => 'Pending', 'count' => $counts['pending'] ?? 0 ),
	'confirmed' => array( 'label' => 'Confirmed', 'count' => $counts['confirmed'] ?? 0 ),
	'cancelled' => array( 'label' => 'Cancelled', 'count' => $counts['cancelled'] ?? 0 ),
);
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
	<div>
		<h1 class="h3 mb-1">Booking requests</h1>
		<p class="text-secondary mb-0">
			<?php echo e( plural( $total, 'request' ) ); ?> in total ·
			<?php echo e( money( $pending ) ); ?> awaiting a decision ·
			<strong>no payment is taken anywhere in this project</strong>.
		</p>
	</div>
</div>

<ul class="nav nav-pills mb-3 gap-2">
	<?php foreach ( $tabs as $key => $tab ) : ?>
		<li class="nav-item">
			<a class="nav-link<?php echo $status === $key ? ' active' : ''; ?>"
				href="<?php echo e( url( '/admin/bookings.php' . ( '' === $key ? '' : '?status=' . $key ) ) ); ?>">
				<?php echo e( $tab['label'] ); ?>
				<span class="badge rounded-pill text-bg-secondary ms-1"><?php echo e( (string) $tab['count'] ); ?></span>
			</a>
		</li>
	<?php endforeach; ?>
</ul>

<?php if ( array() === $bookings ) : ?>
	<div class="empty-state card">
		<div class="card-body text-center py-5">
			<p class="display-6 mb-2" aria-hidden="true"><i class="bi bi-journal-check"></i></p>
			<h2 class="h5">No requests here</h2>
			<p class="text-secondary mb-0">Booking requests arrive from the form on a published tour page.</p>
		</div>
	</div>
<?php else : ?>
	<div class="table-responsive">
		<table class="table align-middle">
			<caption class="visually-hidden">Booking requests, newest first</caption>
			<thead>
				<tr>
					<th scope="col">Reference</th>
					<th scope="col">Customer</th>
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
					<?php $current = (string) $booking['status']; ?>
					<tr>
						<td>
							<code><?php echo e( (string) $booking['reference'] ); ?></code>
							<div class="small text-secondary"><?php echo e( nice_date( (string) $booking['created_at'] ) ); ?></div>
						</td>
						<td class="small">
							<?php echo e( (string) $booking['customer_name'] ); ?>
							<div class="text-secondary"><?php echo e( (string) $booking['customer_email'] ); ?></div>
							<div class="text-secondary"><?php echo e( (string) $booking['customer_phone'] ); ?></div>
							<?php if ( '' !== (string) $booking['notes'] ) : ?>
								<div class="fst-italic">“<?php echo e( excerpt( (string) $booking['notes'], 18 ) ); ?>”</div>
							<?php endif; ?>
						</td>
						<td class="small"><?php echo e( (string) $booking['tour_title'] ); ?></td>
						<td class="small"><?php echo e( nice_date( (string) $booking['travel_date'] ) ); ?></td>
						<td class="text-end"><?php echo e( (string) (int) $booking['guests'] ); ?></td>
						<td class="text-end"><?php echo e( money( (int) $booking['total_price'] ) ); ?></td>
						<td>
							<span class="badge <?php echo match ( $current ) {
								'confirmed' => 'text-bg-success',
								'cancelled' => 'text-bg-secondary',
								default     => 'text-bg-warning text-dark',
							}; ?>">
								<?php echo e( ucfirst( $current ) ); ?>
							</span>
						</td>
						<td class="text-end text-nowrap">
							<?php if ( 'pending' === $current ) : ?>
								<form method="post" action="<?php echo e( url( '/admin/bookings.php' . ( '' === $status ? '' : '?status=' . $status ) ) ); ?>" class="d-inline">
									<?php echo Csrf::field(); ?>
									<input type="hidden" name="id" value="<?php echo e( (string) (int) $booking['id'] ); ?>">
									<input type="hidden" name="reference" value="<?php echo e( (string) $booking['reference'] ); ?>">
									<input type="hidden" name="action" value="confirm">
									<button class="btn btn-sm btn-outline-success" type="submit">Confirm</button>
								</form>
							<?php endif; ?>

							<?php if ( 'cancelled' !== $current ) : ?>
								<form method="post" action="<?php echo e( url( '/admin/bookings.php' . ( '' === $status ? '' : '?status=' . $status ) ) ); ?>" class="d-inline"
									data-confirm="Cancel this request? Cancelling is final.">
									<?php echo Csrf::field(); ?>
									<input type="hidden" name="id" value="<?php echo e( (string) (int) $booking['id'] ); ?>">
									<input type="hidden" name="reference" value="<?php echo e( (string) $booking['reference'] ); ?>">
									<input type="hidden" name="action" value="cancel">
									<button class="btn btn-sm btn-outline-danger" type="submit">Cancel</button>
								</form>
							<?php else : ?>
								<span class="small text-secondary">final</span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
<?php endif; ?>
