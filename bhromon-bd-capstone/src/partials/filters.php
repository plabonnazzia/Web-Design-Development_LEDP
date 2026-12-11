<?php
/**
 * The filter form. It is a real GET form: with JavaScript off it submits and the
 * server renders the same filtered list. With JavaScript on, app.js takes over,
 * calls api/search.php, and never reloads the page.
 *
 * @var array<string,mixed> $filters
 * @var list<array{slug:string,name:string,count:int}> $divisions
 * @var array{min:int,max:int} $price_range
 */

declare( strict_types=1 );

$currentDivision = (string) ( $filters['division'] ?? '' );
$currentDuration = (string) ( $filters['duration'] ?? '' );
$currentSort     = (string) ( $filters['sort'] ?? 'recommended' );
?>
<form class="filters card border-0 shadow-sm p-3 p-md-4 mb-4" id="filters" method="get"
	action="<?php echo e( url( '/tours.php' ) ); ?>" data-filters>
	<div class="row g-3 align-items-end">
		<div class="col-12 col-lg-4">
			<label class="form-label" for="q">Search tours</label>
			<div class="input-group">
				<span class="input-group-text" aria-hidden="true"><i class="bi bi-search"></i></span>
				<input class="form-control" type="search" id="q" name="q" value="<?php echo e( $filters['q'] ?? '' ); ?>"
					placeholder="Sundarbans, tea garden, lake…" autocomplete="off" data-filter-input>
			</div>
		</div>

		<div class="col-6 col-lg-2">
			<label class="form-label" for="division">Division</label>
			<select class="form-select" id="division" name="division" data-filter-input>
				<option value="">All divisions</option>
				<?php foreach ( $divisions as $division ) : ?>
					<option value="<?php echo e( $division['slug'] ); ?>" <?php echo $currentDivision === $division['slug'] ? 'selected' : ''; ?>>
						<?php echo e( $division['name'] ); ?> (<?php echo e( (string) $division['count'] ); ?>)
					</option>
				<?php endforeach; ?>
			</select>
		</div>

		<div class="col-6 col-lg-2">
			<label class="form-label" for="duration">Duration</label>
			<select class="form-select" id="duration" name="duration" data-filter-input>
				<option value="">Any length</option>
				<?php foreach ( TourRepository::DURATIONS as $key => $meta ) : ?>
					<option value="<?php echo e( $key ); ?>" <?php echo $currentDuration === $key ? 'selected' : ''; ?>>
						<?php echo e( $meta['label'] ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>

		<div class="col-6 col-lg-2">
			<label class="form-label" for="sort">Sort by</label>
			<select class="form-select" id="sort" name="sort" data-filter-input>
				<?php foreach ( TourRepository::SORTS as $key => $label ) : ?>
					<option value="<?php echo e( $key ); ?>" <?php echo $currentSort === $key ? 'selected' : ''; ?>>
						<?php echo e( $label ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>

		<div class="col-6 col-lg-2 d-grid">
			<button class="btn btn-primary" type="submit">
				<i class="bi bi-funnel me-1" aria-hidden="true"></i>Apply
			</button>
		</div>

		<div class="col-12">
			<fieldset class="price-fieldset">
				<legend class="form-label mb-2">
					Price per person
					<span class="text-secondary fw-normal small" data-price-readout>
						<?php echo e( money( (int) ( $filters['min_price'] ?? 0 ) ) ); ?> –
						<?php echo e( (int) ( $filters['max_price'] ?? 0 ) > 0 ? money( (int) $filters['max_price'] ) : money( (int) $price_range['max'] ) ); ?>
					</span>
				</legend>
				<div class="row g-2 align-items-center">
					<div class="col-12 col-md-6">
						<label class="visually-hidden" for="min_price">Minimum price</label>
						<input class="form-range" type="range" id="min_price" name="min_price"
							min="<?php echo e( (string) ( $price_range['min'] ?? 0 ) ); ?>"
							max="<?php echo e( (string) ( $price_range['max'] ?? 20000 ) ); ?>"
							step="500"
							value="<?php echo e( (string) ( (int) ( $filters['min_price'] ?? 0 ) ?: (int) ( $price_range['min'] ?? 0 ) ) ); ?>"
							data-filter-input data-range="min">
					</div>
					<div class="col-12 col-md-6">
						<label class="visually-hidden" for="max_price">Maximum price</label>
						<input class="form-range" type="range" id="max_price" name="max_price"
							min="<?php echo e( (string) ( $price_range['min'] ?? 0 ) ); ?>"
							max="<?php echo e( (string) ( $price_range['max'] ?? 20000 ) ); ?>"
							step="500"
							value="<?php echo e( (string) ( (int) ( $filters['max_price'] ?? 0 ) ?: (int) ( $price_range['max'] ?? 20000 ) ) ); ?>"
							data-filter-input data-range="max">
					</div>
				</div>
			</fieldset>
		</div>
	</div>

	<div class="d-flex align-items-center justify-content-between mt-3">
		<p class="small text-secondary mb-0" data-filter-status>Filters apply as you type.</p>
		<button class="btn btn-link btn-sm p-0" type="button" data-clear-filters>Clear all</button>
	</div>
</form>
