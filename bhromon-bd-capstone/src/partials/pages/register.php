<?php
/**
 * Registration page.
 *
 * @var array<string,string> $errors
 * @var array<string,string> $old
 */
declare( strict_types=1 );
$err = static fn( string $key ): string => (string) ( $errors[ $key ] ?? '' );
?>
<div class="container py-5">
	<div class="row justify-content-center">
		<div class="col-12 col-md-9 col-lg-6">
			<div class="card border-0 shadow-sm">
				<div class="card-body p-4">
					<h1 class="h4 mb-1">Create an account</h1>
					<p class="text-secondary small mb-4">
						Needed to keep a wishlist and to store booking requests. No email is sent,
						so there is no confirmation link and no "forgot password" — an administrator
						resets a password by hand. That is a limitation of this project.
					</p>

					<?php if ( $errors ) : ?>
						<div class="alert alert-danger" role="alert">
							<ul class="mb-0 small">
								<?php foreach ( $errors as $message ) : ?>
									<li><?php echo e( $message ); ?></li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>

					<form method="post" action="<?php echo e( url( '/register.php' ) ); ?>" novalidate>
						<?php echo Csrf::field(); ?>

						<div class="mb-3">
							<label class="form-label" for="name">Your name</label>
							<input class="form-control" type="text" id="name" name="name"
								value="<?php echo e( $old['name'] ?? '' ); ?>" required minlength="2" maxlength="120"
								autocomplete="name">
						</div>

						<div class="mb-3">
							<label class="form-label" for="email">Email</label>
							<input class="form-control" type="email" id="email" name="email"
								value="<?php echo e( $old['email'] ?? '' ); ?>" required maxlength="190"
								autocomplete="email">
						</div>

						<div class="mb-3">
							<label class="form-label" for="phone">Mobile <span class="text-secondary fw-normal">(optional)</span></label>
							<input class="form-control" type="tel" id="phone" name="phone"
								value="<?php echo e( $old['phone'] ?? '' ); ?>" maxlength="20"
								autocomplete="tel" inputmode="tel" placeholder="01712345678">
						</div>

						<div class="mb-3">
							<label class="form-label" for="password">Password</label>
							<input class="form-control" type="password" id="password" name="password"
								required minlength="8" autocomplete="new-password">
							<div class="form-text">At least 8 characters, with a letter and a number.</div>
						</div>

						<div class="mb-3">
							<label class="form-label" for="password_confirmation">Password again</label>
							<input class="form-control" type="password" id="password_confirmation"
								name="password_confirmation" required minlength="8" autocomplete="new-password">
						</div>

						<button class="btn btn-primary w-100" type="submit">Create account</button>
					</form>

					<p class="small text-secondary mt-3 mb-0">
						Already have one? <a href="<?php echo e( url( '/login.php' ) ); ?>">Sign in</a>.
					</p>
				</div>
			</div>
		</div>
	</div>
</div>
