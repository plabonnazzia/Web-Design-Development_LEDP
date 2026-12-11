<?php
/**
 * Meta boxes — day 47.
 *
 * The full save checklist, applied to every box:
 *   1. nonce printed in the box, verified on save
 *   2. current_user_can( 'edit_post', $post_id )
 *   3. skip autosave and bulk edit
 *   4. sanitise every value by type (absint / allow-list / sanitize_text_field)
 *   5. update_post_meta() only with the sanitised value
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Allowed values for the course mode select (single source of truth). */
const SHIKKHA_COURSE_MODES = array( 'offline', 'online', 'hybrid' );

/**
 * Register the three meta boxes.
 */
function shikkha_add_meta_boxes(): void {
	add_meta_box(
		'shikkha_course_details',
		__( 'Course details (demo)', 'shikkha' ),
		'shikkha_render_course_box',
		'shikkha_course',
		'side',
		'high'
	);

	add_meta_box(
		'shikkha_teacher_details',
		__( 'Teacher details (demo)', 'shikkha' ),
		'shikkha_render_teacher_box',
		'shikkha_teacher',
		'side',
		'default'
	);

	add_meta_box(
		'shikkha_notice_details',
		__( 'Notice settings (demo)', 'shikkha' ),
		'shikkha_render_notice_box',
		'shikkha_notice',
		'side',
		'high'
	);
}
add_action( 'add_meta_boxes', 'shikkha_add_meta_boxes' );

/**
 * Course box: fee, duration, mode.
 *
 * @param WP_Post $post Current post.
 */
function shikkha_render_course_box( WP_Post $post ): void {
	wp_nonce_field( 'shikkha_save_course', 'shikkha_course_nonce' );

	$fee      = (string) get_post_meta( $post->ID, '_shikkha_fee', true );
	$duration = (string) get_post_meta( $post->ID, '_shikkha_duration', true );
	$mode     = (string) get_post_meta( $post->ID, '_shikkha_mode', true );
	?>
	<p>
		<label for="shikkha_fee"><strong><?php esc_html_e( 'Fee (BDT, demo)', 'shikkha' ); ?></strong></label><br>
		<input type="number" id="shikkha_fee" name="shikkha_fee" min="0" step="1"
		       value="<?php echo esc_attr( $fee ); ?>" class="widefat">
	</p>
	<p>
		<label for="shikkha_duration"><strong><?php esc_html_e( 'Duration (days)', 'shikkha' ); ?></strong></label><br>
		<input type="number" id="shikkha_duration" name="shikkha_duration" min="1" max="365"
		       value="<?php echo esc_attr( $duration ); ?>" class="widefat">
	</p>
	<p>
		<label for="shikkha_mode"><strong><?php esc_html_e( 'Mode', 'shikkha' ); ?></strong></label><br>
		<select id="shikkha_mode" name="shikkha_mode" class="widefat">
			<?php foreach ( SHIKKHA_COURSE_MODES as $option ) : ?>
				<option value="<?php echo esc_attr( $option ); ?>" <?php selected( $mode, $option ); ?>>
					<?php echo esc_html( ucfirst( $option ) ); ?>
				</option>
			<?php endforeach; ?>
		</select>
	</p>
	<?php
}

/**
 * Teacher box: designation + sort order.
 *
 * @param WP_Post $post Current post.
 */
function shikkha_render_teacher_box( WP_Post $post ): void {
	wp_nonce_field( 'shikkha_save_teacher', 'shikkha_teacher_nonce' );

	$designation = (string) get_post_meta( $post->ID, '_shikkha_designation', true );
	$sort_order  = (string) get_post_meta( $post->ID, '_shikkha_sort_order', true );
	?>
	<p>
		<label for="shikkha_designation"><strong><?php esc_html_e( 'Designation', 'shikkha' ); ?></strong></label><br>
		<input type="text" id="shikkha_designation" name="shikkha_designation"
		       value="<?php echo esc_attr( $designation ); ?>" class="widefat"
		       placeholder="<?php esc_attr_e( 'e.g. Instructor, Web Technologies', 'shikkha' ); ?>">
	</p>
	<p>
		<label for="shikkha_sort_order"><strong><?php esc_html_e( 'Sort order', 'shikkha' ); ?></strong></label><br>
		<input type="number" id="shikkha_sort_order" name="shikkha_sort_order" min="0" max="999"
		       value="<?php echo esc_attr( '' !== $sort_order ? $sort_order : '0' ); ?>" class="widefat">
		<span class="description"><?php esc_html_e( 'Lower numbers appear first.', 'shikkha' ); ?></span>
	</p>
	<?php
}

/**
 * Notice box: pinned + optional display date override.
 *
 * @param WP_Post $post Current post.
 */
function shikkha_render_notice_box( WP_Post $post ): void {
	wp_nonce_field( 'shikkha_save_notice', 'shikkha_notice_nonce' );

	$pinned = (bool) get_post_meta( $post->ID, '_shikkha_pinned', true );
	$date   = (string) get_post_meta( $post->ID, '_shikkha_notice_date', true );
	?>
	<p>
		<label>
			<input type="checkbox" name="shikkha_pinned" value="1" <?php checked( $pinned ); ?>>
			<?php esc_html_e( 'Pin to the top of the notice board', 'shikkha' ); ?>
		</label>
	</p>
	<p>
		<label for="shikkha_notice_date"><strong><?php esc_html_e( 'Notice date', 'shikkha' ); ?></strong></label><br>
		<input type="date" id="shikkha_notice_date" name="shikkha_notice_date"
		       value="<?php echo esc_attr( $date ); ?>" class="widefat">
		<span class="description">
			<?php esc_html_e( 'Leave empty to use the publish date. The 7-day "NEW" badge reads this value.', 'shikkha' ); ?>
		</span>
	</p>
	<?php
}

