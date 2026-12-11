<?php
/** The custom 404 page. Sent with a real 404 status by public/404.php. */
declare( strict_types=1 );
?>
<div class="container py-5">
	<div class="row justify-content-center">
		<div class="col-12 col-lg-8 text-center">
			<p class="display-1 fw-bold text-secondary mb-0" aria-hidden="true">404</p>
			<h1 class="h2 mb-3">There is no page at that address</h1>
			<p class="text-secondary mb-4">
				The link may be old, or the tour may have been removed. The tours page is a
				better place to start than the back button.
			</p>
			<div class="d-flex flex-wrap gap-2 justify-content-center">
				<a class="btn btn-primary" href="<?php echo e( url( '/tours.php' ) ); ?>">Browse tours</a>
				<a class="btn btn-outline-secondary" href="<?php echo e( url( '/' ) ); ?>">Go to the home page</a>
			</div>
		</div>
	</div>
</div>
