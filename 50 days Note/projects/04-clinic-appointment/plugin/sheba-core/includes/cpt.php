<?php
/**
 * Doctors (a CPT) and departments (a hierarchical taxonomy), with the meta that
 * drives slot generation: working days, chamber hours, slot length, fee.
 *
 * @package ShebaCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const SHEBA_CORE_META_NONCE = 'sheba_core_doctor_meta';

/** Weekday labels, Sunday first (matching PHP's w). */
function sheba_core_weekdays(): array {
	return array(
		0 => __( 'Sunday', 'sheba-core' ),
		1 => __( 'Monday', 'sheba-core' ),
		2 => __( 'Tuesday', 'sheba-core' ),
		3 => __( 'Wednesday', 'sheba-core' ),
		4 => __( 'Thursday', 'sheba-core' ),
		5 => __( 'Friday', 'sheba-core' ),
		6 => __( 'Saturday', 'sheba-core' ),
	);
}

/** Register the doctor CPT. */
function sheba_core_register_doctor_cpt(): void {
	register_post_type(
		'sheba_doctor',
		array(
			'labels'             => array(
				'name'               => _x( 'Doctors', 'post type general name', 'sheba-core' ),
				'singular_name'      => _x( 'Doctor', 'post type singular name', 'sheba-core' ),
				'menu_name'          => _x( 'Clinic', 'admin menu', 'sheba-core' ),
				'add_new'            => __( 'Add doctor', 'sheba-core' ),
				'add_new_item'       => __( 'Add new doctor', 'sheba-core' ),
				'edit_item'          => __( 'Edit doctor', 'sheba-core' ),
				'new_item'           => __( 'New doctor', 'sheba-core' ),
				'view_item'          => __( 'View doctor', 'sheba-core' ),
				'search_items'       => __( 'Search doctors', 'sheba-core' ),
				'not_found'          => __( 'No doctors yet.', 'sheba-core' ),
				'not_found_in_trash' => __( 'No doctors in the bin.', 'sheba-core' ),
				'all_items'          => __( 'All doctors', 'sheba-core' ),
				'archives'           => __( 'Our doctors', 'sheba-core' ),
				'featured_image'     => __( 'Doctor photo', 'sheba-core' ),
			),
			'public'             => true,
			'has_archive'        => 'doctors',
			'rewrite'            => array(
				'slug'       => 'doctors',
				'with_front' => false,
			),
			'menu_icon'          => 'dashicons-heart',
			'menu_position'      => 22,
			'supports'           => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'page-attributes' ),
			'taxonomies'         => array( 'sheba_department' ),
			'show_in_rest'       => true,
			'rest_base'          => 'doctors',
			'publicly_queryable' => true,
		)
	);
}
add_action( 'init', 'sheba_core_register_doctor_cpt' );

/** Register the department taxonomy. */
function sheba_core_register_taxonomies(): void {
	register_taxonomy(
		'sheba_department',
		array( 'sheba_doctor' ),
		array(
			'labels'            => array(
				'name'          => _x( 'Departments', 'taxonomy general name', 'sheba-core' ),
				'singular_name' => _x( 'Department', 'taxonomy singular name', 'sheba-core' ),
				'search_items'  => __( 'Search departments', 'sheba-core' ),
				'all_items'     => __( 'All departments', 'sheba-core' ),
				'parent_item'   => __( 'Parent department', 'sheba-core' ),
				'edit_item'     => __( 'Edit department', 'sheba-core' ),
				'update_item'   => __( 'Update department', 'sheba-core' ),
				'add_new_item'  => __( 'Add department', 'sheba-core' ),
				'new_item_name' => __( 'New department name', 'sheba-core' ),
				'menu_name'     => __( 'Departments', 'sheba-core' ),
				'not_found'     => __( 'No departments yet.', 'sheba-core' ),
			),
			'public'            => true,
			'hierarchical'      => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array(
				'slug'         => 'department',
				'with_front'   => false,
				'hierarchical' => false,
			),
		)
	);
}
add_action( 'init', 'sheba_core_register_taxonomies', 9 );

/** The meta box: who the doctor is and when they sit. */
function sheba_core_add_meta_box(): void {
	add_meta_box(
		'sheba_doctor_details',
		__( 'Chamber details', 'sheba-core' ),
		'sheba_core_render_meta_box',
		'sheba_doctor',
		'side',
		'high'
	);
}
add_action( 'add_meta_boxes', 'sheba_core_add_meta_box' );

