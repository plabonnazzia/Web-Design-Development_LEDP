<?php
/**
 * Admin dashboard.
 *
 * @var array<string,int> $counts
 * @var int $pending_value
 * @var int $published
 * @var int $drafts
 * @var int $users
 * @var int $admins
 * @var int $new_messages
 * @var list<array<string,mixed>> $bookings
 * @var list<array<string,mixed>> $messages
 */

declare( strict_types=1 );

$stats = array(
	array( 'label' => 'Published tours', 'value' => (string) $published, 'icon' => 'map', 'href' => '/admin/tours.php' ),
	array( 'label' => 'Draft tours', 'value' => (string) $drafts, 'icon' => 'file-earmark', 'href' => '/admin/tours.php' ),
	array( 'label' => 'Pending requests', 'value' => (string) ( $counts['pending'] ?? 0 ), 'icon' => 'hourglass-split', 'href' => '/admin/bookings.php?status=pending' ),
	array( 'label' => 'Confirmed', 'value' => (string) ( $counts['confirmed'] ?? 0 ), 'icon' => 'check2-circle', 'href' => '/admin/bookings.php?status=confirmed' ),
	array( 'label' => 'Cancelled', 'value' => (string) ( $counts['cancelled'] ?? 0 ), 'icon' => 'x-circle', 'href' => '/admin/bookings.php?status=cancelled' ),
	array( 'label' => 'New messages', 'value' => (string) $new_messages, 'icon' => 'envelope', 'href' => '/admin/messages.php' ),
	array( 'label' => 'Accounts', 'value' => $users . ' (' . $admins . ' admin)', 'icon' => 'people', 'href' => '' ),
	array( 'label' => 'Pending value', 'value' => money( $pending_value ), 'icon' => 'cash-stack', 'href' => '' ),
);
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
	<div>
		<h1 class="h3 mb-1">Dashboard</h1>
		<p class="text-secondary mb-0">A learning project. Every tour is invented and no payment is taken anywhere.</p>
	</div>
	<a class="btn btn-primary" href="<?php echo e( url( '/admin/tour-edit.php' ) ); ?>">
		<i class="bi bi-plus-lg" aria-hidden="true"></i> New tour
	</a>
</div>

<div class="row g-3 mb-4">
	<?php foreach ( $stats as $stat ) : ?>
		<div class="col-6 col-md-4 col-xl-3">
			<?php if ( '' !== $stat['href'] ) : ?>
				<a class="admin-stat card h-100 text-decoration-none" href="<?php echo e( url( $stat['href'] ) ); ?>">
			<?php else : ?>
				<div class="admin-stat card h-100">
			<?php endif; ?>
				<div class="card-body">
					<p class="small text-secondary text-uppercase mb-1" style="letter-spacing:.06em">
						<i class="bi bi-<?php echo e( $stat['icon'] ); ?>" aria-hidden="true"></i>
						<?php echo e( $stat['label'] ); ?>
					</p>
					<p class="h4 mb-0"><?php echo e( $stat['value'] ); ?></p>
				</div>
			<?php echo '' !== $stat['href'] ? '</a>' : '</div>'; ?>
		</div>
	<?php endforeach; ?>
</div>

<div class="row g-4">
	<div class="col-12 col-xl-7">
		<div class="card h-100">
			<div class="card-header d-flex justify-content-between align-items-center">
				<h2 class="h6 mb-0">Latest booking requests</h2>
				<a class="small" href="<?php echo e( url( '/admin/bookings.php' ) ); ?>">All bookings</a>
			</div>
			<?php if ( array() === $bookings ) : ?>
				<div class="card-body">
					<p class="text-secondary mb-0">No booking requests yet. They appear here as soon as somebody completes the form on a tour page.</p>
				</div>
			<?php else : ?>
				<div class="table-responsive">
					<table class="table table-sm align-middle mb-0">
						<caption class="visually-hidden">The six most recent booking requests</caption>
						<thead>
							<tr>
								<th scope="col">Reference</th>
								<th scope="col">Tour</th>
								<th scope="col">Travel date</th>
								<th scope="col">Status</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $bookings as $booking ) : ?>
								<tr>
									<td><code><?php echo e( (string) $booking['reference'] ); ?></code></td>
									<td class="small"><?php echo e( (string) $booking['tour_title'] ); ?></td>
									<td class="small"><?php echo e( nice_date( (string) $booking['travel_date'] ) ); ?></td>
									<td><span class="badge text-bg-secondary"><?php echo e( ucfirst( (string) $booking['status'] ) ); ?></span></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<div class="col-12 col-xl-5">
		<div class="card h-100">
			<div class="card-header d-flex justify-content-between align-items-center">
				<h2 class="h6 mb-0">Recent messages</h2>
				<a class="small" href="<?php echo e( url( '/admin/messages.php' ) ); ?>">All messages</a>
			</div>
			<?php if ( array() === $messages ) : ?>
				<div class="card-body">
					<p class="text-secondary mb-0">No messages yet. The contact form stores them in the database; nothing is emailed anywhere.</p>
				</div>
			<?php else : ?>
				<ul class="list-group list-group-flush">
					<?php foreach ( $messages as $message ) : ?>
						<li class="list-group-item">
							<div class="d-flex justify-content-between gap-2">
								<strong class="small"><?php echo e( (string) $message['subject'] ); ?></strong>
								<?php if ( 'new' === (string) $message['status'] ) : ?>
									<span class="badge text-bg-primary">new</span>
								<?php endif; ?>
							</div>
							<p class="small text-secondary mb-0">
								<?php echo e( (string) $message['name'] ); ?> ·
								<?php echo e( nice_date( (string) $message['created_at'] ) ); ?>
							</p>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	</div>
</div>

<p class="small text-secondary mt-4 mb-0">
	<i class="bi bi-info-circle" aria-hidden="true"></i>
	Every tour, image and price here is sample data invented for this practice project. Do not enter real customer data.
</p>
