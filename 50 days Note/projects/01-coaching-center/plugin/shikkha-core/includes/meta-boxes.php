<?php
/**
 * Meta boxes for courses, teachers and notices.
 *
 * Every save path: nonce → capability → autosave guard → sanitise by type.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Allowed course modes (single source of truth for UI + validation). */
const SHIKKHA_CORE_MODES = array( 'offline', 'online', 'hybrid' );

/**
 * Register the boxes.
 */
function shikkha_core_add_meta_boxes(): void {
	add_meta_box(
		'shikkha_course_details',
		__( 'Course details', 'shikkha-core' ),
		'shikkha_core_render_course_box',
		'shikkha_course',
		'side',
		'high'
	);

	add_meta_box(
		'shikkha_teacher_details',
		__( 'Teacher details', 'shikkha-core' ),
		'shikkha_core_render_teacher_box',
		'shikkha_teacher',
		'side',
		'default'
	);

	add_meta_box(
		'shikkha_notice_details',
		__( 'Notice settings', 'shikkha-core' ),
		'shikkha_core_render_notice_box',
		'shikkha_notice',
		'side',
		'high'
	);
}
add_action( 'add_meta_boxes', 'shikkha_core_add_meta_boxes' );

/**
 * Course box: fee, duration, mode.
 *
 * @param WP_Post $post Current post.
 */
function shikkha_core_render_course_box( WP_Post $post ): void {
	wp_nonce_field( 'shikkha_core_course', 'shikkha_core_course_nonce' );

	$fee      = (string) get_post_meta( $post->ID, '_shikkha_fee', true );
	$duration = (string) get_post_meta( $post->ID, '_shikkha_duration', true );
	$mode     = (string) get_post_meta( $post->ID, '_shikkha_mode', true );
	?>
	<p>
		<label for="shikkha_fee"><strong><?php esc_html_e( 'Fee (BDT, demo)', 'shikkha-core' ); ?></strong></label><br>
		<input type="number" id="shikkha_fee" name="shikkha_fee" min="0" step="1"
				value="<?php echo esc_attr( $fee ); ?>" class="widefat">
	</p>
	<p>
		<label for="shikkha_duration"><strong><?php esc_html_e( 'Duration (days)', 'shikkha-core' ); ?></strong></label><br>
		<input type="number" id="shikkha_duration" name="shikkha_duration" min="1" max="365"
				value="<?php echo esc_attr( $duration ); ?>" class="widefat">
	</p>
	<p>
		<label for="shikkha_mode"><strong><?php esc_html_e( 'Mode', 'shikkha-core' ); ?></strong></label><br>
		<select id="shikkha_mode" name="shikkha_mode" class="widefat">
			<?php foreach ( SHIKKHA_CORE_MODES as $option ) : ?>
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
function shikkha_core_render_teacher_box( WP_Post $post ): void {
	wp_nonce_field( 'shikkha_core_teacher', 'shikkha_core_teacher_nonce' );

	$designation = (string) get_post_meta( $post->ID, '_shikkha_designation', true );
	$sort_order  = (string) get_post_meta( $post->ID, '_shikkha_sort_order', true );
	?>
	<p>
		<label for="shikkha_designation"><strong><?php esc_html_e( 'Designation', 'shikkha-core' ); ?></strong></label><br>
		<input type="text" id="shikkha_designation" name="shikkha_designation" class="widefat"
				value="<?php echo esc_attr( $designation ); ?>"
				placeholder="<?php esc_attr_e( 'e.g. Instructor, Web Technologies', 'shikkha-core' ); ?>">
	</p>
	<p>
		<label for="shikkha_sort_order"><strong><?php esc_html_e( 'Sort order', 'shikkha-core' ); ?></strong></label><br>
		<input type="number" id="shikkha_sort_order" name="shikkha_sort_order" min="0" max="999"
				value="<?php echo esc_attr( '' !== $sort_order ? $sort_order : '0' ); ?>" class="widefat">
		<span class="description"><?php esc_html_e( 'Lower numbers appear first.', 'shikkha-core' ); ?></span>
	</p>
	<?php
}

/**
 * Notice box: pinned toggle + display date.
 *
 * @param WP_Post $post Current post.
 */
function shikkha_core_render_notice_box( WP_Post $post ): void {
	wp_nonce_field( 'shikkha_core_notice', 'shikkha_core_notice_nonce' );

	$pinned = (bool) get_post_meta( $post->ID, '_shikkha_pinned', true );
	$date   = (string) get_post_meta( $post->ID, '_shikkha_notice_date', true );
	?>
	<p>
		<label>
			<input type="checkbox" name="shikkha_pinned" value="1" <?php checked( $pinned ); ?>>
			<?php esc_html_e( 'Pin to the top of the notice board', 'shikkha-core' ); ?>
		</label>
	</p>
	<p>
		<label for="shikkha_notice_date"><strong><?php esc_html_e( 'Notice date', 'shikkha-core' ); ?></strong></label><br>
		<input type="date" id="shikkha_notice_date" name="shikkha_notice_date" class="widefat"
				value="<?php echo esc_attr( $date ); ?>">
		<span class="description">
			<?php esc_html_e( 'Empty = use the publish date. The 7-day "NEW" badge reads this.', 'shikkha-core' ); ?>
		</span>
	</p>
	<?php
}

/* =====================================================================
 * SAVE HANDLERS
 * ===================================================================== */

/**
 * Save course meta.
 *
 * @param int $post_id Post id.
 */
function shikkha_core_save_course( int $post_id ): void {
	if ( ! isset( $_POST['shikkha_core_course_nonce'] )
		|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['shikkha_core_course_nonce'] ) ), 'shikkha_core_course' ) ) {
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
	update_post_meta( $post_id, '_shikkha_duration', min( 365, max( 1, $duration ) ) );

	$mode = isset( $_POST['shikkha_mode'] ) ? sanitize_key( wp_unslash( $_POST['shikkha_mode'] ) ) : 'offline';
	if ( in_array( $mode, SHIKKHA_CORE_MODES, true ) ) {
		update_post_meta( $post_id, '_shikkha_mode', $mode );
	}
}
add_action( 'save_post_shikkha_course', 'shikkha_core_save_course' );

