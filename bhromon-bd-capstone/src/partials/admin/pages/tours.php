<?php
/**
 * Admin tour list.
 *
 * @var list<array<string,mixed>> $tours
 * @var string $status
 * @var array<string,int> $counts
 */

declare( strict_types=1 );

$filters = array(
	''          => array( 'label' => 'All', 'count' => $counts['all'] ),
	'published' => array( 'label' => 'Published', 'count' => $counts['published'] ),
	'draft'     => array( 'label' => 'Drafts', 'count' => $counts['draft'] ),
);
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
	<div>
		<h1 class="h3 mb-1">Tours</h1>
		<p class="text-secondary mb-0"><?php echo e( plural( count( $tours ), 'tour' ) ); ?> shown.</p>
	</div>
	<a class="btn btn-primary" href="<?php echo e( url( '/admin/tour-edit.php' ) ); ?>">
		<i class="bi bi-plus-lg" aria-hidden="true"></i> New tour
	</a>
</div>

<ul class="nav nav-pills mb-3 gap-2">
	<?php foreach ( $filters as $key => $filter ) : ?>
		<li class="nav-item">
			<a class="nav-link<?php echo $status === $key ? ' active' : ''; ?>"
				href="<?php echo e( url( '/admin/tours.php' . ( '' === $key ? '' : '?status=' . $key ) ) ); ?>">
				<?php echo e( $filter['label'] ); ?>
				<span class="badge rounded-pill text-bg-secondary ms-1"><?php echo e( (string) $filter['count'] ); ?></span>
			</a>
		</li>
	<?php endforeach; ?>
</ul>

<?php if ( array() === $tours ) : ?>
	<div class="empty-state card">
		<div class="card-body text-center py-5">
			<p class="display-6 mb-2" aria-hidden="true"><i class="bi bi-map"></i></p>
			<h2 class="h5">Nothing here</h2>
			<p class="text-secondary mb-3">No tour matches this filter.</p>
			<a class="btn btn-outline-primary" href="<?php echo e( url( '/admin/tour-edit.php' ) ); ?>">Create the first one</a>
		</div>
	</div>
<?php else : ?>
	<div class="table-responsive">
		<table class="table align-middle">
			<caption class="visually-hidden">All tours, most recently updated first</caption>
			<thead>
				<tr>
					<th scope="col">Tour</th>
					<th scope="col">Division</th>
					<th scope="col" class="text-end">Price</th>
					<th scope="col">Status</th>
					<th scope="col" class="text-end">Requests</th>
					<th scope="col">Updated</th>
					<th scope="col"><span class="visually-hidden">Actions</span></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $tours as $tour ) : ?>
					<tr>
						<td>
							<a href="<?php echo e( url( '/admin/tour-edit.php?id=' . (int) $tour['id'] ) ); ?>">
								<?php echo e( (string) $tour['title'] ); ?>
							</a>
							<div class="small text-secondary"><code><?php echo e( (string) $tour['slug'] ); ?></code></div>
						</td>
						<td class="small"><?php echo e( (string) $tour['division_name'] ); ?></td>
						<td class="text-end"><?php echo e( money( (int) $tour['price'] ) ); ?></td>
						<td>
							<span class="badge <?php echo 'published' === (string) $tour['status'] ? 'text-bg-success' : 'text-bg-warning text-dark'; ?>">
								<?php echo e( ucfirst( (string) $tour['status'] ) ); ?>
							</span>
							<?php if ( (int) $tour['is_featured'] === 1 ) : ?>
								<span class="badge text-bg-info text-dark">featured</span>
							<?php endif; ?>
							<?php if ( (int) $tour['is_sample'] === 1 ) : ?>
								<span class="badge text-bg-warning text-dark sample-flag">sample</span>
							<?php endif; ?>
						</td>
						<td class="text-end"><?php echo e( (string) (int) $tour['booking_count'] ); ?></td>
						<td class="small text-secondary"><?php echo e( nice_date( (string) $tour['updated_at'] ) ); ?></td>
						<td class="text-end text-nowrap">
							<a class="btn btn-sm btn-outline-secondary" href="<?php echo e( url( '/admin/tour-edit.php?id=' . (int) $tour['id'] ) ); ?>">Edit</a>

							<form method="post" action="<?php echo e( url( '/admin/tours.php' ) ); ?>" class="d-inline">
								<?php echo Csrf::field(); ?>
								<input type="hidden" name="id" value="<?php echo e( (string) (int) $tour['id'] ); ?>">
								<input type="hidden" name="action" value="<?php echo 'published' === (string) $tour['status'] ? 'unpublish' : 'publish'; ?>">
								<button class="btn btn-sm btn-outline-primary" type="submit">
									<?php echo 'published' === (string) $tour['status'] ? 'Unpublish' : 'Publish'; ?>
								</button>
							</form>

							<?php if ( (int) $tour['booking_count'] > 0 ) : ?>
								<button class="btn btn-sm btn-outline-secondary" type="button" disabled
									title="This tour has booking requests. Unpublish it instead of deleting it.">Delete</button>
							<?php else : ?>
								<form method="post" action="<?php echo e( url( '/admin/tours.php' ) ); ?>" class="d-inline"
									data-confirm="Delete this tour? The uploaded images are removed too. This cannot be undone.">
									<?php echo Csrf::field(); ?>
									<input type="hidden" name="id" value="<?php echo e( (string) (int) $tour['id'] ); ?>">
									<input type="hidden" name="action" value="delete">
									<button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
								</form>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
<?php endif; ?>
