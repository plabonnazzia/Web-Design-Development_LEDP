<?php
/**
 * Sign-in page.
 *
 * @var array<string,string> $errors
 * @var array<string,string> $old
 */
declare( strict_types=1 );
?>
<div class="container py-5">
	<div class="row justify-content-center">
		<div class="col-12 col-md-8 col-lg-5">
			<div class="card border-0 shadow-sm">
				<div class="card-body p-4">
					<h1 class="h4 mb-1">Sign in</h1>
					<p class="text-secondary small mb-4">Your wishlist and booking requests are tied to your account.</p>

					<?php if ( $errors ) : ?>
						<div class="alert alert-danger" role="alert">
							<ul class="mb-0 small">
								<?php foreach ( $errors as $message ) : ?>
									<li><?php echo e( $message ); ?></li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>

					<form method="post" action="<?php echo e( url( '/login.php' ) ); ?>" novalidate>
						<?php echo Csrf::field(); ?>

						<div class="mb-3">
							<label class="form-label" for="email">Email</label>
							<input class="form-control" type="email" id="email" name="email"
								value="<?php echo e( $old['email'] ?? '' ); ?>" required autocomplete="email"
								autofocus maxlength="190">
						</div>

						<div class="mb-3">
							<label class="form-label" for="password">Password</label>
							<input class="form-control" type="password" id="password" name="password"
								required autocomplete="current-password">
						</div>

						<button class="btn btn-primary w-100" type="submit">Sign in</button>
					</form>

					<p class="small text-secondary mt-3 mb-0">
						No account yet? <a href="<?php echo e( url( '/register.php' ) ); ?>">Create one</a> —
						it takes an email and a password, and nothing is emailed anywhere.
					</p>
					<p class="small text-secondary mt-2 mb-0">
						Five wrong passwords in fifteen minutes locks the form for a while. That is
						deliberate, and it is the only rate limiting this project does.
					</p>
				</div>
			</div>
		</div>
	</div>
</div>
