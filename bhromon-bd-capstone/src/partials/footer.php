<?php
/**
 * Footer. The sample-data note is in the footer of every page on purpose: it is
 * the one claim this project must never let a visitor forget.
 */

declare( strict_types=1 );

$appName = (string) ( $config['app_name'] ?? 'Bhromon BD' );
?>
</main>

<footer class="site-footer mt-auto border-top">
	<div class="container py-4">
		<div class="row gy-4">
			<div class="col-12 col-md-5">
				<p class="footer-brand mb-1"><?php echo e( $appName ); ?></p>
				<p class="text-secondary small mb-2">
					A tour-package booking website built as a learning project.
					Every tour, price and departure on this site is <strong>invented</strong>.
				</p>
				<p class="badge text-bg-warning text-dark mb-0">SAMPLE DATA · no real bookings</p>
			</div>

			<div class="col-6 col-md-3">
				<h2 class="footer-heading">Explore</h2>
				<ul class="list-unstyled small">
					<li><a href="<?php echo e( url( '/tours.php' ) ); ?>">All tours</a></li>
					<li><a href="<?php echo e( url( '/about.php' ) ); ?>">About this project</a></li>
					<li><a href="<?php echo e( url( '/contact.php' ) ); ?>">Contact</a></li>
				</ul>
			</div>

			<div class="col-6 col-md-4">
				<h2 class="footer-heading">Placeholders</h2>
				<ul class="list-unstyled small text-secondary">
					<li>Phone: 01XXXXXXXXX</li>
					<li>Email: hello@example.com</li>
					<li>Office: Chattogram, Bangladesh</li>
				</ul>
				<p class="small text-secondary mb-0">Replace these before showing the site to anyone.</p>
			</div>
		</div>

		<hr class="my-3">
		<p class="small text-secondary mb-0">
			&copy; <?php echo e( date( 'Y' ) ); ?> <?php echo e( $appName ); ?> — learning project, not a real business.
			No payment is taken anywhere on this site.
		</p>
	</div>
</footer>

<script src="<?php echo e( asset( 'vendor/jquery/jquery.min.js' ) ); ?>"></script>
<script src="<?php echo e( asset( 'vendor/bootstrap/bootstrap.bundle.min.js' ) ); ?>"></script>
<script src="<?php echo e( asset( 'js/app.js' ) ); ?>"></script>
</body>
</html>
