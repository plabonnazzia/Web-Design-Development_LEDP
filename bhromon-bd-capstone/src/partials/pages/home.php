<?php
/**
 * The home page: hero carousel, featured tours, how it works, the divisions.
 *
 * @var list<array<string,mixed>> $featured
 * @var list<array{slug:string,name:string,count:int}> $divisions
 * @var list<int> $wishlist_ids
 * @var list<array<string,mixed>> $hero_slides
 */

declare( strict_types=1 );
?>
<section class="hero pb-4 pt-3 pt-md-4">
	<div class="container">
		<div id="hero-carousel" class="carousel slide hero-carousel rounded-4 overflow-hidden" data-bs-ride="carousel" data-bs-interval="6000">
			<div class="carousel-inner">
				<?php foreach ( $hero_slides as $index => $slide ) : ?>
					<div class="carousel-item<?php echo 0 === $index ? ' active' : ''; ?>">
						<div class="hero-slide">
							<img class="hero-slide__image" src="<?php echo e( asset( $slide['image'] ) ); ?>"
								alt="<?php echo e( $slide['alt'] ); ?>" width="800" height="460"
								<?php echo 0 === $index ? 'fetchpriority="high"' : 'loading="lazy"'; ?>>
							<div class="hero-slide__body">
								<p class="badge text-bg-warning text-dark sample-flag mb-2">Sample data · invented tours</p>
								<h2 class="hero-slide__title"><?php echo e( $slide['title'] ); ?></h2>
								<p class="hero-slide__text"><?php echo e( $slide['text'] ); ?></p>
								<a class="btn btn-light" href="<?php echo e( $slide['url'] ); ?>"><?php echo e( $slide['cta'] ); ?></a>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<?php if ( count( $hero_slides ) > 1 ) : ?>
				<button class="carousel-control-prev" type="button" data-bs-target="#hero-carousel" data-bs-slide="prev">
					<span class="carousel-control-prev-icon" aria-hidden="true"></span><span class="visually-hidden">Previous slide</span>
				</button>
				<button class="carousel-control-next" type="button" data-bs-target="#hero-carousel" data-bs-slide="next">
					<span class="carousel-control-next-icon" aria-hidden="true"></span><span class="visually-hidden">Next slide</span>
				</button>
				<div class="carousel-indicators">
					<?php foreach ( $hero_slides as $index => $slide ) : ?>
						<button type="button" data-bs-target="#hero-carousel" data-bs-slide-to="<?php echo e( (string) $index ); ?>"
							class="<?php echo 0 === $index ? 'active' : ''; ?>"
							aria-label="Slide <?php echo e( (string) ( $index + 1 ) ); ?>: <?php echo e( $slide['title'] ); ?>"
							<?php echo 0 === $index ? 'aria-current="true"' : ''; ?>></button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<h1 class="visually-hidden">Bhromon BD — sample tour packages across Bangladesh</h1>
	</div>
</section>

<section class="py-4" aria-labelledby="featured-heading">
	<div class="container">
		<div class="d-flex align-items-baseline justify-content-between mb-3">
			<h2 id="featured-heading" class="h4 mb-0">Featured tours</h2>
			<a class="small" href="<?php echo e( url( '/tours.php' ) ); ?>">See every tour →</a>
		</div>

		<?php if ( array() === $featured ) : ?>
			<p class="text-secondary">No tours are marked as featured yet.</p>
		<?php else : ?>
			<div class="row g-4">
				<?php foreach ( $featured as $tour ) : ?>
					<div class="col-12 col-md-6 col-lg-4">
						<?php partial( 'tour-card', array( 'tour' => $tour, 'wishlist_ids' => $wishlist_ids ) ); ?>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</section>

<section class="py-5 how-it-works" aria-labelledby="how-heading">
	<div class="container">
		<h2 id="how-heading" class="h4 mb-4">How this works</h2>
		<div class="row g-4">
			<div class="col-12 col-md-4">
				<div class="step-card reveal h-100">
					<p class="step-card__number" aria-hidden="true">1</p>
					<h3 class="h6">Filter the list</h3>
					<p class="small text-secondary mb-0">
						Pick a division, a price range and a length. The list narrows as you
						type — and the address bar keeps the filters, so a link works.
					</p>
				</div>
			</div>
			<div class="col-12 col-md-4">
				<div class="step-card reveal h-100">
					<p class="step-card__number" aria-hidden="true">2</p>
					<h3 class="h6">Send a request</h3>
					<p class="small text-secondary mb-0">
						Choose the guests and a date on the tour page. The total updates as you
						change the number, and the server checks it again before anything is
						stored.
					</p>
				</div>
			</div>
			<div class="col-12 col-md-4">
				<div class="step-card reveal h-100">
					<p class="step-card__number" aria-hidden="true">3</p>
					<h3 class="h6">Wait for a confirmation</h3>
					<p class="small text-secondary mb-0">
						The request is stored as <strong>pending</strong>. No money moves: an
						administrator confirms or cancels it, and you can cancel it yourself
						until then.
					</p>
				</div>
			</div>
		</div>
	</div>
</section>

<section class="py-4" aria-labelledby="divisions-heading">
	<div class="container">
		<h2 id="divisions-heading" class="h4 mb-3">Eight divisions</h2>
		<div class="row g-3">
			<?php foreach ( $divisions as $division ) : ?>
				<div class="col-6 col-md-4 col-lg-3">
					<a class="division-tile d-block p-0 rounded-3 overflow-hidden text-decoration-none h-100"
						href="<?php echo e( url( '/tours.php?division=' . rawurlencode( $division['slug'] ) ) ); ?>">
						<img src="<?php echo e( asset( 'img/div/' . $division['slug'] . '.svg' ) ); ?>" alt=""
							width="800" height="460" loading="lazy" class="division-tile__image">
						<span class="division-tile__body d-block p-3">
							<span class="d-block fw-semibold"><?php echo e( $division['name'] ); ?></span>
							<span class="small text-secondary"><?php echo e( plural( $division['count'], 'tour' ) ); ?></span>
						</span>
					</a>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<section class="py-5 cta-band">
	<div class="container text-center">
		<h2 class="h4 mb-2">Ready to look at dates?</h2>
		<p class="text-secondary mb-3">No payment, no card form, no email. Just a request an administrator can see.</p>
		<a class="btn btn-primary btn-lg" href="<?php echo e( url( '/tours.php' ) ); ?>">Browse all tours</a>
	</div>
</section>