/** Render it. */
function sheba_core_render_meta_box( WP_Post $post ): void {
	wp_nonce_field( SHEBA_CORE_META_NONCE, SHEBA_CORE_META_NONCE . '_nonce' );

	$designation = (string) get_post_meta( $post->ID, '_sheba_designation', true );
	$fee         = (string) get_post_meta( $post->ID, '_sheba_fee', true );
	$days        = sheba_core_doctor_days( $post->ID );
	$hours       = sheba_core_doctor_hours( $post->ID );
	?>
	<p>
		<label for="sheba_designation"><strong><?php esc_html_e( 'Designation', 'sheba-core' ); ?></strong></label><br>
		<input type="text" id="sheba_designation" name="sheba_designation" class="widefat" maxlength="120"
			value="<?php echo esc_attr( $designation ); ?>"
			placeholder="<?php esc_attr_e( 'Consultant, Internal Medicine', 'sheba-core' ); ?>">
	</p>

	<p>
		<label for="sheba_fee"><strong><?php esc_html_e( 'Consultation fee (BDT)', 'sheba-core' ); ?></strong></label><br>
		<input type="number" id="sheba_fee" name="sheba_fee" class="widefat" min="0" step="50"
			value="<?php echo esc_attr( $fee ); ?>" inputmode="numeric">
	</p>

	<fieldset>
		<legend><strong><?php esc_html_e( 'Clinic days', 'sheba-core' ); ?></strong></legend>
		<?php foreach ( sheba_core_weekdays() as $index => $label ) : ?>
			<p style="margin:2px 0">
				<input type="checkbox" id="sheba_day_<?php echo esc_attr( (string) $index ); ?>"
					name="sheba_days[]" value="<?php echo esc_attr( (string) $index ); ?>"
					<?php checked( in_array( $index, $days, true ) ); ?>>
				<label for="sheba_day_<?php echo esc_attr( (string) $index ); ?>"><?php echo esc_html( $label ); ?></label>
			</p>
		<?php endforeach; ?>
	</fieldset>

	<p>
		<label for="sheba_start"><strong><?php esc_html_e( 'Chamber starts', 'sheba-core' ); ?></strong></label><br>
		<input type="time" id="sheba_start" name="sheba_start" value="<?php echo esc_attr( $hours['start'] ); ?>">
	</p>

	<p>
		<label for="sheba_end"><strong><?php esc_html_e( 'Chamber ends', 'sheba-core' ); ?></strong></label><br>
		<input type="time" id="sheba_end" name="sheba_end" value="<?php echo esc_attr( $hours['end'] ); ?>">
	</p>

	<p>
		<label for="sheba_slot_minutes"><strong><?php esc_html_e( 'Minutes per patient', 'sheba-core' ); ?></strong></label><br>
		<select id="sheba_slot_minutes" name="sheba_slot_minutes" class="widefat">
			<?php foreach ( array( 10, 15, 20, 30, 45 ) as $minutes ) : ?>
				<option value="<?php echo esc_attr( (string) $minutes ); ?>" <?php selected( $hours['step'], $minutes ); ?>>
					<?php echo esc_html( (string) $minutes ); ?>
				</option>
			<?php endforeach; ?>
		</select>
	</p>

	<p class="description">
		<?php esc_html_e( 'Changing these values changes the slots offered on the booking form immediately. Existing appointments are not moved.', 'sheba-core' ); ?>
	</p>
	<?php
}

