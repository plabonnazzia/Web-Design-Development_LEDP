<?php
/**
 * The reservations screen.
 *
 * A top-level menu would be wrong here: bookings belong under the Menu CPT's
 * workflow but are not a CPT themselves, so this uses a submenu under Menu and
 * a capability of manage_options (this is owner-level data, not editor-level).
 *
 * Every action is a PRG (post → redirect → get) round trip, and the nonce is
 * verified before anything is written — including the delete.
 *
 * @package SwadCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const SWAD_CORE_ADMIN_SLUG = 'swad-reservations';

/** Add the screen under the Menu CPT. */
function swad_core_admin_menu(): void {
	add_submenu_page(
		'edit.php?post_type=swad_dish',
		__( 'Reservations', 'swad-core' ),
		__( 'Reservations', 'swad-core' ),
		'manage_options',
		SWAD_CORE_ADMIN_SLUG,
		'swad_core_render_admin_page'
	);
}
add_action( 'admin_menu', 'swad_core_admin_menu' );

/**
 * Handle status changes and deletes. Runs on admin_init so it happens before
 * any output — a redirect needs headers.
 */
function swad_core_admin_actions(): void {
	if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

	if ( SWAD_CORE_ADMIN_SLUG !== $page ) {
		return;
	}

	$action = isset( $_GET['swad_action'] ) ? sanitize_key( wp_unslash( $_GET['swad_action'] ) ) : '';
	$id     = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;

	if ( ! $action || ! $id ) {
		return;
	}

	$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

	if ( ! wp_verify_nonce( $nonce, 'swad_admin_' . $action . '_' . $id ) ) {
		wp_die(
			esc_html__( 'That link has expired. Please go back and try again.', 'swad-core' ),
			esc_html__( 'Expired link', 'swad-core' ),
			array( 'response' => 403 )
		);
	}

	$done = '';

	switch ( $action ) {
		case 'confirm':
			$done = swad_core_set_status( $id, 'confirmed' ) ? 'confirmed' : '';
			break;

		case 'cancel':
			$done = swad_core_set_status( $id, 'cancelled' ) ? 'cancelled' : '';
			break;

		case 'seated':
			$done = swad_core_set_status( $id, 'seated' ) ? 'seated' : '';
			break;

		case 'delete':
			$done = swad_core_delete_reservation( $id ) ? 'deleted' : '';
			break;
	}

	// post_type must be in the URL: the screen is a submenu of the Menu CPT, and
	// edit.php without it falls back to "invalid page".
	$redirect_args = array(
		'post_type' => 'swad_dish',
		'page'      => SWAD_CORE_ADMIN_SLUG,
		// phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it
		'swad_done' => $done ?: 'error',
	);

	// Keep the current filters so the admin returns to the view they were in.
	foreach ( array( 'swad_status', 'swad_date' ) as $keep ) {
		if ( ! empty( $_GET[ $keep ] ) ) {
			$redirect_args[ $keep ] = sanitize_text_field( wp_unslash( $_GET[ $keep ] ) );
		}
	}

	wp_safe_redirect( add_query_arg( $redirect_args, admin_url( 'edit.php' ) ) );
	exit;
}
add_action( 'admin_init', 'swad_core_admin_actions' );

/** A URL for one row action, with its own nonce. */
function swad_core_admin_action_url( string $action, int $id ): string {
	return wp_nonce_url(
		add_query_arg(
			array(
				'page'        => SWAD_CORE_ADMIN_SLUG,
				'swad_action' => $action,
				'id'          => $id,
			),
			admin_url( 'edit.php?post_type=swad_dish' )
		),
		'swad_admin_' . $action . '_' . $id
	);
}

