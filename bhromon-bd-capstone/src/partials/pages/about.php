<?php
/** About page body. */
declare( strict_types=1 );
?>
<div class="container py-4 py-md-5">
	<div class="row justify-content-center">
		<div class="col-12 col-lg-9">
			<h1 class="h2 mb-3">About this project</h1>

			<div class="alert alert-warning text-dark" role="note">
				<p class="mb-1 fw-semibold">This is a learning project, not a travel agency.</p>
				<p class="mb-0 small">
					There are no clients, no customers, no real tours and no real bookings here.
					The eleven tours are invented, the prices are invented, and no money is taken
					anywhere on the site. There are no reviews or ratings, because there are no
					customers to leave any.
				</p>
			</div>

			<p class="lead">
				Bhromon BD is a tour-package booking website built to practise PHP, SQLite,
				Bootstrap and jQuery on one realistic feature set: browse, filter, save,
				request a booking, and manage the requests.
			</p>

			<h2 class="h5 mt-4">What actually works</h2>
			<ul>
				<li>Browsing and filtering the tours without a page reload (the fallback is a normal GET form).</li>
				<li>Accounts: register, sign in, edit your profile, sign out.</li>
				<li>A wishlist that toggles over AJAX.</li>
				<li>A booking request that is validated on the server and stored with the status <code>pending</code>.</li>
				<li>An admin panel to manage tours, confirm or cancel requests, and read contact messages.</li>
			</ul>

			<h2 class="h5 mt-4">What does not exist, on purpose</h2>
			<ul>
				<li><strong>No payments.</strong> There is no card form and no gateway. Nothing in this repository can take money.</li>
				<li><strong>No email.</strong> Contact messages and booking requests are stored in the database, not sent anywhere.</li>
				<li><strong>No real photographs.</strong> The images are SVG placeholders drawn for this project. Swapping in your own photos is documented in <code>docs/decisions.md</code>.</li>
				<li><strong>No reviews or ratings.</strong> A review section with invented customers would be a lie with a five-star average.</li>
			</ul>

			<h2 class="h5 mt-4">How it is built</h2>
			<div class="table-responsive">
				<table class="table table-sm align-middle">
					<caption class="visually-hidden">The layers this project is built from</caption>
					<thead>
						<tr><th scope="col">Layer</th><th scope="col">What it does here</th></tr>
					</thead>
					<tbody>
						<tr><td>HTML5</td><td>Semantic structure: one <code>h1</code> per page, landmarks, labelled forms, alt text on every image.</td></tr>
						<tr><td>CSS3</td><td>Design tokens, the dark theme, the card hover, and the print stylesheet — in <code>assets/css/app.css</code>, on top of Bootstrap.</td></tr>
						<tr><td>Bootstrap 5</td><td>Grid, navbar, carousel, accordion and modal. Vendored, so the site works offline.</td></tr>
						<tr><td>JavaScript</td><td>Debounced search, the live price total, the wishlist toggle, the theme switch and the scroll reveal.</td></tr>
						<tr><td>jQuery 3</td><td>The AJAX calls and the DOM work. The only framework in the project.</td></tr>
						<tr><td>PHP 8</td><td>Routing, sessions, CSRF, server-side validation, uploads and the admin actions. No framework: the request goes in, the response comes out.</td></tr>
						<tr><td>SQLite (PDO)</td><td>One file, prepared statements only, with CHECK constraints doing part of the validation for us.</td></tr>
					</tbody>
				</table>
			</div>

			<h2 class="h5 mt-4">The honest caveat</h2>
			<p>
				This is a student project. It was not security-audited, it has not been
				load-tested, and it has only ever run on SQLite. Please do not put real
				customer data in it without reading <code>docs/security.md</code> first.
			</p>

			<p class="mt-4 mb-0">
				<a class="btn btn-primary" href="<?php echo e( url( '/tours.php' ) ); ?>">Look at the tours</a>
				<a class="btn btn-outline-secondary" href="<?php echo e( url( '/contact.php' ) ); ?>">Send a message</a>
			</p>
		</div>
	</div>
</div>
