<?php
/**
 * The tour form, the image and the gallery.
 *
 * @var array<string,mixed>|null $tour
 * @var bool $is_new
 * @var array<string,string> $form
 * @var array<string,string> $errors
 * @var list<array<string,mixed>> $gallery
 * @var list<array<string,mixed>> $divisions
 * @var bool $featured
 * @var bool $sample
 * @var string $max_upload
 */

declare( strict_types=1 );

$action = url( '/admin/tour-edit.php' );
$tourId = $is_new ? 0 : (int) $tour['id'];

/** One field's error message, or nothing. */
$errorFor = static function ( string $field ) use ( $errors ): string {
	return (string) ( $errors[ $field ] ?? '' );
};
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
	<div>
		<h1 class="h3 mb-1"><?php echo $is_new ? 'New tour' : 'Edit tour'; ?></h1>
		<p class="text-secondary mb-0">
			<?php if ( $is_new ) : ?>
				Nothing is saved until you press Save. New tours start as drafts.
			<?php else : ?>
				<a href="<?php echo e( url( '/tour.php?slug=' . rawurlencode( (string) $tour['slug'] ) ) ); ?>" target="_blank" rel="noopener">
					View the public page <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
				</a>
			<?php endif; ?>
		</p>
	</div>
	<a class="btn btn-outline-secondary" href="<?php echo e( url( '/admin/tours.php' ) ); ?>">Back to the list</a>
</div>

<?php if ( array() !== $errors ) : ?>
	<div class="alert alert-danger" role="alert">
		<p class="mb-1 fw-bold">Nothing was saved.</p>
		<ul class="mb-0 small">
			<?php foreach ( $errors as $field => $message ) : ?>
				<li><strong><?php echo e( ucfirst( str_replace( '_', ' ', (string) $field ) ) ); ?>:</strong> <?php echo e( $message ); ?></li>
			<?php endforeach; ?>
		</ul>
	</div>
<?php endif; ?>

