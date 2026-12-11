<?php
/**
 * Property facts: one meta box, one sanitiser, a few helpers.
 *
 * @package Basha_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The fields the meta box writes, with their types. */
function basha_core_meta_fields(): array {
	return array(
		'_basha_purpose'   => 'purpose',
		'_basha_price'     => 'int',
		'_basha_size'      => 'int',
		'_basha_beds'      => 'int',
		'_basha_baths'     => 'int',
		'_basha_floor'     => 'text',
		'_basha_address'   => 'text',
		'_basha_year'      => 'int',
		'_basha_service'   => 'int',
		'_basha_featured'  => 'bool',
		'_basha_reference' => 'text',
	);
}

/** Meta box on the property editor. */
function basha_core_add_meta_box(): void {
	add_meta_box(
		'basha_property_facts',
		__( 'Property facts', 'basha-core' ),
		'basha_core_render_meta_box',
		'basha_property',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'basha_core_add_meta_box' );

/** The box. */
function basha_core_render_meta_box( WP_Post $post ): void {
	wp_nonce_field( 'basha_save_facts', 'basha_facts_nonce' );

	$purpose  = (string) get_post_meta( $post->ID, '_basha_purpose', true );
	$price    = (string) get_post_meta( $post->ID, '_basha_price', true );
	$size     = (string) get_post_meta( $post->ID, '_basha_size', true );
	$beds     = (string) get_post_meta( $post->ID, '_basha_beds', true );
	$baths    = (string) get_post_meta( $post->ID, '_basha_baths', true );
	$floor    = (string) get_post_meta( $post->ID, '_basha_floor', true );
	$address  = (string) get_post_meta( $post->ID, '_basha_address', true );
	$year     = (string) get_post_meta( $post->ID, '_basha_year', true );
	$service  = (string) get_post_meta( $post->ID, '_basha_service', true );
	$featured = (bool) get_post_meta( $post->ID, '_basha_featured', true );
	$ref      = (string) get_post_meta( $post->ID, '_basha_reference', true );
	?>
	<div class="basha-fields">
		<p>
			<label for="basha_purpose"><strong><?php esc_html_e( 'Purpose', 'basha-core' ); ?></strong></label><br>
			<select name="basha_purpose" id="basha_purpose">
				<option value="sale" <?php selected( $purpose, 'sale' ); ?>><?php esc_html_e( 'For sale', 'basha-core' ); ?></option>
				<option value="rent" <?php selected( $purpose, 'rent' ); ?>><?php esc_html_e( 'For rent', 'basha-core' ); ?></option>
			</select>
		</p>

		<p>
			<label for="basha_price"><strong><?php esc_html_e( 'Price (BDT)', 'basha-core' ); ?></strong></label><br>
			<input type="number" min="0" step="1000" class="widefat" name="basha_price" id="basha_price" value="<?php echo esc_attr( $price ); ?>">
			<span class="description"><?php esc_html_e( 'For a rental, the monthly rent.', 'basha-core' ); ?></span>
		</p>

		<p>
			<label for="basha_size"><strong><?php esc_html_e( 'Size (sq ft)', 'basha-core' ); ?></strong></label><br>
			<input type="number" min="0" step="1" class="widefat" name="basha_size" id="basha_size" value="<?php echo esc_attr( $size ); ?>">
		</p>

		<p>
			<label for="basha_beds"><?php esc_html_e( 'Bedrooms', 'basha-core' ); ?></label>
			<input type="number" min="0" max="20" name="basha_beds" id="basha_beds" value="<?php echo esc_attr( $beds ); ?>" class="small-text">

			<label for="basha_baths"><?php esc_html_e( 'Bathrooms', 'basha-core' ); ?></label>
			<input type="number" min="0" max="20" name="basha_baths" id="basha_baths" value="<?php echo esc_attr( $baths ); ?>" class="small-text">

			<label for="basha_floor"><?php esc_html_e( 'Floor', 'basha-core' ); ?></label>
			<input type="text" name="basha_floor" id="basha_floor" value="<?php echo esc_attr( $floor ); ?>" class="small-text" placeholder="4th">
		</p>

		<p>
			<label for="basha_address"><strong><?php esc_html_e( 'Street address (demo only)', 'basha-core' ); ?></strong></label><br>
			<input type="text" class="widefat" name="basha_address" id="basha_address" value="<?php echo esc_attr( $address ); ?>" placeholder="<?php esc_attr_e( 'Road 2, Khulshi — do not use a real address', 'basha-core' ); ?>">
		</p>

		<p>
			<label for="basha_year"><?php esc_html_e( 'Built (year)', 'basha-core' ); ?></label>
			<input type="number" min="1900" max="2100" name="basha_year" id="basha_year" value="<?php echo esc_attr( $year ); ?>" class="small-text">

			<label for="basha_service"><?php esc_html_e( 'Service charge / month', 'basha-core' ); ?></label>
			<input type="number" min="0" step="100" name="basha_service" id="basha_service" value="<?php echo esc_attr( $service ); ?>" class="small-text">

			<label for="basha_reference"><?php esc_html_e( 'Reference', 'basha-core' ); ?></label>
			<input type="text" name="basha_reference" id="basha_reference" value="<?php echo esc_attr( $ref ); ?>" class="small-text" placeholder="BSH-XXXX">
		</p>

		<p>
			<label>
				<input type="checkbox" name="basha_featured" id="basha_featured" value="1" <?php checked( $featured ); ?>>
				<?php esc_html_e( 'Show in the featured row on the home page', 'basha-core' ); ?>
			</label>
		</p>
	</div>
	<?php
}

/** Save. Checks nonce, capability, autosave, and only then touches meta. */
function basha_core_save_meta( int $post_id ): void {
	$nonce = isset( $_POST['basha_facts_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['basha_facts_nonce'] ) ) : '';

	if ( '' === $nonce || ! wp_verify_nonce( $nonce, 'basha_save_facts' ) ) {
		return;
	}

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$purpose = isset( $_POST['basha_purpose'] ) ? sanitize_key( wp_unslash( $_POST['basha_purpose'] ) ) : 'sale';
	update_post_meta( $post_id, '_basha_purpose', in_array( $purpose, array( 'sale', 'rent' ), true ) ? $purpose : 'sale' );

	foreach ( array( 'price', 'size', 'beds', 'baths', 'year', 'service' ) as $key ) {
		// Not absint(): a negative price must become 0, not a positive price.
		$raw   = isset( $_POST[ 'basha_' . $key ] ) ? (int) wp_unslash( $_POST[ 'basha_' . $key ] ) : 0;
		$value = max( 0, $raw );
		update_post_meta( $post_id, '_basha_' . $key, $value );
	}

	$floor = isset( $_POST['basha_floor'] ) ? sanitize_text_field( wp_unslash( $_POST['basha_floor'] ) ) : '';
	update_post_meta( $post_id, '_basha_floor', $floor );

	$address = isset( $_POST['basha_address'] ) ? sanitize_text_field( wp_unslash( $_POST['basha_address'] ) ) : '';
	update_post_meta( $post_id, '_basha_address', $address );

	update_post_meta( $post_id, '_basha_featured', isset( $_POST['basha_featured'] ) ? 1 : 0 );

	$ref = isset( $_POST['basha_reference'] ) ? sanitize_text_field( wp_unslash( $_POST['basha_reference'] ) ) : '';

	if ( '' === $ref ) {
		$ref = basha_core_new_reference();
	}

	update_post_meta( $post_id, '_basha_reference', $ref );
}
add_action( 'save_post_basha_property', 'basha_core_save_meta' );

/** BSH-XXXX, unambiguous characters only. */
function basha_core_new_reference(): string {
	$alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
	$out      = '';
	$max      = strlen( $alphabet ) - 1;

	for ( $i = 0; $i < 4; $i++ ) {
		$out .= $alphabet[ wp_rand( 0, $max ) ];
	}

	return 'BSH-' . $out;
}

/** Register meta so the REST API and the block editor can read it. */
function basha_core_register_meta(): void {
	$map = array(
		'_basha_purpose'   => 'string',
		'_basha_price'     => 'integer',
		'_basha_size'      => 'integer',
		'_basha_beds'      => 'integer',
		'_basha_baths'     => 'integer',
		'_basha_floor'     => 'string',
		'_basha_address'   => 'string',
		'_basha_year'      => 'integer',
		'_basha_service'   => 'integer',
		'_basha_featured'  => 'boolean',
		'_basha_reference' => 'string',
	);

	foreach ( $map as $key => $type ) {
		register_post_meta(
			'basha_property',
			$key,
			array(
				'type'              => $type,
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'integer' === $type ? 'absint' : ( 'boolean' === $type ? 'rest_sanitize_boolean' : 'sanitize_text_field' ),
				'auth_callback'     => static function (): bool {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}
}
add_action( 'init', 'basha_core_register_meta' );

/** Price, formatted the way Bangladeshi listings write it (lakh / crore). */
function basha_core_format_price( int $price, string $purpose = 'sale' ): string {
	if ( $price <= 0 ) {
		return __( 'Price on request', 'basha-core' );
	}

	if ( 'rent' === $purpose ) {
		return '৳' . number_format_i18n( $price ) . ' / month';
	}

	if ( $price >= 10000000 ) {
		$crore = $price / 10000000;
		$whole = ( abs( $crore - round( $crore ) ) < 0.005 );

		return '৳' . number_format_i18n( $crore, $whole ? 0 : 2 ) . ' crore';
	}

	if ( $price >= 100000 ) {
		$lakh  = $price / 100000;
		$whole = ( abs( $lakh - round( $lakh ) ) < 0.005 );

		return '৳' . number_format_i18n( $lakh, $whole ? 0 : 1 ) . ' lakh';
	}

	return '৳' . number_format_i18n( $price );
}

/** Price per square foot, or 0 when size is unknown. */
function basha_core_price_per_sqft( int $property_id ): float {
	$price = (int) get_post_meta( $property_id, '_basha_price', true );
	$size  = (int) get_post_meta( $property_id, '_basha_size', true );

	if ( $price <= 0 || $size <= 0 ) {
		return 0.0;
	}

	if ( 'rent' === (string) get_post_meta( $property_id, '_basha_purpose', true ) ) {
		return 0.0; // Rent per sq ft says nothing useful to a buyer.
	}

	return round( $price / $size, 2 );
}
