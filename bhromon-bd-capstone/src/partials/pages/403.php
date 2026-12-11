<?php
/** Shown when a signed-in visitor who is not an admin opens an admin page. */
declare( strict_types=1 );
?>
<div class="container py-5">
	<div class="row justify-content-center">
		<div class="col-12 col-lg-7 text-center">
			<p class="display-6 mb-2" aria-hidden="true"><i class="bi bi-shield-lock"></i></p>
			<h1 class="h2 mb-3">That page is for administrators</h1>
			<p class="text-secondary">
				You are signed in, but this account does not have the administrator role.
				If that is a mistake, ask whoever set up the site to change your role.
			</p>
			<a class="btn btn-primary" href="<?php echo e( url( '/account.php' ) ); ?>">Back to my account</a>
		</div>
	</div>
</div>
