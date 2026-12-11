<?php
/**
 * The admin sidebar. Every admin page is behind Auth::requireAdmin(); this file
 * only draws the links and the counts that make the panel useful at a glance.
 *
 * @var array<string,mixed> $data
 */

declare( strict_types=1 );

$adminLinks = array(
	array( 'href' => '/admin/index.php', 'label' => 'Dashboard', 'icon' => 'speedometer2' ),
	array( 'href' => '/admin/tours.php', 'label' => 'Tours', 'icon' => 'map', 'count' => TourRepository::countAll() ),
	array( 'href' => '/admin/bookings.php', 'label' => 'Bookings', 'icon' => 'journal-check', 'count' => array_sum( BookingRepository::countsByStatus() ) ),
	array( 'href' => '/admin/messages.php', 'label' => 'Messages', 'icon' => 'envelope', 'count' => ContactRepository::countNew() ),
);
?>
<aside class="col-12 col-lg-3 col-xl-2">
	<div class="admin-sidebar p-3 rounded-4">
		<p class="small text-uppercase text-secondary fw-bold mb-2" style="letter-spacing:.08em">Admin</p>
		<ul class="nav flex-column gap-1 mb-3">
			<?php foreach ( $adminLinks as $link ) : ?>
				<?php $current = is_current( $link['href'] ); ?>
				<li class="nav-item">
					<a class="nav-link admin-link<?php echo $current ? ' active' : ''; ?>"
						href="<?php echo e( url( $link['href'] ) ); ?>"
						<?php echo $current ? 'aria-current="page"' : ''; ?>>
						<i class="bi bi-<?php echo e( $link['icon'] ); ?>" aria-hidden="true"></i>
						<?php echo e( $link['label'] ); ?>
						<?php if ( isset( $link['count'] ) ) : ?>
							<span class="badge rounded-pill text-bg-secondary ms-auto"><?php echo e( (string) (int) $link['count'] ); ?></span>
						<?php endif; ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>

		<p class="small text-secondary mb-0">
			Signed in as <strong><?php echo e( (string) ( Auth::user()['name'] ?? '' ) ); ?></strong>.
			<a href="<?php echo e( url( '/index.php' ) ); ?>">View the public site</a>.
		</p>
	</div>
</aside>