<form method="post" action="<?php echo e( $action . ( $is_new ? '' : '?id=' . $tourId ) ); ?>" enctype="multipart/form-data" novalidate>
	<?php echo Csrf::field(); ?>
	<input type="hidden" name="action" value="save">
	<?php if ( ! $is_new ) : ?>
		<input type="hidden" name="id" value="<?php echo e( (string) $tourId ); ?>">
	<?php endif; ?>

	<div class="row g-4">
		<div class="col-12 col-xl-7">
			<div class="card mb-4">
				<div class="card-header"><h2 class="h6 mb-0">The tour</h2></div>
				<div class="card-body">
					<div class="mb-3">
						<label class="form-label" for="title">Title</label>
						<input class="form-control<?php echo '' !== $errorFor( 'title' ) ? ' is-invalid' : ''; ?>"
							type="text" id="title" name="title" maxlength="140" required
							value="<?php echo e( $form['title'] ); ?>">
						<?php if ( '' !== $errorFor( 'title' ) ) : ?>
							<div class="invalid-feedback"><?php echo e( $errorFor( 'title' ) ); ?></div>
						<?php endif; ?>
					</div>

					<div class="mb-3">
						<label class="form-label" for="slug">URL slug</label>
						<input class="form-control<?php echo '' !== $errorFor( 'slug' ) ? ' is-invalid' : ''; ?>"
							type="text" id="slug" name="slug" maxlength="160" pattern="[a-z0-9]+(-[a-z0-9]+)*"
							value="<?php echo e( $form['slug'] ); ?>" aria-describedby="slug-help">
						<div class="form-text" id="slug-help">
							Lowercase letters, numbers and single hyphens. Leave it empty and one is made from the
							title — and made unique if that URL is taken.
						</div>
						<?php if ( '' !== $errorFor( 'slug' ) ) : ?>
							<div class="invalid-feedback"><?php echo e( $errorFor( 'slug' ) ); ?></div>
						<?php endif; ?>
					</div>

					<div class="row g-3">
						<div class="col-sm-6">
							<label class="form-label" for="division_id">Division</label>
							<select class="form-select<?php echo '' !== $errorFor( 'division_id' ) ? ' is-invalid' : ''; ?>"
								id="division_id" name="division_id" required>
								<?php foreach ( $divisions as $division ) : ?>
									<option value="<?php echo e( (string) (int) $division['id'] ); ?>"
										<?php echo (int) $division['id'] === (int) $form['division_id'] ? ' selected' : ''; ?>>
										<?php echo e( (string) $division['name'] ); ?>
									</option>
								<?php endforeach; ?>
							</select>
							<?php if ( '' !== $errorFor( 'division_id' ) ) : ?>
								<div class="invalid-feedback"><?php echo e( $errorFor( 'division_id' ) ); ?></div>
							<?php endif; ?>
						</div>
						<div class="col-sm-6">
							<label class="form-label" for="price">Price per person (BDT)</label>
							<input class="form-control<?php echo '' !== $errorFor( 'price' ) ? ' is-invalid' : ''; ?>"
								type="number" id="price" name="price" min="0" max="10000000" step="1" required
								value="<?php echo e( $form['price'] ); ?>">
							<?php if ( '' !== $errorFor( 'price' ) ) : ?>
								<div class="invalid-feedback"><?php echo e( $errorFor( 'price' ) ); ?></div>
							<?php endif; ?>
						</div>
					</div>

					<div class="row g-3 mt-0">
						<div class="col-sm-4">
							<label class="form-label" for="duration_days">Days</label>
							<input class="form-control<?php echo '' !== $errorFor( 'duration_days' ) ? ' is-invalid' : ''; ?>"
								type="number" id="duration_days" name="duration_days" min="1" max="60" required
								value="<?php echo e( $form['duration_days'] ); ?>">
							<?php if ( '' !== $errorFor( 'duration_days' ) ) : ?>
								<div class="invalid-feedback"><?php echo e( $errorFor( 'duration_days' ) ); ?></div>
							<?php endif; ?>
						</div>
						<div class="col-sm-4">
							<label class="form-label" for="duration_nights">Nights</label>
							<input class="form-control<?php echo '' !== $errorFor( 'duration_nights' ) ? ' is-invalid' : ''; ?>"
								type="number" id="duration_nights" name="duration_nights" min="0" max="59"
								value="<?php echo e( $form['duration_nights'] ); ?>">
							<?php if ( '' !== $errorFor( 'duration_nights' ) ) : ?>
								<div class="invalid-feedback"><?php echo e( $errorFor( 'duration_nights' ) ); ?></div>
							<?php endif; ?>
						</div>
						<div class="col-sm-4">
							<label class="form-label" for="max_guests">Max guests</label>
							<input class="form-control<?php echo '' !== $errorFor( 'max_guests' ) ? ' is-invalid' : ''; ?>"
								type="number" id="max_guests" name="max_guests" min="1" max="12" required
								value="<?php echo e( $form['max_guests'] ); ?>">
							<?php if ( '' !== $errorFor( 'max_guests' ) ) : ?>
								<div class="invalid-feedback"><?php echo e( $errorFor( 'max_guests' ) ); ?></div>
							<?php endif; ?>
						</div>
					</div>

					<div class="mt-3">
						<label class="form-label" for="summary">Summary</label>
						<textarea class="form-control<?php echo '' !== $errorFor( 'summary' ) ? ' is-invalid' : ''; ?>"
							id="summary" name="summary" rows="2" maxlength="200"><?php echo e( $form['summary'] ); ?></textarea>
						<div class="form-text">One sentence. Shown on the card and in search results.</div>
						<?php if ( '' !== $errorFor( 'summary' ) ) : ?>
							<div class="invalid-feedback"><?php echo e( $errorFor( 'summary' ) ); ?></div>
						<?php endif; ?>
					</div>

					<div class="mt-3">
						<label class="form-label" for="description">Description</label>
						<textarea class="form-control<?php echo '' !== $errorFor( 'description' ) ? ' is-invalid' : ''; ?>"
							id="description" name="description" rows="6"><?php echo e( $form['description'] ); ?></textarea>
						<?php if ( '' !== $errorFor( 'description' ) ) : ?>
							<div class="invalid-feedback"><?php echo e( $errorFor( 'description' ) ); ?></div>
						<?php endif; ?>
					</div>

					<div class="mt-3">
						<label class="form-label" for="highlights">Highlights</label>
						<textarea class="form-control" id="highlights" name="highlights" rows="4"
							aria-describedby="highlights-help"><?php echo e( $form['highlights'] ); ?></textarea>
						<div class="form-text" id="highlights-help">One per line, up to 20.</div>
					</div>

					<div class="mt-3">
						<label class="form-label" for="itinerary">Itinerary</label>
						<textarea class="form-control" id="itinerary" name="itinerary" rows="6"
							aria-describedby="itinerary-help"><?php echo e( $form['itinerary'] ); ?></textarea>
						<div class="form-text" id="itinerary-help">
							One stop per line: <code>Day 1 | Title | What happens</code>. The day number and the
							third part are optional.
						</div>
					</div>
				</div>
			</div>

			<div class="card">
				<div class="card-header"><h2 class="h6 mb-0">Publishing</h2></div>
				<div class="card-body">
					<div class="mb-3">
						<label class="form-label" for="status">Status</label>
						<select class="form-select" id="status" name="status">
							<option value="draft"<?php echo 'draft' === $form['status'] ? ' selected' : ''; ?>>Draft — not visible to visitors</option>
							<option value="published"<?php echo 'published' === $form['status'] ? ' selected' : ''; ?>>Published — live on the site</option>
						</select>
					</div>

					<div class="form-check mb-2">
						<input class="form-check-input" type="checkbox" id="is_featured" name="is_featured" value="1"
							<?php echo $featured ? ' checked' : ''; ?>>
						<label class="form-check-label" for="is_featured">Feature on the home page</label>
					</div>

					<div class="form-check">
						<input class="form-check-input" type="checkbox" id="is_sample" name="is_sample" value="1"
							<?php echo $sample ? ' checked' : ''; ?>>
						<label class="form-check-label" for="is_sample">
							Mark as sample data
							<span class="badge text-bg-warning text-dark sample-flag">sample</span>
						</label>
						<div class="form-text">
							Leave this ticked unless the tour is real. Every card and page shows a badge when it is
							on, so nobody mistakes an invented tour for a product.
						</div>
					</div>
				</div>
			</div>
		</div>

		<div class="col-12 col-xl-5">
			<div class="card mb-4">
				<div class="card-header"><h2 class="h6 mb-0">Main image</h2></div>
				<div class="card-body">
					<?php if ( ! $is_new && '' !== (string) $tour['image'] ) : ?>
						<?php if ( '' !== $errorFor( 'image' ) ) : ?>
							<div class="alert alert-danger small" role="alert"><?php echo e( $errorFor( 'image' ) ); ?></div>
						<?php endif; ?>
						<img class="img-fluid rounded-3 mb-3" src="<?php echo e( image_url( (string) $tour['image'] ) ); ?>"
							alt="<?php echo e( (string) $tour['image_alt'] ); ?>" width="800" height="450">
					<?php endif; ?>

					<label class="form-label" for="image"><?php echo $is_new ? 'Image' : 'Replace the image'; ?></label>
					<input class="form-control<?php echo '' !== $errorFor( 'image' ) ? ' is-invalid' : ''; ?>"
						type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp"
						aria-describedby="image-help">
					<div class="form-text" id="image-help">
						JPEG, PNG or WebP, up to <?php echo e( $max_upload ); ?>. The type is checked by reading the
						file, not by its name.
					</div>

					<div class="mt-3">
						<label class="form-label" for="image_alt">Alternative text</label>
						<input class="form-control" type="text" id="image_alt" name="image_alt" maxlength="160"
							value="<?php echo e( $form['image_alt'] ); ?>">
						<div class="form-text">Describe the picture for somebody who cannot see it.</div>
					</div>
				</div>
			</div>

			<?php if ( ! $is_new ) : ?>
				<div class="card">
					<div class="card-header"><h2 class="h6 mb-0">Gallery</h2></div>
					<div class="card-body">
						<?php if ( array() === $gallery ) : ?>
							<p class="text-secondary small">No gallery images. The main image is used on its own.</p>
						<?php else : ?>
							<div class="row g-2">
								<?php foreach ( $gallery as $image ) : ?>
									<div class="col-6">
										<div class="border rounded-3 p-2 h-100">
											<img class="img-fluid rounded-2 mb-2" src="<?php echo e( image_url( (string) $image['path'] ) ); ?>"
												alt="<?php echo e( (string) $image['alt'] ); ?>" width="400" height="225">
											<form method="post" action="<?php echo e( url( '/admin/tour-edit.php?id=' . $tourId ) ); ?>">
												<?php echo Csrf::field(); ?>
												<input type="hidden" name="action" value="gallery-remove">
												<input type="hidden" name="id" value="<?php echo e( (string) $tourId ); ?>">
												<input type="hidden" name="image_id" value="<?php echo e( (string) (int) $image['id'] ); ?>">
												<button class="btn btn-sm btn-outline-danger w-100" type="submit">Remove</button>
											</form>
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<div class="d-flex gap-2 mt-4">
		<button class="btn btn-primary btn-lg" type="submit">Save tour</button>
		<a class="btn btn-link" href="<?php echo e( url( '/admin/tours.php' ) ); ?>">Cancel</a>
	</div>
</form>

<?php if ( ! $is_new ) : ?>
	<div class="card mt-4">
		<div class="card-header"><h2 class="h6 mb-0">Add gallery images</h2></div>
		<div class="card-body">
			<form method="post" action="<?php echo e( url( '/admin/tour-edit.php?id=' . $tourId ) ); ?>" enctype="multipart/form-data">
				<?php echo Csrf::field(); ?>
				<input type="hidden" name="action" value="gallery-add">
				<input type="hidden" name="id" value="<?php echo e( (string) $tourId ); ?>">
				<label class="form-label" for="gallery">Images</label>
				<input class="form-control" type="file" id="gallery" name="gallery[]" multiple
					accept="image/jpeg,image/png,image/webp" aria-describedby="gallery-help">
				<div class="form-text" id="gallery-help">
					Choose one or more. Each is validated on its own; a bad file is reported and the rest are kept.
				</div>
				<button class="btn btn-outline-primary mt-3" type="submit">Upload</button>
			</form>
		</div>
	</div>
<?php endif; ?>