/** Save the meta. */
function sheba_core_save_meta( int $post_id ): void {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	$nonce = isset( $_POST[ SHEBA_CORE_META_NONCE . '_nonce' ] )
		? sanitize_text_field( wp_unslash( $_POST[ SHEBA_CORE_META_NONCE . '_nonce' ] ) )
		: '';

	if ( ! $nonce || ! wp_verify_nonce( $nonce, SHEBA_CORE_META_NONCE ) ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	// Designation and fee.
	$designation = isset( $_POST['sheba_designation'] ) ? sanitize_text_field( wp_unslash( $_POST['sheba_designation'] ) ) : '';

	if ( '' !== $designation ) {
		update_post_meta( $post_id, '_sheba_designation', mb_substr( $designation, 0, 120 ) );
	} else {
		delete_post_meta( $post_id, '_sheba_designation' );
	}

	$fee = isset( $_POST['sheba_fee'] ) ? absint( wp_unslash( $_POST['sheba_fee'] ) ) : 0;

	if ( $fee > 0 ) {
		update_post_meta( $post_id, '_sheba_fee', $fee );
	} else {
		delete_post_meta( $post_id, '_sheba_fee' );
	}

	// Days: an unchecked box means "not that day", so an empty list is stored
	// as empty rather than silently falling back to the default week.
	$days = isset( $_POST['sheba_days'] ) ? (array) wp_unslash( $_POST['sheba_days'] ) : array();
	$days = array_values(
		array_unique(
			array_filter(
				array_map( 'intval', $days ),
				static fn( $d ) => $d >= 0 && $d <= 6
			)
		)
	);
	sort( $days );
	update_post_meta( $post_id, '_sheba_days', implode( ',', $days ) );

	// Chamber hours: only accept a real HH:MM, and only if start < end.
	$valid = static fn( $v ): bool => is_string( $v ) && (bool) preg_match( '/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $v );
	$start = isset( $_POST['sheba_start'] ) ? sanitize_text_field( wp_unslash( $_POST['sheba_start'] ) ) : '';
	$end   = isset( $_POST['sheba_end'] ) ? sanitize_text_field( wp_unslash( $_POST['sheba_end'] ) ) : '';

	if ( $valid( $start ) && $valid( $end ) && sheba_core_to_minutes( $start ) < sheba_core_to_minutes( $end ) ) {
		update_post_meta( $post_id, '_sheba_start', $start );
		update_post_meta( $post_id, '_sheba_end', $end );
	} else {
		update_post_meta( $post_id, '_sheba_start', '09:00' );
		update_post_meta( $post_id, '_sheba_end', '13:00' );
	}

	$step = isset( $_POST['sheba_slot_minutes'] ) ? absint( wp_unslash( $_POST['sheba_slot_minutes'] ) ) : 15;
	update_post_meta( $post_id, '_sheba_slot_minutes', in_array( $step, array( 10, 15, 20, 30, 45 ), true ) ? $step : 15 );
}
add_action( 'save_post_sheba_doctor', 'sheba_core_save_meta' );

/** Admin columns: department, fee, days — the three things the desk asks about. */
function sheba_core_doctor_columns( array $columns ): array {
	$new = array();

	foreach ( $columns as $key => $label ) {
		$new[ $key ] = $label;

		if ( 'title' === $key ) {
			$new['sheba_fee']  = __( 'Fee', 'sheba-core' );
			$new['sheba_days'] = __( 'Days', 'sheba-core' );
		}
	}

	return $new;
}
add_filter( 'manage_sheba_doctor_posts_columns', 'sheba_core_doctor_columns' );

/** Fill them. */
function sheba_core_doctor_column_content( string $column, int $post_id ): void {
	if ( 'sheba_fee' === $column ) {
		$fee = (int) get_post_meta( $post_id, '_sheba_fee', true );
		echo $fee > 0 ? esc_html( 'BDT ' . number_format_i18n( $fee ) ) : '—';
	}

	if ( 'sheba_days' === $column ) {
		$labels = sheba_core_weekdays();
		$days   = array_map( static fn( $d ) => mb_substr( $labels[ $d ], 0, 3 ), sheba_core_doctor_days( $post_id ) );
		echo esc_html( implode( ' ', $days ) );
	}
}
add_action( 'manage_sheba_doctor_posts_custom_column', 'sheba_core_doctor_column_content', 10, 2 );

/** Expose the meta to REST/the block editor. */
function sheba_core_register_meta(): void {
	$fields = array(
		'_sheba_designation'  => 'string',
		'_sheba_fee'          => 'integer',
		'_sheba_days'         => 'string',
		'_sheba_start'        => 'string',
		'_sheba_end'          => 'string',
		'_sheba_slot_minutes' => 'integer',
	);

	foreach ( $fields as $key => $type ) {
		register_post_meta(
			'sheba_doctor',
			$key,
			array(
				'type'              => $type,
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'integer' === $type ? 'absint' : 'sanitize_text_field',
				'auth_callback'     => static fn() => current_user_can( 'edit_posts' ),
			)
		);
	}
}
add_action( 'init', 'sheba_core_register_meta' );

/** Seed the six departments a clinic of this kind always has. */
function sheba_core_seed_departments(): void {
	$departments = array(
		'Medicine'     => 'General medicine and long-term conditions.',
		'Cardiology'   => 'Heart and circulation.',
		'Paediatrics'  => 'Children, newborn to sixteen.',
		'Orthopaedics' => 'Bones, joints and injury.',
		'Dermatology'  => 'Skin, hair and nails.',
		'Gynaecology'  => 'Women’s health.',
	);

	foreach ( $departments as $name => $description ) {
		if ( ! term_exists( $name, 'sheba_department' ) ) {
			wp_insert_term( $name, 'sheba_department', array( 'description' => $description ) );
		}
	}
}
add_action( 'sheba_core_after_activation', 'sheba_core_seed_departments' );
