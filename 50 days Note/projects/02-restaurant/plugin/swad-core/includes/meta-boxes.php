<?php
/**
 * Meta boxes for the dish: price, spice level, availability and the "today's
 * special" flag.
 *
 * The four rules every meta box needs, all present below:
 *   1. a nonce, verified on save;
 *   2. a capability check;
 *   3. sanitising of every value before it touches the database;
 *   4. a bail-out for autosave and for missing POST data.
 *
 * @package SwadCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const SWAD_CORE_META_NONCE = 'swad_core_dish_meta';

/** Spice levels, 0–3. Stored as an int; rendered as chillies. */
function swad_core_spice_levels(): array {
	return array(
		0 => __( 'Mild', 'swad-core' ),
		1 => __( 'Medium', 'swad-core' ),
		2 => __( 'Hot', 'swad-core' ),
		3 => __( 'Very hot', 'swad-core' ),
	);
}

/** Add the box to the dish editor. */
function swad_core_add_meta_box(): void {
	add_meta_box(
		'swad_dish_details',
		__( 'Dish details', 'swad-core' ),
		'swad_core_render_meta_box',
		'swad_dish',
		'side',
		'high'
	);
}
add_action( 'add_meta_boxes', 'swad_core_add_meta_box' );

/**
 * Render the box. Every field is labelled, and the price input is
 * type="number" with a step of 1 so a phone keyboard gets the right keys.
 */
function swad_core_render_meta_box( WP_Post $post ): void {
	wp_nonce_field( SWAD_CORE_META_NONCE, SWAD_CORE_META_NONCE . '_nonce' );

	$price     = (float) get_post_meta( $post->ID, '_swad_price', true );
	$spice     = (int) get_post_meta( $post->ID, '_swad_spice', true );
	$available = get_post_meta( $post->ID, '_swad_available', true );
	$special   = get_post_meta( $post->ID, '_swad_special', true );

	// A dish with no stored value is available; only an explicit "0" is sold out.
	$available = ( '' === $available ) ? '1' : (string) $available;
	?>
	<p>
		<label for="swad_price"><strong><?php esc_html_e( 'Price (BDT)', 'swad-core' ); ?></strong></label><br>
		<input type="number" id="swad_price" name="swad_price" min="0" step="1"
			value="<?php echo esc_attr( $price > 0 ? (string) (int) $price : '' ); ?>"
			class="widefat" inputmode="numeric">
		<span class="description"><?php esc_html_e( 'Leave empty for "market price".', 'swad-core' ); ?></span>
	</p>

	<p>
		<label for="swad_spice"><strong><?php esc_html_e( 'Spice level', 'swad-core' ); ?></strong></label><br>
		<select id="swad_spice" name="swad_spice" class="widefat">
			<?php foreach ( swad_core_spice_levels() as $level => $label ) : ?>
				<option value="<?php echo esc_attr( (string) $level ); ?>" <?php selected( $spice, $level ); ?>>
					<?php echo esc_html( $label ); ?>
				</option>
			<?php endforeach; ?>
		</select>
	</p>

	<p>
		<input type="checkbox" id="swad_available" name="swad_available" value="1" <?php checked( '1', $available ); ?>>
		<label for="swad_available"><?php esc_html_e( 'Available today', 'swad-core' ); ?></label>
	</p>

	<p>
		<input type="checkbox" id="swad_special" name="swad_special" value="1" <?php checked( '1', (string) $special ); ?>>
		<label for="swad_special"><?php esc_html_e( "Show in Today's specials", 'swad-core' ); ?></label>
	</p>
	<?php
}

/**
 * Save. Note the three early returns — they are the difference between a meta
 * box that works and one that silently wipes data on autosave.
 */
function swad_core_save_meta( int $post_id ): void {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	$nonce = isset( $_POST[ SWAD_CORE_META_NONCE . '_nonce' ] )
		? sanitize_text_field( wp_unslash( $_POST[ SWAD_CORE_META_NONCE . '_nonce' ] ) )
		: '';

	if ( ! $nonce || ! wp_verify_nonce( $nonce, SWAD_CORE_META_NONCE ) ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	if ( ! isset( $_POST['swad_price'] ) ) {
		return; // Not our form submission.
	}

	// Price: digits only, 0 means "not priced".
	$price = isset( $_POST['swad_price'] ) ? absint( wp_unslash( $_POST['swad_price'] ) ) : 0;

	if ( $price > 0 ) {
		update_post_meta( $post_id, '_swad_price', $price );
	} else {
		delete_post_meta( $post_id, '_swad_price' );
	}

	// Spice: must be one of the known keys, never an arbitrary int.
	$spice = isset( $_POST['swad_spice'] ) ? (int) $_POST['swad_spice'] : 0;
	$spice = array_key_exists( $spice, swad_core_spice_levels() ) ? $spice : 0;

	if ( $spice > 0 ) {
		update_post_meta( $post_id, '_swad_spice', $spice );
	} else {
		delete_post_meta( $post_id, '_swad_spice' );
	}

	// Checkboxes: absent means unchecked, so store an explicit 0 rather than
	// leaving a stale 1 behind.
	update_post_meta( $post_id, '_swad_available', isset( $_POST['swad_available'] ) ? '1' : '0' );
	update_post_meta( $post_id, '_swad_special', isset( $_POST['swad_special'] ) ? '1' : '0' );
}
add_action( 'save_post_swad_dish', 'swad_core_save_meta' );

/**
 * Register the meta so the block editor and REST API can see it. Without this
 * the values exist in the database but are invisible to the REST API — a
 * headless front end would render every price as zero.
 */
function swad_core_register_meta(): void {
	$fields = array(
		'_swad_price'     => 'integer',
		'_swad_spice'     => 'integer',
		'_swad_available' => 'string',
		'_swad_special'   => 'string',
	);

	foreach ( $fields as $key => $type ) {
		register_post_meta(
			'swad_dish',
			$key,
			array(
				'type'              => $type,
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'integer' === $type
					? static fn( $value ) => (int) $value
					: static fn( $value ) => ( ( '1' === (string) $value ) ? '1' : '0' ),
				'auth_callback'     => static fn() => current_user_can( 'edit_posts' ),
			)
		);
	}
}
add_action( 'init', 'swad_core_register_meta' );
