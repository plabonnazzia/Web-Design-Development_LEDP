<?php
/**
 * The results grid: cards, an honest empty state, and pagination links.
 *
 * Shared by public/tours.php (first paint, no JavaScript needed) and by
 * public/api/search.php (every filter change after that). One template means the
 * AJAX result and the server-rendered result cannot drift apart.
 *
 * @var array{rows:list<array<string,mixed>>,total:int,page:int,pages:int,per_page:int} $results
 * @var list<int> $wishlist_ids
 * @var array<string,mixed> $filters
 */

declare( strict_types=1 );

$rows  = $results['rows'];
$total = (int) $results['total'];
$page  = (int) $results['page'];
$pages = (int) $results['pages'];
?>
<p class="text-secondary small mb-3" role="status" aria-live="polite" data-result-count>
	<?php if ( 0 === $total ) : ?>
		No tours match those filters.
	<?php else : ?>
		<?php echo e( (string) $total ); ?> <?php echo e( plural( $total, 'tour' ) ); ?>
		<?php if ( $pages > 1 ) : ?>
			· page <?php echo e( (string) $page ); ?> of <?php echo e( (string) $pages ); ?>
		<?php endif; ?>
	<?php endif; ?>
</p>

<?php if ( array() === $rows ) : ?>
	<div class="empty-state text-center p-4 p-md-5 rounded-4" data-empty-state>
		<p class="display-6 mb-2" aria-hidden="true"><i class="bi bi-binoculars"></i></p>
		<h2 class="h5">Nothing matches yet</h2>
		<p class="text-secondary mb-3">
			Try a wider price range, a different division, or clear the search box.
		</p>
		<button class="btn btn-outline-secondary" type="button" data-clear-filters>Clear all filters</button>
	</div>
<?php else : ?>
	<div class="row g-4">
		<?php foreach ( $rows as $tour ) : ?>
			<div class="col-12 col-md-6 col-lg-4">
				<?php partial( 'tour-card', array( 'tour' => $tour, 'wishlist_ids' => $wishlist_ids ) ); ?>
			</div>
		<?php endforeach; ?>
	</div>

	<?php if ( $pages > 1 ) : ?>
		<nav class="mt-4" aria-label="Tour pages">
			<ul class="pagination justify-content-center flex-wrap gap-1 mb-0" data-pagination>
				<li class="page-item<?php echo $page <= 1 ? ' disabled' : ''; ?>">
					<a class="page-link" href="<?php echo e( page_url( $filters, $page - 1 ) ); ?>"
						<?php echo $page <= 1 ? 'aria-disabled="true" tabindex="-1"' : ''; ?>
						data-page="<?php echo e( (string) ( $page - 1 ) ); ?>">Previous</a>
				</li>

				<?php for ( $n = 1; $n <= $pages; $n++ ) : ?>
					<li class="page-item<?php echo $n === $page ? ' active' : ''; ?>">
						<a class="page-link" href="<?php echo e( page_url( $filters, $n ) ); ?>"
							data-page="<?php echo e( (string) $n ); ?>"
							<?php echo $n === $page ? 'aria-current="page"' : ''; ?>>
							<?php echo e( (string) $n ); ?><span class="visually-hidden"> (page)</span>
						</a>
					</li>
				<?php endfor; ?>

				<li class="page-item<?php echo $page >= $pages ? ' disabled' : ''; ?>">
					<a class="page-link" href="<?php echo e( page_url( $filters, $page + 1 ) ); ?>"
						<?php echo $page >= $pages ? 'aria-disabled="true" tabindex="-1"' : ''; ?>
						data-page="<?php echo e( (string) ( $page + 1 ) ); ?>">Next</a>
				</li>
			</ul>
		</nav>
	<?php endif; ?>
<?php endif; ?>