/**
 * Save teacher meta.
 *
 * @param int $post_id Post id.
 */
function shikkha_core_save_teacher( int $post_id ): void {
	if ( ! isset( $_POST['shikkha_core_teacher_nonce'] )
		|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['shikkha_core_teacher_nonce'] ) ), 'shikkha_core_teacher' ) ) {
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
add_action( 'save_post_shikkha_teacher', 'shikkha_core_save_teacher' );

/**
 * Save notice meta.
 *
 * @param int $post_id Post id.
 */
function shikkha_core_save_notice( int $post_id ): void {
	if ( ! isset( $_POST['shikkha_core_notice_nonce'] )
		|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['shikkha_core_notice_nonce'] ) ), 'shikkha_core_notice' ) ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	$pinned = ( isset( $_POST['shikkha_pinned'] ) && '1' === $_POST['shikkha_pinned'] ) ? 1 : 0;
	update_post_meta( $post_id, '_shikkha_pinned', $pinned );

	$date = isset( $_POST['shikkha_notice_date'] )
		? sanitize_text_field( wp_unslash( $_POST['shikkha_notice_date'] ) )
		: '';

	if ( '' !== $date && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) && false !== strtotime( $date ) ) {
		update_post_meta( $post_id, '_shikkha_notice_date', $date );
	} else {
		delete_post_meta( $post_id, '_shikkha_notice_date' );
	}
}
add_action( 'save_post_shikkha_notice', 'shikkha_core_save_notice' );

/* =====================================================================
 * ADMIN LIST COLUMNS
 * ===================================================================== */

/**
 * Add fee/duration/mode columns to the course list.
 *
 * @param array $columns Columns.
 * @return array
 */
function shikkha_core_course_columns( array $columns ): array {
	$new = array();

	foreach ( $columns as $key => $label ) {
		$new[ $key ] = $label;
		if ( 'title' === $key ) {
			$new['shikkha_fee']      = __( 'Fee (demo)', 'shikkha-core' );
			$new['shikkha_duration'] = __( 'Days', 'shikkha-core' );
			$new['shikkha_mode']     = __( 'Mode', 'shikkha-core' );
		}
	}

	return $new;
}
add_filter( 'manage_shikkha_course_posts_columns', 'shikkha_core_course_columns' );

/**
 * Fill the course columns.
 *
 * @param string $column  Column key.
 * @param int    $post_id Post id.
 */
function shikkha_core_course_column( string $column, int $post_id ): void {
	if ( 'shikkha_fee' === $column ) {
		echo esc_html( (string) get_post_meta( $post_id, '_shikkha_fee', true ) );
	} elseif ( 'shikkha_duration' === $column ) {
		echo esc_html( (string) get_post_meta( $post_id, '_shikkha_duration', true ) );
	} elseif ( 'shikkha_mode' === $column ) {
		echo esc_html( ucfirst( (string) get_post_meta( $post_id, '_shikkha_mode', true ) ) );
	}
}
add_action( 'manage_shikkha_course_posts_custom_column', 'shikkha_core_course_column', 10, 2 );

/**
 * Add a "Pinned" marker column to the notice list.
 *
 * @param array $columns Columns.
 * @return array
 */
function shikkha_core_notice_columns( array $columns ): array {
	$columns['shikkha_pinned'] = __( 'Pinned', 'shikkha-core' );
	return $columns;
}
add_filter( 'manage_shikkha_notice_posts_columns', 'shikkha_core_notice_columns' );

/**
 * Render the pinned marker.
 *
 * @param string $column  Column key.
 * @param int    $post_id Post id.
 */
function shikkha_core_notice_column( string $column, int $post_id ): void {
	if ( 'shikkha_pinned' === $column ) {
		echo get_post_meta( $post_id, '_shikkha_pinned', true )
			? '<span aria-hidden="true">📌</span> ' . esc_html__( 'Pinned', 'shikkha-core' )
			: '—';
	}
}
add_action( 'manage_shikkha_notice_posts_custom_column', 'shikkha_core_notice_column', 10, 2 );
