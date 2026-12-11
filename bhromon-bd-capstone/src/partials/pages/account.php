<?php
/**
 * Account page body.
 *
 * @var array<string,mixed> $user
 * @var array<string,string> $errors
 * @var array<string,string> $old
 * @var int $booking_count
 * @var int $pending_count
 * @var int $wishlist_count
 */
declare( strict_types=1 );

$err = static fn( string $key ): string => (string) ( $errors[ $key ] ?? '' );
?>
<div class="container py-4 py-md-5">
	<div class="row g-4">
		<div class="col-12 col-lg-4">
			<div class="card border-0 shadow-sm mb-4">
				<div class="card-body p-4">
					<h1 class="h4 mb-1"><?php echo e( $user['name'] ); ?></h1>
					<p class="text-secondary small mb-3"><?php echo e( $user['email'] ); ?></p>

					<dl class="row small mb-4">
						<dt class="col-6 fw-normal text-secondary">Member since</dt>
						<dd class="col-6 text-end mb-1"><?php echo e( nice_date( (string) $user['created_at'] ) ); ?></dd>
						<dt class="col-6 fw-normal text-secondary">Role</dt>
						<dd class="col-6 text-end mb-1"><?php echo e( $user['role'] ); ?></dd>
						<dt class="col-6 fw-normal text-secondary">Booking requests</dt>
						<dd class="col-6 text-end mb-1"><?php echo e( (string) $booking_count ); ?> (<?php echo e( (string) $pending_count ); ?> pending)</dd>
						<dt class="col-6 fw-normal text-secondary">Saved tours</dt>
						<dd class="col-6 text-end mb-0"><?php echo e( (string) $wishlist_count ); ?></dd>
					</dl>

					<div class="d-grid gap-2">
						<a class="btn btn-primary" href="<?php echo e( url( '/my-bookings.php' ) ); ?>">My bookings</a>
						<a class="btn btn-outline-secondary" href="<?php echo e( url( '/wishlist.php' ) ); ?>">Wishlist</a>
						<a class="btn btn-link btn-sm text-danger" href="<?php echo e( url( '/logout.php?csrf_token=' . rawurlencode( Csrf::token() ) ) ); ?>">Sign out</a>
					</div>
				</div>
			</div>

			<p class="small text-secondary">
				The email address cannot be changed here: that would need a verification
				loop, and this project has no email. Ask an administrator.
			</p>
		</div>

		<div class="col-12 col-lg-8">
			<?php if ( $errors ) : ?>
				<div class="alert alert-danger" role="alert">
					<ul class="mb-0 small">
						<?php foreach ( $errors as $message ) : ?>
							<li><?php echo e( $message ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>

			<div class="card border-0 shadow-sm mb-4">
				<div class="card-body p-4">
					<h2 class="h5 mb-3">Profile</h2>
					<form method="post" action="<?php echo e( url( '/account.php' ) ); ?>" novalidate>
						<?php echo Csrf::field(); ?>
						<input type="hidden" name="action" value="profile">

						<div class="row g-3">
							<div class="col-12 col-md-6">
								<label class="form-label" for="name">Name</label>
								<input class="form-control<?php echo $err( 'name' ) ? ' is-invalid' : ''; ?>" type="text"
									id="name" name="name" required minlength="2" maxlength="120" autocomplete="name"
									value="<?php echo e( $old['name'] ?? $user['name'] ); ?>">
								<?php if ( $err( 'name' ) ) : ?>
									<div class="invalid-feedback"><?php echo e( $err( 'name' ) ); ?></div>
								<?php endif; ?>
							</div>
							<div class="col-12 col-md-6">
								<label class="form-label" for="phone">Mobile</label>
								<input class="form-control<?php echo $err( 'phone' ) ? ' is-invalid' : ''; ?>" type="tel"
									id="phone" name="phone" maxlength="20" autocomplete="tel" inputmode="tel"
									value="<?php echo e( $old['phone'] ?? $user['phone'] ); ?>" placeholder="01712345678">
								<?php if ( $err( 'phone' ) ) : ?>
									<div class="invalid-feedback"><?php echo e( $err( 'phone' ) ); ?></div>
								<?php endif; ?>
							</div>
							<div class="col-12 col-md-6">
								<label class="form-label" for="email-readonly">Email</label>
								<input class="form-control" type="email" id="email-readonly" value="<?php echo e( $user['email'] ); ?>" readonly>
								<div class="form-text">Not editable here — see the note on the left.</div>
							</div>
						</div>

						<button class="btn btn-primary mt-3" type="submit">Save profile</button>
					</form>
				</div>
			</div>

			<div class="card border-0 shadow-sm" id="password">
				<div class="card-body p-4">
					<h2 class="h5 mb-3">Change password</h2>
					<form method="post" action="<?php echo e( url( '/account.php' ) ); ?>" novalidate>
						<?php echo Csrf::field(); ?>
						<input type="hidden" name="action" value="password">

						<div class="row g-3">
							<div class="col-12">
								<label class="form-label" for="current_password">Current password</label>
								<input class="form-control<?php echo $err( 'current_password' ) ? ' is-invalid' : ''; ?>"
									type="password" id="current_password" name="current_password"
									required autocomplete="current-password">
								<?php if ( $err( 'current_password' ) ) : ?>
									<div class="invalid-feedback"><?php echo e( $err( 'current_password' ) ); ?></div>
								<?php endif; ?>
							</div>
							<div class="col-12 col-md-6">
								<label class="form-label" for="new_password">New password</label>
								<input class="form-control<?php echo $err( 'password' ) ? ' is-invalid' : ''; ?>"
									type="password" id="new_password" name="password" required minlength="8"
									autocomplete="new-password">
								<?php if ( $err( 'password' ) ) : ?>
									<div class="invalid-feedback"><?php echo e( $err( 'password' ) ); ?></div>
								<?php endif; ?>
							</div>
							<div class="col-12 col-md-6">
								<label class="form-label" for="password_confirmation">New password again</label>
								<input class="form-control<?php echo $err( 'password_confirmation' ) ? ' is-invalid' : ''; ?>"
									type="password" id="password_confirmation" name="password_confirmation"
									required minlength="8" autocomplete="new-password">
								<?php if ( $err( 'password_confirmation' ) ) : ?>
									<div class="invalid-feedback"><?php echo e( $err( 'password_confirmation' ) ); ?></div>
								<?php endif; ?>
							</div>
						</div>

						<button class="btn btn-primary mt-3" type="submit">Change password</button>
						<p class="small text-secondary mt-2 mb-0">Signing in again is not required, but the session id changes.</p>
					</form>
				</div>
			</div>
		</div>
	</div>
</div>