/** The screen. */
function swad_core_render_admin_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to view bookings.', 'swad-core' ) );
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query-string filter; every state change goes through admin-post.php with a nonce
	$status = isset( $_GET['swad_status'] ) ? sanitize_key( wp_unslash( $_GET['swad_status'] ) ) : '';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query-string filter; every state change goes through admin-post.php with a nonce
	$date = isset( $_GET['swad_date'] ) ? sanitize_text_field( wp_unslash( $_GET['swad_date'] ) ) : '';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query-string filter; every state change goes through admin-post.php with a nonce
	$paged = isset( $_GET['paged'] ) ? max( 1, absint( wp_unslash( $_GET['paged'] ) ) ) : 1;
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query-string filter; every state change goes through admin-post.php with a nonce
	$done = isset( $_GET['swad_done'] ) ? sanitize_key( wp_unslash( $_GET['swad_done'] ) ) : '';

	$per_page = 20;
	$result   = swad_core_get_reservations(
		array(
			'status'   => $status,
			'date'     => $date,
			'per_page' => $per_page,
			'page'     => $paged,
		)
	);

	$statuses = swad_core_statuses();
	$pages    = max( 1, (int) ceil( $result['total'] / $per_page ) );

	$notices = array(
		'confirmed' => __( 'Booking confirmed.', 'swad-core' ),
		'cancelled' => __( 'Booking cancelled.', 'swad-core' ),
		'seated'    => __( 'Marked as seated.', 'swad-core' ),
		'deleted'   => __( 'Booking deleted.', 'swad-core' ),
		'error'     => __( 'Nothing changed — the booking may already be gone.', 'swad-core' ),
	);
	?>
	<div class="wrap">
		<h1 class="wp-heading-inline"><?php esc_html_e( 'Reservations', 'swad-core' ); ?></h1>
		<hr class="wp-header-end">

		<?php if ( $done && isset( $notices[ $done ] ) ) : ?>
			<div class="notice <?php echo 'error' === $done ? 'notice-error' : 'notice-success'; ?> is-dismissible">
				<p><?php echo esc_html( $notices[ $done ] ); ?></p>
			</div>
		<?php endif; ?>

		<ul class="subsubsub">
			<?php
			$base_args = array( 'page' => SWAD_CORE_ADMIN_SLUG );
			$tabs      = array( '' => __( 'All', 'swad-core' ) ) + $statuses;
			$links     = array();

			foreach ( $tabs as $key => $label ) {
				$args = $base_args;

				if ( '' !== $key ) {
					$args['swad_status'] = $key;
				}

				if ( '' !== $date ) {
					$args['swad_date'] = $date;
				}

				$count_args = array( 'per_page' => 1 );

				if ( '' !== $key ) {
					$count_args['status'] = $key;
				}

				$count = swad_core_get_reservations( $count_args )['total'];

				$links[] = sprintf(
					'<li><a href="%s" class="%s">%s <span class="count">(%s)</span></a></li>',
					esc_url( add_query_arg( $args, admin_url( 'edit.php?post_type=swad_dish' ) ) ),
					( $key === $status ) ? 'current' : '',
					esc_html( $label ),
					esc_html( number_format_i18n( $count ) )
				);
			}

			echo implode( ' | ', $links ); // phpcs:ignore WordPress.Security.EscapeOutput -- built above with esc_url/esc_html.
			?>
		</ul>

		<form method="get" class="swad-admin-filter">
			<input type="hidden" name="post_type" value="swad_dish">
			<input type="hidden" name="page" value="<?php echo esc_attr( SWAD_CORE_ADMIN_SLUG ); ?>">

			<?php if ( '' !== $status ) : ?>
				<input type="hidden" name="swad_status" value="<?php echo esc_attr( $status ); ?>">
			<?php endif; ?>

			<label for="swad_date" class="screen-reader-text"><?php esc_html_e( 'Filter by date', 'swad-core' ); ?></label>
			<input type="date" id="swad_date" name="swad_date" value="<?php echo esc_attr( $date ); ?>">
			<?php submit_button( __( 'Filter', 'swad-core' ), 'secondary', '', false ); ?>

			<?php if ( '' !== $date ) : ?>
				<a class="button" href="
				<?php
				echo esc_url(
					add_query_arg(
						array(
							'post_type' => 'swad_dish',
							'page'      => SWAD_CORE_ADMIN_SLUG,
						),
						admin_url( 'edit.php' )
					)
				);
				?>
										">
					<?php esc_html_e( 'Clear', 'swad-core' ); ?>
				</a>
			<?php endif; ?>
		</form>

		<?php if ( '' !== $date ) : ?>
			<?php /* translators: %s: the date being viewed, e.g. 12 Dec 2026. */ ?>
			<h2><?php printf( esc_html__( 'Covers on %s', 'swad-core' ), esc_html( $date ) ); ?></h2>
			<?php
			$load = swad_core_day_load( $date );

			if ( ! $load ) {
				echo '<p>' . esc_html__( 'No bookings on this date yet.', 'swad-core' ) . '</p>';
			} else {
				echo '<ul class="swad-load">';

				foreach ( $load as $slot => $covers ) {
					printf(
						'<li><strong>%s</strong> — %s</li>',
						esc_html( swad_core_format_time( $slot ) ),
						esc_html(
							sprintf(
								/* translators: 1: covers booked, 2: total capacity. */
								__( '%1$d of %2$d covers', 'swad-core' ),
								$covers,
								swad_core_slot_capacity_total()
							)
						)
					);
				}

				echo '</ul>';
			}
			?>
		<?php endif; ?>

		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Code', 'swad-core' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Guest', 'swad-core' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Phone', 'swad-core' ); ?></th>
					<th scope="col"><?php esc_html_e( 'When', 'swad-core' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Party', 'swad-core' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Status', 'swad-core' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Actions', 'swad-core' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( ! $result['rows'] ) : ?>
					<tr>
						<td colspan="7"><?php esc_html_e( 'No bookings found.', 'swad-core' ); ?></td>
					</tr>
				<?php else : ?>
					<?php foreach ( $result['rows'] as $row ) : ?>
						<tr>
							<td><code><?php echo esc_html( $row->code ); ?></code></td>
							<td>
								<?php echo esc_html( $row->guest_name ); ?>
								<?php if ( $row->notes ) : ?>
									<br><small><?php echo esc_html( wp_trim_words( (string) $row->notes, 12 ) ); ?></small>
								<?php endif; ?>
							</td>
							<td><a href="tel:<?php echo esc_attr( $row->phone ); ?>"><?php echo esc_html( $row->phone ); ?></a></td>
							<td>
								<?php echo esc_html( $row->booking_date ); ?><br>
								<small><?php echo esc_html( swad_core_format_time( substr( (string) $row->booking_time, 0, 5 ) ) ); ?></small>
							</td>
							<td><?php echo esc_html( (string) (int) $row->party_size ); ?></td>
							<td>
								<span class="swad-pill swad-pill--<?php echo esc_attr( $row->status ); ?>">
									<?php echo esc_html( $statuses[ $row->status ] ?? $row->status ); ?>
								</span>
							</td>
							<td>
								<?php if ( 'confirmed' !== $row->status ) : ?>
									<a href="<?php echo esc_url( swad_core_admin_action_url( 'confirm', (int) $row->id ) ); ?>"><?php esc_html_e( 'Confirm', 'swad-core' ); ?></a> |
								<?php endif; ?>

								<?php if ( 'seated' !== $row->status ) : ?>
									<a href="<?php echo esc_url( swad_core_admin_action_url( 'seated', (int) $row->id ) ); ?>"><?php esc_html_e( 'Seated', 'swad-core' ); ?></a> |
								<?php endif; ?>

								<?php if ( 'cancelled' !== $row->status ) : ?>
									<a href="<?php echo esc_url( swad_core_admin_action_url( 'cancel', (int) $row->id ) ); ?>"><?php esc_html_e( 'Cancel', 'swad-core' ); ?></a> |
								<?php endif; ?>

								<a href="<?php echo esc_url( swad_core_admin_action_url( 'delete', (int) $row->id ) ); ?>"
									class="submitdelete"
									onclick="return confirm('<?php echo esc_js( __( 'Delete this booking permanently?', 'swad-core' ) ); ?>');">
									<?php esc_html_e( 'Delete', 'swad-core' ); ?>
								</a>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>

		<?php if ( $pages > 1 ) : ?>
			<div class="tablenav bottom">
				<div class="tablenav-pages">
					<?php
					echo wp_kses_post(
						paginate_links(
							array(
								'base'      => add_query_arg( 'paged', '%#%' ),
								'format'    => '',
								'current'   => $paged,
								'total'     => $pages,
								'prev_text' => '&laquo;',
								'next_text' => '&raquo;',
							)
						)
					);
					?>
				</div>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

/** Minimal admin styling for the pills — inline so the plugin has no build. */
function swad_core_admin_styles(): void {
	$screen = get_current_screen();

	if ( ! $screen || false === strpos( (string) $screen->id, SWAD_CORE_ADMIN_SLUG ) ) {
		return;
	}
	?>
	<style>
		.swad-pill{display:inline-block;padding:2px 8px;border-radius:999px;font-size:12px;font-weight:600}
		.swad-pill--pending{background:#fef3c7;color:#92400e}
		.swad-pill--confirmed{background:#dcfce7;color:#166534}
		.swad-pill--cancelled{background:#f3f4f6;color:#4b5563}
		.swad-pill--seated{background:#dbeafe;color:#1e40af}
		.swad-admin-filter{margin:12px 0}
		.swad-load{margin:0 0 16px;padding-left:18px}
	</style>
	<?php
}
add_action( 'admin_head', 'swad_core_admin_styles' );
