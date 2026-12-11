<?php
/**
 * The tour detail page: gallery, facts, itinerary, price and the booking form.
 *
 * @var array<string,mixed> $tour
 * @var list<array<string,mixed>> $gallery
 * @var list<array<string,mixed>> $related
 * @var list<int> $wishlist_ids
 * @var array<string,string> $errors
 * @var array<string,string> $old
 */

declare( strict_types=1 );

$tourId     = (int) $tour['id'];
$inWishlist = in_array( $tourId, $wishlist_ids, true );
$highlights = json_list( (string) $tour['highlights'] );
$itinerary  = json_list( (string) $tour['itinerary'] );
$maxGuests  = min( Pricing::MAX_GUESTS, (int) $tour['max_guests'] );
$images     = array();

foreach ( $gallery as $image ) {
	$images[] = array(
		'path' => (string) $image['path'],
		'alt'  => (string) ( $image['alt'] ?? '' ),
	);
}
if ( array() === $images ) {
	$images[] = array( 'path' => (string) ( $tour['image'] ?: 'img/div/' . $tour['division_slug'] . '.svg' ), 'alt' => (string) $tour['title'] );
}

$formErrors = $errors;
$formOld    = $old;
$defaultGuests = (int) ( $formOld['guests'] ?? 2 );
$minDate    = date( 'Y-m-d', strtotime( '+1 day' ) );
$travelDate = (string) ( $formOld['travel_date'] ?? $minDate );
?>
<div class="container py-4 py-md-5">
	<nav aria-label="Breadcrumb" class="mb-3">
		<ol class="breadcrumb small mb-0">
			<li class="breadcrumb-item"><a href="<?php echo e( url( '/' ) ); ?>">Home</a></li>
			<li class="breadcrumb-item"><a href="<?php echo e( url( '/tours.php' ) ); ?>">Tours</a></li>
			<li class="breadcrumb-item">
				<a href="<?php echo e( url( '/tours.php?division=' . rawurlencode( (string) $tour['division_slug'] ) ) ); ?>">
					<?php echo e( $tour['division_name'] ); ?>
				</a>
			</li>
			<li class="breadcrumb-item active" aria-current="page"><?php echo e( $tour['title'] ); ?></li>
		</ol>
	</nav>

	<div class="row g-4 g-lg-5">
		<div class="col-12 col-lg-7">
			<?php if ( (int) $tour['is_sample'] === 1 ) : ?>
				<p class="badge text-bg-warning text-dark sample-flag mb-2">Sample data · invented tour</p>
			<?php endif; ?>

			<div class="d-flex align-items-start justify-content-between gap-3">
				<h1 class="h2 mb-2"><?php echo e( $tour['title'] ); ?></h1>

				<?php // Save for later. Signed out, the button is a link to the sign-in
				// page instead — the AJAX endpoint would answer 401 anyway.
				if ( Auth::check() ) : ?>
					<button type="button" class="wish-btn flex-shrink-0" data-wish-toggle="<?php echo e( (string) $tourId ); ?>"
						aria-pressed="<?php echo $inWishlist ? 'true' : 'false'; ?>"
						aria-label="<?php echo $inWishlist ? 'Remove from wishlist' : 'Save to wishlist'; ?>"
						title="<?php echo $inWishlist ? 'Saved' : 'Save to wishlist'; ?>">
						<i class="bi <?php echo $inWishlist ? 'bi-heart-fill' : 'bi-heart'; ?>" aria-hidden="true"></i>
					</button>
				<?php else : ?>
					<a class="wish-btn flex-shrink-0" href="<?php echo e( url( '/login.php' ) ); ?>"
						aria-label="Sign in to save this tour" title="Sign in to save this tour">
						<i class="bi bi-heart" aria-hidden="true"></i>
					</a>
				<?php endif; ?>
			</div>
			<p class="text-secondary mb-3">
				<i class="bi bi-geo-alt" aria-hidden="true"></i> <?php echo e( $tour['division_name'] ); ?>
				<span class="mx-2" aria-hidden="true">·</span>
				<i class="bi bi-clock" aria-hidden="true"></i> <?php echo e( plural( (int) $tour['duration_days'], 'day' ) ); ?>
				<?php if ( (int) $tour['duration_nights'] > 0 ) : ?>
					/ <?php echo e( plural( (int) $tour['duration_nights'], 'night' ) ); ?>
				<?php endif; ?>
			</p>

			<!-- Gallery: a Bootstrap carousel, plus a modal for the same images at
			     full size. Both are keyboard operable; the thumbnails are buttons. -->
			<div id="tour-gallery" class="carousel slide tour-gallery mb-3" data-bs-ride="false">
				<div class="carousel-inner rounded-4 overflow-hidden">
					<?php foreach ( $images as $index => $image ) : ?>
						<div class="carousel-item<?php echo 0 === $index ? ' active' : ''; ?>">
							<img class="d-block w-100 gallery-image" src="<?php echo e( image_url( $image['path'] ) ); ?>"
								alt="<?php echo e( $image['alt'] ); ?>" width="800" height="460"
								<?php echo 0 === $index ? 'fetchpriority="high"' : 'loading="lazy"'; ?>>
						</div>
					<?php endforeach; ?>
				</div>

				<?php if ( count( $images ) > 1 ) : ?>
					<div class="carousel-indicators">
						<?php foreach ( $images as $index => $image ) : ?>
							<button type="button" data-bs-target="#tour-gallery" data-bs-slide-to="<?php echo e( (string) $index ); ?>"
								class="<?php echo 0 === $index ? 'active' : ''; ?>"
								aria-label="Image <?php echo e( (string) ( $index + 1 ) ); ?>"
								<?php echo 0 === $index ? 'aria-current="true"' : ''; ?>></button>
						<?php endforeach; ?>
					</div>
					<button class="carousel-control-prev" type="button" data-bs-target="#tour-gallery" data-bs-slide="prev">
						<span class="carousel-control-prev-icon" aria-hidden="true"></span><span class="visually-hidden">Previous image</span>
					</button>
					<button class="carousel-control-next" type="button" data-bs-target="#tour-gallery" data-bs-slide="next">
						<span class="carousel-control-next-icon" aria-hidden="true"></span><span class="visually-hidden">Next image</span>
					</button>
				<?php endif; ?>
			</div>

			<?php if ( count( $images ) > 1 ) : ?>
				<div class="d-flex gap-2 mb-4">
					<?php foreach ( $images as $index => $image ) : ?>
						<button class="gallery-thumb p-0 border rounded-3 overflow-hidden" type="button"
							data-bs-toggle="modal" data-bs-target="#gallery-modal"
							data-image="<?php echo e( image_url( $image['path'] ) ); ?>"
							data-alt="<?php echo e( $image['alt'] ); ?>"
							data-index="<?php echo e( (string) ( $index + 1 ) ); ?>">
							<img src="<?php echo e( image_url( $image['path'] ) ); ?>" alt=""
								width="120" height="70" loading="lazy">
							<span class="visually-hidden">Open image <?php echo e( (string) ( $index + 1 ) ); ?> of <?php echo e( (string) count( $images ) ); ?> at full size</span>
						</button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<p class="lead"><?php echo e( $tour['summary'] ); ?></p>
			<p><?php echo e( $tour['description'] ); ?></p>

			<?php if ( $highlights ) : ?>
				<h2 class="h5 mt-4">What is included</h2>
				<ul class="highlights list-unstyled">
					<?php foreach ( $highlights as $highlight ) : ?>
						<li class="mb-2 d-flex gap-2">
							<i class="bi bi-check-circle-fill text-success" aria-hidden="true"></i>
							<span><?php echo e( (string) $highlight ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<?php if ( $itinerary ) : ?>
				<h2 class="h5 mt-4">Day by day</h2>
				<div class="accordion" id="itinerary">
					<?php foreach ( $itinerary as $index => $day ) : ?>
						<?php
						$dayNumber = (int) ( $day['day'] ?? ( $index + 1 ) );
						$collapseId = 'itinerary-day-' . $dayNumber;
						$expanded   = 0 === $index;
						?>
						<div class="accordion-item">
							<h3 class="accordion-header" id="<?php echo e( $collapseId ); ?>-heading">
								<button class="accordion-button<?php echo $expanded ? '' : ' collapsed'; ?>" type="button"
									data-bs-toggle="collapse" data-bs-target="#<?php echo e( $collapseId ); ?>"
									aria-expanded="<?php echo $expanded ? 'true' : 'false'; ?>"
									aria-controls="<?php echo e( $collapseId ); ?>">
									<span class="badge text-bg-secondary me-2">Day <?php echo e( (string) $dayNumber ); ?></span>
									<?php echo e( (string) ( $day['title'] ?? '' ) ); ?>
								</button>
							</h3>
							<div id="<?php echo e( $collapseId ); ?>" class="accordion-collapse collapse<?php echo $expanded ? ' show' : ''; ?>"
								aria-labelledby="<?php echo e( $collapseId ); ?>-heading" data-bs-parent="#itinerary">
								<div class="accordion-body"><?php echo e( (string) ( $day['body'] ?? '' ) ); ?></div>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<!-- ---------------------------------------------------------------- -->
		<aside class="col-12 col-lg-5">
			<div class="booking-card card border-0 shadow-sm sticky-lg-top" id="book">
				<div class="card-body p-4">
					<p class="text-secondary small mb-1">From</p>
					<p class="h3 mb-1">
						<span class="tour-price"><?php echo e( money( (int) $tour['price'] ) ); ?></span>
						<span class="text-secondary fs-6 fw-normal">/ person</span>
					</p>
					<p class="small text-secondary">
						No payment is taken on this site. Sending this form creates a
						<strong>pending request</strong> that an administrator can confirm.
					</p>

					<?php if ( $formErrors ) : ?>
						<div class="alert alert-danger" role="alert">
							<p class="mb-1 fw-semibold">Please check the form:</p>
							<ul class="mb-0 small">
								<?php foreach ( $formErrors as $message ) : ?>
									<li><?php echo e( $message ); ?></li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>

					<form method="post" action="<?php echo e( url( '/booking.php' ) ); ?>" id="booking-form"
						data-quote-url="<?php echo e( url( '/api/booking-quote.php' ) ); ?>"
						data-unit-price="<?php echo e( (string) (int) $tour['price'] ); ?>"
						data-max-guests="<?php echo e( (string) $maxGuests ); ?>" novalidate>
						<?php echo Csrf::field(); ?>
						<input type="hidden" name="tour_id" value="<?php echo e( (string) $tourId ); ?>">

						<div class="mb-3">
							<label class="form-label" for="guests">Guests</label>
							<select class="form-select" id="guests" name="guests" required data-guests>
								<?php for ( $n = 1; $n <= $maxGuests; $n++ ) : ?>
									<option value="<?php echo e( (string) $n ); ?>" <?php echo $n === $defaultGuests ? 'selected' : ''; ?>>
										<?php echo e( (string) $n ); ?> <?php echo e( plural( $n, 'guest' ) ); ?>
									</option>
								<?php endfor; ?>
							</select>
						</div>

						<div class="mb-3">
							<label class="form-label" for="travel_date">Travel date</label>
							<input class="form-control" type="date" id="travel_date" name="travel_date"
								min="<?php echo e( $minDate ); ?>" value="<?php echo e( $travelDate ); ?>" required>
							<div class="form-text">Tomorrow at the earliest.</div>
						</div>

						<div class="mb-3">
							<label class="form-label" for="customer_name">Your name</label>
							<input class="form-control" type="text" id="customer_name" name="customer_name"
								value="<?php echo e( $formOld['customer_name'] ?? ( Auth::user()['name'] ?? '' ) ); ?>"
								required minlength="2" maxlength="120" autocomplete="name">
						</div>

						<div class="mb-3">
							<label class="form-label" for="customer_email">Email</label>
							<input class="form-control" type="email" id="customer_email" name="customer_email"
								value="<?php echo e( $formOld['customer_email'] ?? ( Auth::user()['email'] ?? '' ) ); ?>"
								required maxlength="190" autocomplete="email">
						</div>

						<div class="mb-3">
							<label class="form-label" for="customer_phone">Mobile</label>
							<input class="form-control" type="tel" id="customer_phone" name="customer_phone"
								value="<?php echo e( $formOld['customer_phone'] ?? ( Auth::user()['phone'] ?? '' ) ); ?>"
								required maxlength="20" autocomplete="tel" inputmode="tel"
								placeholder="01712345678">
							<div class="form-text">Bangladeshi mobile number, 11 digits.</div>
						</div>

						<div class="mb-3">
							<label class="form-label" for="notes">Anything we should know? <span class="text-secondary fw-normal">(optional)</span></label>
							<textarea class="form-control" id="notes" name="notes" rows="2" maxlength="500"><?php echo e( $formOld['notes'] ?? '' ); ?></textarea>
						</div>

						<div class="price-summary rounded-3 p-3 mb-3" aria-live="polite" data-quote-summary>
							<div class="d-flex justify-content-between small text-secondary">
								<span data-quote-per-person><?php echo e( money( (int) $tour['price'] ) ); ?> × <span data-quote-guests><?php echo e( (string) $defaultGuests ); ?></span> guests</span>
							</div>
							<p class="d-flex justify-content-between align-items-baseline mb-0 mt-1">
								<span class="fw-semibold">Total</span>
								<span class="h4 mb-0" data-quote-total><?php echo e( money( (int) $tour['price'] * $defaultGuests ) ); ?></span>
							</p>
							<p class="small text-secondary mb-0 mt-1" data-quote-note>Nothing is charged. This is the price you would be quoted.</p>
						</div>

						<button class="btn btn-primary w-100" type="submit" data-submit>
							Request this tour
						</button>

						<p class="small text-secondary mt-2 mb-0" data-form-status role="status"></p>
					</form>

					<?php if ( ! Auth::check() ) : ?>
						<p class="small text-secondary mt-3 mb-0">
							You can fill this in without an account, but you will be asked to
							<a href="<?php echo e( url( '/login.php' ) ); ?>">sign in</a> or
							<a href="<?php echo e( url( '/register.php' ) ); ?>">create one</a> before the
							request is stored — that is how "My bookings" knows it is yours.
						</p>
					<?php endif; ?>
				</div>
			</div>
		</aside>
	</div>

	<?php if ( $related ) : ?>
		<section class="mt-5" aria-labelledby="related-heading">
			<h2 id="related-heading" class="h4 mb-3">Also in <?php echo e( $tour['division_name'] ); ?></h2>
			<div class="row g-4">
				<?php foreach ( $related as $other ) : ?>
					<div class="col-12 col-md-6 col-lg-4">
						<?php partial( 'tour-card', array( 'tour' => $other, 'wishlist_ids' => $wishlist_ids ) ); ?>
					</div>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>
</div>

<!-- Full-size gallery modal. One modal, reused by every thumbnail. -->
<div class="modal fade" id="gallery-modal" tabindex="-1" aria-labelledby="gallery-modal-title" aria-hidden="true">
	<div class="modal-dialog modal-xl modal-dialog-centered">
		<div class="modal-content">
			<div class="modal-header">
				<h2 class="modal-title h6" id="gallery-modal-title"><?php echo e( $tour['title'] ); ?> — image</h2>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
			</div>
			<div class="modal-body p-0 text-center bg-dark">
				<img class="img-fluid" src="<?php echo e( image_url( $images[0]['path'] ) ); ?>" alt="" data-modal-image>
			</div>
		</div>
	</div>
</div>
