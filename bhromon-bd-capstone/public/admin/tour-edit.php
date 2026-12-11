<?php

/**
 * Create or edit one tour, including its image and gallery.
 *
 * Three POST actions, each with its own CSRF check:
 *
 *   save            create (no id) or update (id), optionally replacing the image
 *   gallery-add     one or more images for the gallery strip on the detail page
 *   gallery-remove  delete one gallery image and its file
 *
 * Validation runs on the server with the same Validator the public forms use.
 * The three image inputs are the only place in the project where a file is read;
 * Upload decides whether it is an image, and it never looks at the browser's
 * filename.
 */

declare( strict_types=1 );

require dirname( __DIR__, 2 ) . '/src/bootstrap.php';

Auth::requireAdmin();

$id   = (int) ( $_GET['id'] ?? $_POST['id'] ?? 0 );
$tour = $id > 0 ? TourRepository::findById( $id ) : null;

if ( $id > 0 && null === $tour ) {
	flash( 'danger', 'That tour no longer exists.' );
	redirect( '/admin/tours.php' );
}

if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) {
	Csrf::requireOrRedirect( '/admin/tour-edit.php' . ( $id > 0 ? '?id=' . $id : '' ) );

	$action = (string) ( $_POST['action'] ?? 'save' );

	// ------------------------------------------------------------------
	// Gallery: add
	// ------------------------------------------------------------------
	if ( 'gallery-add' === $action ) {
		if ( null === $tour ) {
			flash( 'danger', 'Save the tour before adding gallery images.' );
			redirect( '/admin/tour-edit.php' );
		}

		$files = $_FILES['gallery'] ?? null;
		if ( ! is_array( $files ) || ! isset( $files['name'] ) || ! is_array( $files['name'] ) ) {
			flash( 'warning', 'No images were chosen.' );
			redirect( '/admin/tour-edit.php?id=' . $id );
		}

		$added  = 0;
		$errors = array();
		$count  = count( $files['name'] );

		for ( $i = 0; $i < $count; $i++ ) {
			$one = array(
				'name'     => (string) ( $files['name'][ $i ] ?? '' ),
				'type'     => (string) ( $files['type'][ $i ] ?? '' ),
				'tmp_name' => (string) ( $files['tmp_name'][ $i ] ?? '' ),
				'error'    => (int) ( $files['error'][ $i ] ?? UPLOAD_ERR_NO_FILE ),
				'size'     => (int) ( $files['size'][ $i ] ?? 0 ),
			);

			if ( UPLOAD_ERR_NO_FILE === (int) $one['error'] ) {
				continue;
			}

			$result = Upload::storeForTour( $one );
			if ( ! $result['ok'] ) {
				$errors[] = ( '' !== $one['name'] ? $one['name'] . ': ' : '' ) . $result['error'];
				continue;
			}

			TourRepository::addGalleryImage( $id, $result['path'], (string) $tour['title'] );
			$added++;
		}

		if ( $added > 0 ) {
			flash( 'success', plural( $added, 'gallery image was', 'gallery images were' ) . ' added.' );
		}
		if ( array() !== $errors ) {
			flash( 'danger', implode( ' ', $errors ) );
		}

		redirect( '/admin/tour-edit.php?id=' . $id );
	}

	// ------------------------------------------------------------------
	// Gallery: remove
	// ------------------------------------------------------------------
	if ( 'gallery-remove' === $action ) {
		$imageId = (int) ( $_POST['image_id'] ?? 0 );
		$path    = TourRepository::removeGalleryImage( $imageId, $id );

		if ( null === $path ) {
			flash( 'danger', 'That image was not part of this tour.' );
		} else {
			Upload::remove( $path );
			flash( 'success', 'The gallery image was removed.' );
		}

		redirect( '/admin/tour-edit.php?id=' . $id );
	}

	// ------------------------------------------------------------------
	// Save the tour
	// ------------------------------------------------------------------
	$input     = trimmed( $_POST );
	$validator = Validator::make(
		$input,
		array(
			'title'           => 'required|min:3|max:140|no_html',
			'slug'            => 'max:160|slug',
			'division_id'     => 'required|int',
			'summary'         => 'max:200|no_html',
			'description'     => 'max:5000|no_html',
			'price'           => 'required|int|gte:0|lte:10000000',
			'duration_days'   => 'required|int|between:1,60',
			'duration_nights' => 'int|between:0,59',
			'max_guests'      => 'required|int|between:1,12',
			'image_alt'       => 'max:160|no_html',
			'highlights'      => 'max:2000',
			'itinerary'       => 'max:12000',
			'status'          => 'required|in:draft,published',
		)
	);

	$errors = $validator->errors();
	$values = $validator->validated();

	$divisions = array_map( 'intval', array_column( TourRepository::divisions(), 'id' ) );
	if ( ! in_array( (int) ( $values['division_id'] ?? 0 ), $divisions, true ) ) {
		$errors['division_id'] = 'Choose a division from the list.';
	}

	$nights = (int) ( $values['duration_nights'] ?? 0 );
	if ( $nights >= (int) ( $values['duration_days'] ?? 1 ) ) {
		$errors['duration_nights'] = 'Nights must be fewer than days for a one-way trip; a 3-day tour has at most 2 nights.';
	}

	// A new image is validated before anything is written: a bad file must not
	// half-save the rest of the form.
	$newImage = '';
	$hasFile  = isset( $_FILES['image'] ) && UPLOAD_ERR_NO_FILE !== (int) ( $_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE );
	if ( $hasFile ) {
		$upload = Upload::storeForTour( (array) $_FILES['image'] );
		if ( $upload['ok'] ) {
			$newImage = $upload['path'];
		} else {
			$errors['image'] = $upload['error'];
		}
	}

	if ( array() !== $errors ) {
		flash_errors( $errors, $input );
		flash( 'danger', 'The tour was not saved. Please fix the fields marked below.' );
		redirect( '/admin/tour-edit.php' . ( $id > 0 ? '?id=' . $id : '' ) );
	}

	$slug = (string) ( $values['slug'] ?? '' );
	if ( '' === $slug ) {
		$slug = TourRepository::uniqueSlug( (string) $values['title'], $id );
	}

	$data = array(
		'slug'            => $slug,
		'title'           => (string) $values['title'],
		'division_id'     => (int) $values['division_id'],
		'summary'         => (string) ( $values['summary'] ?? '' ),
		'description'     => (string) ( $values['description'] ?? '' ),
		'price'           => (int) $values['price'],
		'duration_days'   => (int) $values['duration_days'],
		'duration_nights' => $nights,
		'max_guests'      => (int) $values['max_guests'],
		'image'           => '' !== $newImage ? $newImage : (string) ( $tour['image'] ?? '' ),
		'image_alt'       => (string) ( $values['image_alt'] ?? '' ),
		'highlights'      => highlights_to_json( (string) $input['highlights'] ),
		'itinerary'       => itinerary_to_json( (string) $input['itinerary'] ),
		'is_featured'     => isset( $_POST['is_featured'] ) ? 1 : 0,
		// New tours are sample data unless an administrator says otherwise; the
		// public page shows a "sample data" badge whenever this is 1.
		'is_sample'       => isset( $_POST['is_sample'] ) ? 1 : 0,
		'status'          => (string) $values['status'],
	);

	if ( $id > 0 ) {
		$result = TourRepository::update( $id, $data );
	} else {
		$result = TourRepository::create( $data );
	}

	if ( ! $result['ok'] ) {
		// The slug was taken between validation and the write. The uploaded file
		// is removed so a rejected save leaves nothing behind.
		if ( '' !== $newImage ) {
			Upload::remove( $newImage );
		}
		flash_errors( array( 'slug' => $result['error'] ), $input );
		flash( 'danger', $result['error'] );
		redirect( '/admin/tour-edit.php' . ( $id > 0 ? '?id=' . $id : '' ) );
	}

	// The old file is deleted only after the row no longer points at it.
	if ( '' !== $newImage && null !== $tour && (string) $tour['image'] !== $newImage ) {
		Upload::remove( (string) $tour['image'] );
	}

	$savedId = $id > 0 ? $id : (int) $result['id'];
	flash( 'success', '“' . $data['title'] . '” was saved.' . ( 'published' === $data['status'] ? ' It is live.' : ' It is still a draft.' ) );
	redirect( '/admin/tour-edit.php?id=' . $savedId );
}

