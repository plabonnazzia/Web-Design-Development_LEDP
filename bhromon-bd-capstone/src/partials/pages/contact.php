<?php
/**
 * Contact page body.
 *
 * @var array<string,string> $errors
 * @var array<string,string> $old
 */

declare( strict_types=1 );

$fieldError = static fn( string $key ): string => (string) ( $errors[ $key ] ?? '' );
?>
<div class="container py-4 py-md-5">
	<div class="row g-4 g-lg-5">
		<div class="col-12 col-lg-5">
			<h1 class="h2 mb-3">Contact</h1>
			<p class="text-secondary">
				Questions about the project, a bug, or a suggestion — this form stores the
				message in the database and an administrator reads it in the admin panel.
			</p>

			<div class="alert alert-info small" role="note">
				<strong>No email is sent.</strong> This project has no mail setup, so nothing
				arrives in an inbox. That is a limitation, not a feature, and it is listed in
				the README.
			</div>

			<h2 class="h6 mt-4">Placeholders you must replace</h2>
			<ul class="list-unstyled small text-secondary">
				<li><i class="bi bi-telephone me-2" aria-hidden="true"></i>01XXXXXXXXX</li>
				<li><i class="bi bi-envelope me-2" aria-hidden="true"></i>hello@example.com</li>
				<li><i class="bi bi-geo-alt me-2" aria-hidden="true"></i>Chattogram, Bangladesh</li>
			</ul>
		</div>

		<div class="col-12 col-lg-7">
			<div class="card border-0 shadow-sm" id="contact-form">
				<div class="card-body p-4">
					<h2 class="h5 mb-3">Send a message</h2>

					<?php if ( $errors ) : ?>
						<div class="alert alert-danger" role="alert">
							<p class="mb-1 fw-semibold">Please check the form:</p>
							<ul class="mb-0 small">
								<?php foreach ( $errors as $message ) : ?>
									<li><?php echo e( $message ); ?></li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>

					<form method="post" action="<?php echo e( url( '/contact.php' ) ); ?>" novalidate>
						<?php echo Csrf::field(); ?>

						<div class="mb-3">
							<label class="form-label" for="name">Your name</label>
							<input class="form-control<?php echo $fieldError( 'name' ) ? ' is-invalid' : ''; ?>" type="text"
								id="name" name="name" value="<?php echo e( $old['name'] ?? ( Auth::user()['name'] ?? '' ) ); ?>"
								required minlength="2" maxlength="120" autocomplete="name"
								<?php echo $fieldError( 'name' ) ? 'aria-describedby="name-error" aria-invalid="true"' : ''; ?>>
							<?php if ( $fieldError( 'name' ) ) : ?>
								<div class="invalid-feedback" id="name-error"><?php echo e( $fieldError( 'name' ) ); ?></div>
							<?php endif; ?>
						</div>

						<div class="mb-3">
							<label class="form-label" for="email">Email</label>
							<input class="form-control<?php echo $fieldError( 'email' ) ? ' is-invalid' : ''; ?>" type="email"
								id="email" name="email" value="<?php echo e( $old['email'] ?? ( Auth::user()['email'] ?? '' ) ); ?>"
								required maxlength="190" autocomplete="email"
								<?php echo $fieldError( 'email' ) ? 'aria-describedby="email-error" aria-invalid="true"' : ''; ?>>
							<?php if ( $fieldError( 'email' ) ) : ?>
								<div class="invalid-feedback" id="email-error"><?php echo e( $fieldError( 'email' ) ); ?></div>
							<?php endif; ?>
						</div>

						<div class="mb-3">
							<label class="form-label" for="subject">Subject</label>
							<input class="form-control<?php echo $fieldError( 'subject' ) ? ' is-invalid' : ''; ?>" type="text"
								id="subject" name="subject" value="<?php echo e( $old['subject'] ?? '' ); ?>"
								required minlength="3" maxlength="160"
								<?php echo $fieldError( 'subject' ) ? 'aria-describedby="subject-error" aria-invalid="true"' : ''; ?>>
							<?php if ( $fieldError( 'subject' ) ) : ?>
								<div class="invalid-feedback" id="subject-error"><?php echo e( $fieldError( 'subject' ) ); ?></div>
							<?php endif; ?>
						</div>

						<div class="mb-3">
							<label class="form-label" for="message">Message</label>
							<textarea class="form-control<?php echo $fieldError( 'message' ) ? ' is-invalid' : ''; ?>" id="message"
								name="message" rows="5" required minlength="10" maxlength="2000"
								<?php echo $fieldError( 'message' ) ? 'aria-describedby="message-error" aria-invalid="true"' : ''; ?>><?php echo e( $old['message'] ?? '' ); ?></textarea>
							<?php if ( $fieldError( 'message' ) ) : ?>
								<div class="invalid-feedback" id="message-error"><?php echo e( $fieldError( 'message' ) ); ?></div>
							<?php endif; ?>
							<div class="form-text">At least 10 characters. Plain text — HTML is refused.</div>
						</div>

						<button class="btn btn-primary" type="submit">Send message</button>
						<p class="small text-secondary mt-2 mb-0">Messages are stored, not emailed.</p>
					</form>
				</div>
			</div>
		</div>
	</div>
</div>
