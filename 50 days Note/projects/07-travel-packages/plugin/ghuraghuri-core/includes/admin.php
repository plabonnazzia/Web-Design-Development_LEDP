<?php
/**
 * The editor side: a meta box that behaves, list columns, and booking actions.
 *
 * The meta box is the only place the line-format fields are explained to a human.
 * When the parser refuses a line, the save still happens for everything else and
 * the editor is told exactly which lines were dropped — silence would be worse
 * than the mistake.
 *
 * @package Ghuraghuri_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The meta box. */
function ghuraghuri_add_meta_box(): void {
	add_meta_box(
		'ghuraghuri-facts',
		__( 'Trip facts', 'ghuraghuri-core' ),
		'ghuraghuri_render_meta_box',
		'ghuraghuri_package',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'ghuraghuri_add_meta_box' );

/** Draw it. */
function ghuraghuri_render_meta_box( WP_Post $post ): void {
	wp_nonce_field( 'ghuraghuri_save_package', 'ghuraghuri_package_nonce' );

	$fields = ghuraghuri_package_fields();
	?>
	<div class="ghuraghuri-box">
		<table class="form-table" role="presentation">
			<tbody>
			<?php foreach ( $fields as $key => $field ) : ?>
				<?php $value = ghuraghuri_fact( $post->ID, $key ); ?>
				<tr>
					<th scope="row"><label for="gh_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field['label'] ); ?></label></th>
					<td>
						<input
							type="<?php echo 'number' === $field['type'] ? 'number' : 'text'; ?>"
							id="gh_<?php echo esc_attr( $key ); ?>"
							name="ghuraghuri[<?php echo esc_attr( $key ); ?>]"
							value="<?php echo esc_attr( (string) $value ); ?>"
							class="regular-text"
							<?php echo 'number' === $field['type'] ? 'min="' . esc_attr( (string) ( $field['min'] ?? 0 ) ) . '" max="' . esc_attr( (string) ( $field['max'] ?? 999 ) ) . '"' : ''; ?>
						>
						<?php if ( ! empty( $field['help'] ) ) : ?>
							<p class="description"><?php echo esc_html( $field['help'] ); ?></p>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>

			<tr>
				<th scope="row"><?php esc_html_e( 'Featured', 'ghuraghuri-core' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="ghuraghuri[featured]" value="1" <?php checked( '1', (string) get_post_meta( $post->ID, '_ghuraghuri_featured', true ) ); ?>>
						<?php esc_html_e( 'Show in the featured strip on the home page', 'ghuraghuri-core' ); ?>
					</label>
				</td>
			</tr>
			</tbody>
		</table>

		<h3><?php esc_html_e( 'Itinerary', 'ghuraghuri-core' ); ?></h3>
		<p class="description">
			<?php esc_html_e( 'One stop per line: “Day 1 | Title | What happens”. The day numbers are sorted and de-duplicated on save.', 'ghuraghuri-core' ); ?>
		</p>
		<textarea name="ghuraghuri[itinerary]" rows="8" class="large-text code" spellcheck="false"><?php echo esc_textarea( (string) get_post_meta( $post->ID, '_ghuraghuri_itinerary', true ) ); ?></textarea>

		<h3><?php esc_html_e( 'Departure dates', 'ghuraghuri-core' ); ?></h3>
		<p class="description">
			<?php esc_html_e( 'One per line: “2027-01-15 | 12 | 0” — date, seats, and an optional price difference per person. Past dates are dropped.', 'ghuraghuri-core' ); ?>
		</p>
		<textarea name="ghuraghuri[departures]" rows="6" class="large-text code" spellcheck="false"><?php echo esc_textarea( (string) get_post_meta( $post->ID, '_ghuraghuri_departures', true ) ); ?></textarea>

		<h3><?php esc_html_e( 'What is included', 'ghuraghuri-core' ); ?></h3>
		<p class="description"><?php esc_html_e( 'One item per line, up to twelve.', 'ghuraghuri-core' ); ?></p>
		<textarea name="ghuraghuri[includes]" rows="4" class="large-text" spellcheck="false"><?php echo esc_textarea( (string) get_post_meta( $post->ID, '_ghuraghuri_includes', true ) ); ?></textarea>

		<h3><?php esc_html_e( 'What is not included', 'ghuraghuri-core' ); ?></h3>
		<textarea name="ghuraghuri[excludes]" rows="4" class="large-text" spellcheck="false"><?php echo esc_textarea( (string) get_post_meta( $post->ID, '_ghuraghuri_excludes', true ) ); ?></textarea>
	</div>
	<?php
}

/** Save. */
function ghuraghuri_save_meta( int $post_id ): void {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( wp_is_post_revision( $post_id ) || 'ghuraghuri_package' !== get_post_type( $post_id ) ) {
		return;
	}

	$nonce = isset( $_POST['ghuraghuri_package_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ghuraghuri_package_nonce'] ) ) : '';

	if ( ! wp_verify_nonce( $nonce, 'ghuraghuri_save_package' ) ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	// phpcs:disable WordPress.Security.ValidatedSanitizedInput -- sanitised per field below.
	$raw = isset( $_POST['ghuraghuri'] ) && is_array( $_POST['ghuraghuri'] ) ? wp_unslash( $_POST['ghuraghuri'] ) : array();

	$notices = array();

	foreach ( array_keys( ghuraghuri_package_fields() ) as $key ) {
		if ( isset( $raw[ $key ] ) ) {
			update_post_meta( $post_id, '_ghuraghuri_' . $key, ghuraghuri_sanitise_field( $key, $raw[ $key ] ) );
		}
	}

	update_post_meta( $post_id, '_ghuraghuri_featured', empty( $raw['featured'] ) ? '0' : '1' );

	$itinerary  = ghuraghuri_parse_itinerary( isset( $raw['itinerary'] ) ? (string) $raw['itinerary'] : '' );
	$departures = ghuraghuri_parse_departures( isset( $raw['departures'] ) ? (string) $raw['departures'] : '' );

	// Write back the canonical form: what the editor sees after saving is what
	// the site is really using.
	update_post_meta( $post_id, '_ghuraghuri_itinerary', ghuraghuri_itinerary_to_text( $itinerary['rows'] ) );
	update_post_meta( $post_id, '_ghuraghuri_departures', ghuraghuri_departures_to_text( $departures['rows'] ) );

	update_post_meta( $post_id, '_ghuraghuri_includes', implode( "\n", ghuraghuri_parse_list( isset( $raw['includes'] ) ? (string) $raw['includes'] : '' ) ) );
	update_post_meta( $post_id, '_ghuraghuri_excludes', implode( "\n", ghuraghuri_parse_list( isset( $raw['excludes'] ) ? (string) $raw['excludes'] : '' ) ) );
	// phpcs:enable

	foreach ( array_merge( $itinerary['bad'], $departures['bad'] ) as $message ) {
		$notices[] = $message;
	}

	if ( $notices ) {
		set_transient( 'ghuraghuri_notices_' . get_current_user_id(), $notices, 60 );
	}
}
add_action( 'save_post_ghuraghuri_package', 'ghuraghuri_save_meta' );

/** Tell the editor which lines were dropped. */
function ghuraghuri_admin_notices(): void {
	$key = 'ghuraghuri_notices_' . get_current_user_id();

	if ( ! get_transient( $key ) ) {
		return;
	}

	$notices = (array) get_transient( $key );
	delete_transient( $key );

	echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'Trip saved, with changes:', 'ghuraghuri-core' ) . '</strong></p><ul style="margin-left:1.4em;list-style:disc">';

	foreach ( $notices as $notice ) {
		echo '<li>' . esc_html( $notice ) . '</li>';
	}

	echo '</ul></div>';
}
add_action( 'admin_notices', 'ghuraghuri_admin_notices' );

/** Package columns. */
function ghuraghuri_package_columns( array $columns ): array {
	$out = array();

	foreach ( $columns as $key => $label ) {
		$out[ $key ] = $label;

		if ( 'title' === $key ) {
			$out['gh_length']     = __( 'Length', 'ghuraghuri-core' );
			$out['gh_from']       = __( 'From', 'ghuraghuri-core' );
			$out['gh_departures'] = __( 'Departures', 'ghuraghuri-core' );
			$out['gh_featured']   = __( 'Featured', 'ghuraghuri-core' );
		}
	}

	return $out;
}
add_filter( 'manage_ghuraghuri_package_posts_columns', 'ghuraghuri_package_columns' );

/** Package column content. */
function ghuraghuri_package_column_content( string $column, int $post_id ): void {
	if ( 'gh_length' === $column ) {
		echo esc_html( ghuraghuri_length_line( $post_id ) );
	}

	if ( 'gh_from' === $column ) {
		echo esc_html( ghuraghuri_money( ghuraghuri_from_price( $post_id ) ) );
	}

	if ( 'gh_departures' === $column ) {
		$dates = ghuraghuri_get_departures( $post_id );
		$seats = array_sum( array_map( static fn( $row ) => (int) $row['seats'], $dates ) );

		echo esc_html(
			sprintf(
				/* translators: 1: number of dates, 2: total seats. */
				__( '%1$d dates · %2$d seats', 'ghuraghuri-core' ),
				count( $dates ),
				$seats
			)
		);
	}

	if ( 'gh_featured' === $column ) {
		echo '1' === (string) get_post_meta( $post_id, '_ghuraghuri_featured', true ) ? esc_html__( 'Yes', 'ghuraghuri-core' ) : '—';
	}
}
add_action( 'manage_ghuraghuri_package_posts_custom_column', 'ghuraghuri_package_column_content', 10, 2 );

/** Booking columns. */
function ghuraghuri_booking_columns( array $columns ): array {
	$columns['cb'] = $columns['cb'] ?? '';

	return array(
		'cb'          => $columns['cb'],
		'title'       => __( 'Booking', 'ghuraghuri-core' ),
		'gh_tour'     => __( 'Tour', 'ghuraghuri-core' ),
		'gh_date'     => __( 'Departs', 'ghuraghuri-core' ),
		'gh_people'   => __( 'Travellers', 'ghuraghuri-core' ),
		'gh_total'    => __( 'Total / deposit', 'ghuraghuri-core' ),
		'gh_contact'  => __( 'Contact', 'ghuraghuri-core' ),
		'post_status' => __( 'Status', 'ghuraghuri-core' ),
	);
}
add_filter( 'manage_ghuraghuri_booking_posts_columns', 'ghuraghuri_booking_columns' );

/** Booking column content. */
function ghuraghuri_booking_column_content( string $column, int $post_id ): void {
	switch ( $column ) {
		case 'gh_tour':
			echo esc_html( (string) get_post_meta( $post_id, '_ghuraghuri_package', true ) );
			break;

		case 'gh_date':
			$date = (string) get_post_meta( $post_id, '_ghuraghuri_date', true );

			echo esc_html( '' === $date ? '—' : ghuraghuri_date( $date ) );
			break;

		case 'gh_people':
			$adults   = (int) get_post_meta( $post_id, '_ghuraghuri_adults', true );
			$children = (int) get_post_meta( $post_id, '_ghuraghuri_children', true );
			$infants  = (int) get_post_meta( $post_id, '_ghuraghuri_infants', true );

			echo esc_html(
				sprintf(
					/* translators: 1: adults, 2: children, 3: infants. */
					__( '%1$d adult / %2$d child / %3$d infant', 'ghuraghuri-core' ),
					$adults,
					$children,
					$infants
				)
			);

			if ( '1' === (string) get_post_meta( $post_id, '_ghuraghuri_seat_conflict', true ) ) {
				echo ' <strong class="gh-warn">' . esc_html__( 'seat conflict', 'ghuraghuri-core' ) . '</strong>';
			}
			break;

		case 'gh_total':
			$total   = (int) get_post_meta( $post_id, '_ghuraghuri_subtotal', true );
			$deposit = (int) get_post_meta( $post_id, '_ghuraghuri_deposit', true );

			echo esc_html( ghuraghuri_money( $total ) . ' / ' . ghuraghuri_money( $deposit ) );
			break;

		case 'gh_contact':
			$email = (string) get_post_meta( $post_id, '_ghuraghuri_email', true );

			if ( '' !== $email ) {
				printf( '<a href="mailto:%1$s">%1$s</a><br>', esc_attr( $email ) );
			}

			echo esc_html( (string) get_post_meta( $post_id, '_ghuraghuri_phone', true ) );
			break;
	}
}
add_action( 'manage_ghuraghuri_booking_posts_custom_column', 'ghuraghuri_booking_column_content', 10, 2 );

/** A nonced URL for a booking action. */
function ghuraghuri_booking_action_url( string $action, int $booking_id ): string {
	return wp_nonce_url(
		add_query_arg(
			array(
				'post_type' => 'ghuraghuri_package',
				'page'      => 'ghuraghuri-bookings',
				'gh_action' => $action,
				'booking'   => $booking_id,
			),
			admin_url( 'edit.php' )
		),
		'ghuraghuri_booking_' . $action . '_' . $booking_id
	);
}

/** Confirm / cancel. */
function ghuraghuri_handle_booking_action(): void {
	if ( ! is_admin() || ! current_user_can( 'edit_others_posts' ) ) {
		return;
	}

	$action  = isset( $_GET['gh_action'] ) ? sanitize_key( wp_unslash( $_GET['gh_action'] ) ) : '';
	$booking = isset( $_GET['booking'] ) ? absint( wp_unslash( $_GET['booking'] ) ) : 0;

	if ( ! in_array( $action, array( 'confirm', 'cancel' ), true ) || ! $booking ) {
		return;
	}

	check_admin_referer( 'ghuraghuri_booking_' . $action . '_' . $booking );

	$post = get_post( $booking );

	if ( ! $post || 'ghuraghuri_booking' !== $post->post_type ) {
		return;
	}

	wp_update_post(
		array(
			'ID'          => $booking,
			'post_status' => 'confirm' === $action ? 'ghuraghuri_confirmed' : 'ghuraghuri_cancelled',
		)
	);

	update_post_meta( $booking, '_ghuraghuri_' . $action . '_at', current_time( 'mysql' ) );

	wp_safe_redirect(
		add_query_arg(
			array(
				'post_type' => 'ghuraghuri_package',
				'page'      => 'ghuraghuri-bookings',
				'gh_done'   => $action,
			),
			admin_url( 'edit.php' )
		)
	);
	exit;
}
add_action( 'admin_init', 'ghuraghuri_handle_booking_action' );

/** The bookings screen. */
function ghuraghuri_booking_menu(): void {
	add_submenu_page(
		'edit.php?post_type=ghuraghuri_package',
		__( 'Bookings', 'ghuraghuri-core' ),
		__( 'Bookings', 'ghuraghuri-core' ),
		'edit_others_posts',
		'ghuraghuri-bookings',
		'ghuraghuri_render_bookings'
	);
}
add_action( 'admin_menu', 'ghuraghuri_booking_menu' );

/** Draw it. */
function ghuraghuri_render_bookings(): void {
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		wp_die( esc_html__( 'You are not allowed to see bookings.', 'ghuraghuri-core' ), 403 );
	}

	// phpcs:disable WordPress.Security.NonceVerification -- display only.
	$done = isset( $_GET['gh_done'] ) ? sanitize_key( wp_unslash( $_GET['gh_done'] ) ) : '';
	// phpcs:enable

	$states = ghuraghuri_booking_states();

	$bookings = get_posts(
		array(
			'post_type'      => 'ghuraghuri_booking',
			'post_status'    => array_keys( ghuraghuri_booking_states() ),
			'posts_per_page' => 50,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);

	$totals = array(
		'pending'              => 0,
		'ghuraghuri_confirmed' => 0,
	);

	foreach ( $bookings as $booking ) {
		$status = $booking->post_status;

		if ( isset( $totals[ $status ] ) ) {
			$totals[ $status ] += (int) get_post_meta( $booking->ID, '_ghuraghuri_subtotal', true );
		}
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Bookings', 'ghuraghuri-core' ); ?></h1>

		<?php if ( 'confirm' === $done ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Booking confirmed.', 'ghuraghuri-core' ); ?></p></div>
		<?php elseif ( 'cancel' === $done ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Booking cancelled. Seats are not returned automatically — edit the departure calendar if the seats should go back on sale.', 'ghuraghuri-core' ); ?></p></div>
		<?php endif; ?>

		<p class="description">
			<?php
			printf(
				/* translators: 1: pending value, 2: confirmed value. */
				esc_html__( 'Pending value %1$s · Confirmed value %2$s', 'ghuraghuri-core' ),
				esc_html( ghuraghuri_money( $totals['pending'] ) ),
				esc_html( ghuraghuri_money( $totals['ghuraghuri_confirmed'] ) )
			);
			?>
		</p>

		<?php if ( ! $bookings ) : ?>
			<p><?php esc_html_e( 'No bookings yet. Book something on the front end and it will appear here as Pending.', 'ghuraghuri-core' ); ?></p>
		<?php else : ?>
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Reference', 'ghuraghuri-core' ); ?></th>
						<th><?php esc_html_e( 'Tour', 'ghuraghuri-core' ); ?></th>
						<th><?php esc_html_e( 'Departs', 'ghuraghuri-core' ); ?></th>
						<th><?php esc_html_e( 'Travellers', 'ghuraghuri-core' ); ?></th>
						<th><?php esc_html_e( 'Total', 'ghuraghuri-core' ); ?></th>
						<th><?php esc_html_e( 'Contact', 'ghuraghuri-core' ); ?></th>
						<th><?php esc_html_e( 'Status', 'ghuraghuri-core' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'ghuraghuri-core' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $bookings as $booking ) : ?>
						<tr>
							<td><strong><?php echo esc_html( (string) get_post_meta( $booking->ID, '_ghuraghuri_ref', true ) ); ?></strong></td>
							<td><?php echo esc_html( (string) get_post_meta( $booking->ID, '_ghuraghuri_package', true ) ); ?></td>
							<td><?php echo esc_html( ghuraghuri_date( (string) get_post_meta( $booking->ID, '_ghuraghuri_date', true ) ) ); ?></td>
							<td>
								<?php
								printf(
									/* translators: 1: adults, 2: children, 3: infants. */
									esc_html__( '%1$d / %2$d / %3$d', 'ghuraghuri-core' ),
									(int) get_post_meta( $booking->ID, '_ghuraghuri_adults', true ),
									(int) get_post_meta( $booking->ID, '_ghuraghuri_children', true ),
									(int) get_post_meta( $booking->ID, '_ghuraghuri_infants', true )
								);
								?>
							</td>
							<td>
								<?php echo esc_html( ghuraghuri_money( (int) get_post_meta( $booking->ID, '_ghuraghuri_subtotal', true ) ) ); ?><br>
								<span class="description"><?php echo esc_html( ghuraghuri_money( (int) get_post_meta( $booking->ID, '_ghuraghuri_deposit', true ) ) ); ?></span>
							</td>
							<td>
								<?php echo esc_html( (string) get_post_meta( $booking->ID, '_ghuraghuri_name', true ) ); ?><br>
								<?php echo esc_html( (string) get_post_meta( $booking->ID, '_ghuraghuri_phone', true ) ); ?>
							</td>
							<td><?php echo esc_html( $states[ $booking->post_status ] ?? $booking->post_status ); ?></td>
							<td>
								<?php if ( 'pending' === $booking->post_status ) : ?>
									<a class="button button-primary" href="<?php echo esc_url( ghuraghuri_booking_action_url( 'confirm', $booking->ID ) ); ?>"><?php esc_html_e( 'Confirm', 'ghuraghuri-core' ); ?></a>
								<?php endif; ?>

								<?php if ( 'ghuraghuri_cancelled' !== $booking->post_status ) : ?>
									<a class="button" href="<?php echo esc_url( ghuraghuri_booking_action_url( 'cancel', $booking->ID ) ); ?>"><?php esc_html_e( 'Cancel', 'ghuraghuri-core' ); ?></a>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
	<?php
}