$errors     = take_errors();
$old        = take_old();
$isNew      = null === $tour;
$gallery    = $isNew ? array() : TourRepository::gallery( (int) $tour['id'] );
$divisions  = TourRepository::divisions();

// What the form should show: the posted values after a failed save, otherwise the
// stored row, otherwise sensible defaults for a new tour.
$form = array(
	'title'           => (string) ( $old['title'] ?? $tour['title'] ?? '' ),
	'slug'            => (string) ( $old['slug'] ?? $tour['slug'] ?? '' ),
	'division_id'     => (int) ( $old['division_id'] ?? $tour['division_id'] ?? ( $divisions[0]['id'] ?? 0 ) ),
	'summary'         => (string) ( $old['summary'] ?? $tour['summary'] ?? '' ),
	'description'     => (string) ( $old['description'] ?? $tour['description'] ?? '' ),
	'price'           => (string) ( $old['price'] ?? $tour['price'] ?? '' ),
	'duration_days'   => (string) ( $old['duration_days'] ?? $tour['duration_days'] ?? 2 ),
	'duration_nights' => (string) ( $old['duration_nights'] ?? $tour['duration_nights'] ?? 1 ),
	'max_guests'      => (string) ( $old['max_guests'] ?? $tour['max_guests'] ?? 12 ),
	'image_alt'       => (string) ( $old['image_alt'] ?? $tour['image_alt'] ?? '' ),
	'highlights'      => (string) ( $old['highlights'] ?? json_to_highlights( (string) ( $tour['highlights'] ?? '' ) ) ),
	'itinerary'       => (string) ( $old['itinerary'] ?? json_to_itinerary( (string) ( $tour['itinerary'] ?? '' ) ) ),
	'status'          => (string) ( $old['status'] ?? $tour['status'] ?? 'draft' ),
);

// After a failed save the posted form is the truth, including an unticked box
// (which is simply absent from $_POST).
$hasOld   = array() !== $old;
$featured = $hasOld ? isset( $old['is_featured'] ) : (int) ( $tour['is_featured'] ?? 0 ) === 1;
$sample   = $hasOld ? isset( $old['is_sample'] ) : (int) ( $tour['is_sample'] ?? 1 ) === 1;

render_admin_page(
	'admin/pages/tour-edit',
	array(
		'tour'      => $tour,
		'is_new'    => $isNew,
		'form'      => $form,
		'errors'    => $errors,
		'gallery'   => $gallery,
		'divisions' => $divisions,
		'featured'  => $featured,
		'sample'    => $sample,
		'max_upload' => Upload::human( (int) ( $config['max_upload'] ?? 1572864 ) ),
	),
	$isNew ? 'New tour' : 'Edit tour'
);