/* =====================================================================
 * SAVE
 * ===================================================================== */

/**
 * Save the course box.
 *
 * @param int $post_id Post being saved.
 */
function shikkha_save_course_meta( int $post_id ): void {
	if ( ! isset( $_POST['shikkha_course_nonce'] )
		|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['shikkha_course_nonce'] ) ), 'shikkha_save_course' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	$fee = isset( $_POST['shikkha_fee'] ) ? absint( wp_unslash( $_POST['shikkha_fee'] ) ) : 0;
	update_post_meta( $post_id, '_shikkha_fee', $fee );

	$duration = isset( $_POST['shikkha_duration'] ) ? absint( wp_unslash( $_POST['shikkha_duration'] ) ) : 0;
	$duration = min( 365, max( 1, $duration ) ); // clamp instead of storing nonsense
	update_post_meta( $post_id, '_shikkha_duration', $duration );

	$mode = isset( $_POST['shikkha_mode'] ) ? sanitize_key( wp_unslash( $_POST['shikkha_mode'] ) ) : 'offline';
	if ( in_array( $mode, SHIKKHA_COURSE_MODES, true ) ) {
		update_post_meta( $post_id, '_shikkha_mode', $mode );
	}
}
add_action( 'save_post_shikkha_course', 'shikkha_save_course_meta' );

/**
 * Save the teacher box.
 *
 * @param int $post_id Post being saved.
 */
function shikkha_save_teacher_meta( int $post_id ): void {
	if ( ! isset( $_POST['shikkha_teacher_nonce'] )
		|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['shikkha_teacher_nonce'] ) ), 'shikkha_save_teacher' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	$designation = isset( $_POST['shikkha_designation'] )
		? sanitize_text_field( wp_unslash( $_POST['shikkha_designation'] ) )
		: '';
	update_post_meta( $post_id, '_shikkha_designation', $designation );

	$sort_order = isset( $_POST['shikkha_sort_order'] ) ? absint( wp_unslash( $_POST['shikkha_sort_order'] ) ) : 0;
	update_post_meta( $post_id, '_shikkha_sort_order', min( 999, $sort_order ) );
}
add_action( 'save_post_shikkha_teacher', 'shikkha_save_teacher_meta' );

/**
 * Save the notice box.
 *
 * @param int $post_id Post being saved.
 */
function shikkha_save_notice_meta( int $post_id ): void {
	if ( ! isset( $_POST['shikkha_notice_nonce'] )
		|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['shikkha_notice_nonce'] ) ), 'shikkha_save_notice' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	$pinned = isset( $_POST['shikkha_pinned'] ) && '1' === $_POST['shikkha_pinned'] ? 1 : 0;
	update_post_meta( $post_id, '_shikkha_pinned', $pinned );

	$date = isset( $_POST['shikkha_notice_date'] )
		? sanitize_text_field( wp_unslash( $_POST['shikkha_notice_date'] ) )
		: '';

	// Accept only a real YYYY-MM-DD date; otherwise store nothing (publish date wins)
	if ( '' !== $date && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) && strtotime( $date ) !== false ) {
		update_post_meta( $post_id, '_shikkha_notice_date', $date );
	} else {
		delete_post_meta( $post_id, '_shikkha_notice_date' );
	}
}
add_action( 'save_post_shikkha_notice', 'shikkha_save_notice_meta' );

/* =====================================================================
 * Admin list columns — make the meta useful in the dashboard
 * ===================================================================== */

/**
 * Add columns to the course list table.
 *
 * @param array $columns Existing columns.
 * @return array
 */
function shikkha_course_columns( array $columns ): array {
	$new = array();

	foreach ( $columns as $key => $label ) {
		$new[ $key ] = $label;
		if ( 'title' === $key ) {
			$new['shikkha_fee']      = esc_html__( 'Fee (demo)', 'shikkha' );
			$new['shikkha_duration'] = esc_html__( 'Days', 'shikkha' );
			$new['shikkha_mode']     = esc_html__( 'Mode', 'shikkha' );
		}
	}

	return $new;
}
add_filter( 'manage_shikkha_course_posts_columns', 'shikkha_course_columns' );

/**
 * Fill those columns.
 *
 * @param string $column  Column key.
 * @param int    $post_id Post id.
 */
function shikkha_course_column_content( string $column, int $post_id ): void {
	switch ( $column ) {
		case 'shikkha_fee':
			echo esc_html( (string) get_post_meta( $post_id, '_shikkha_fee', true ) );
			break;
		case 'shikkha_duration':
			echo esc_html( (string) get_post_meta( $post_id, '_shikkha_duration', true ) );
			break;
		case 'shikkha_mode':
			echo esc_html( ucfirst( (string) get_post_meta( $post_id, '_shikkha_mode', true ) ) );
			break;
	}
}
add_action( 'manage_shikkha_course_posts_custom_column', 'shikkha_course_column_content', 10, 2 );

/**
 * Make the fee column sortable.
 *
 * @param array $columns Sortable columns.
 * @return array
 */
function shikkha_course_sortable_columns( array $columns ): array {
	$columns['shikkha_fee'] = 'shikkha_fee';
	return $columns;
}
add_filter( 'manage_edit-shikkha_course_sortable_columns', 'shikkha_course_sortable_columns' );
