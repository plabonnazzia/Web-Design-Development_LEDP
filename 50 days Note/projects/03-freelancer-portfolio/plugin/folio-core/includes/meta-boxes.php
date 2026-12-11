<?php
/**
 * Project meta: client, year, role, live URL, and whether it is "featured".
 *
 * Same four rules as every meta box in this repo: nonce, capability, sanitise,
 * and a bail-out for autosave. The URL field is the interesting one — it is
 * rendered as type="url" and validated with esc_url_raw so a stored value can
 * never be javascript:.
 *
 * @package FolioCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FOLIO_CORE_META_NONCE = 'folio_core_project_meta';

/** Add the box. */
function folio_core_add_meta_box(): void {
	add_meta_box(
		'folio_project_facts',
		__( 'Project facts', 'folio-core' ),
		'folio_core_render_meta_box',
		'folio_project',
		'side',
		'high'
	);
}
add_action( 'add_meta_boxes', 'folio_core_add_meta_box' );

/** Render it. */
function folio_core_render_meta_box( WP_Post $post ): void {
	wp_nonce_field( FOLIO_CORE_META_NONCE, FOLIO_CORE_META_NONCE . '_nonce' );

	$client   = (string) get_post_meta( $post->ID, '_folio_client', true );
	$year     = (string) get_post_meta( $post->ID, '_folio_year', true );
	$role     = (string) get_post_meta( $post->ID, '_folio_role', true );
	$url      = (string) get_post_meta( $post->ID, '_folio_url', true );
	$featured = '1' === (string) get_post_meta( $post->ID, '_folio_featured', true );

	$current_year = (int) wp_date( 'Y' );
	?>
	<p>
		<label for="folio_client"><strong><?php esc_html_e( 'Client', 'folio-core' ); ?></strong></label><br>
		<input type="text" id="folio_client" name="folio_client" class="widefat" maxlength="120"
			value="<?php echo esc_attr( $client ); ?>" placeholder="<?php esc_attr_e( 'Demo Client Ltd.', 'folio-core' ); ?>">
	</p>

	<p>
		<label for="folio_year"><strong><?php esc_html_e( 'Year', 'folio-core' ); ?></strong></label><br>
		<input type="number" id="folio_year" name="folio_year" class="widefat" inputmode="numeric"
			min="2000" max="<?php echo esc_attr( (string) ( $current_year + 1 ) ); ?>"
			value="<?php echo esc_attr( '' !== $year ? $year : (string) $current_year ); ?>">
	</p>

	<p>
		<label for="folio_role"><strong><?php esc_html_e( 'My role', 'folio-core' ); ?></strong></label><br>
		<input type="text" id="folio_role" name="folio_role" class="widefat" maxlength="120"
			value="<?php echo esc_attr( $role ); ?>" placeholder="<?php esc_attr_e( 'Design and build', 'folio-core' ); ?>">
	</p>

	<p>
		<label for="folio_url"><strong><?php esc_html_e( 'Live URL', 'folio-core' ); ?></strong></label><br>
		<input type="url" id="folio_url" name="folio_url" class="widefat"
			value="<?php echo esc_attr( $url ); ?>" placeholder="https://example.com">
		<span class="description"><?php esc_html_e( 'Leave empty for a demo project with no live site.', 'folio-core' ); ?></span>
	</p>

	<p>
		<input type="checkbox" id="folio_featured" name="folio_featured" value="1" <?php checked( $featured ); ?>>
		<label for="folio_featured"><?php esc_html_e( 'Feature on the front page', 'folio-core' ); ?></label>
	</p>
	<?php
}

/** Save. */
function folio_core_save_meta( int $post_id ): void {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	$nonce = isset( $_POST[ FOLIO_CORE_META_NONCE . '_nonce' ] )
		? sanitize_text_field( wp_unslash( $_POST[ FOLIO_CORE_META_NONCE . '_nonce' ] ) )
		: '';

	if ( ! $nonce || ! wp_verify_nonce( $nonce, FOLIO_CORE_META_NONCE ) ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	// Text fields: sanitise, store, or delete when empty (no stale values).
	foreach ( array( 'folio_client', 'folio_role' ) as $field ) {
		$value = isset( $_POST[ $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) : '';
		$value = mb_substr( $value, 0, 120 );

		if ( '' !== $value ) {
			update_post_meta( $post_id, '_' . $field, $value );
		} else {
			delete_post_meta( $post_id, '_' . $field );
		}
	}

	// Year: a number inside a plausible range, or nothing at all.
	$year     = isset( $_POST['folio_year'] ) ? absint( wp_unslash( $_POST['folio_year'] ) ) : 0;
	$max_year = (int) wp_date( 'Y' ) + 1;

	if ( $year >= 2000 && $year <= $max_year ) {
		update_post_meta( $post_id, '_folio_year', $year );
	} else {
		delete_post_meta( $post_id, '_folio_year' );
	}

	// URL: esc_url_raw returns '' for javascript: and other junk.
	$url = isset( $_POST['folio_url'] ) ? esc_url_raw( wp_unslash( $_POST['folio_url'] ) ) : '';

	if ( '' !== $url ) {
		update_post_meta( $post_id, '_folio_url', $url );
	} else {
		delete_post_meta( $post_id, '_folio_url' );
	}

	// Checkbox: absence means unchecked, so write an explicit 0.
	update_post_meta( $post_id, '_folio_featured', isset( $_POST['folio_featured'] ) ? '1' : '0' );
}
add_action( 'save_post_folio_project', 'folio_core_save_meta' );

/** Expose the meta to the REST API and the block editor. */
function folio_core_register_meta(): void {
	$fields = array(
		'_folio_client'   => 'string',
		'_folio_year'     => 'integer',
		'_folio_role'     => 'string',
		'_folio_url'      => 'string',
		'_folio_featured' => 'string',
	);

	foreach ( $fields as $key => $type ) {
		register_post_meta(
			'folio_project',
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
add_action( 'init', 'folio_core_register_meta' );
