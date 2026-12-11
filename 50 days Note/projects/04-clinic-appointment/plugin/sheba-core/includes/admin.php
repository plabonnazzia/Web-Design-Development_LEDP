<?php
/**
 * Appointments screen: a day view a receptionist can work from.
 *
 * The important detail here is the "free / booked" summary per doctor for the
 * chosen date — it is the same sheba_core_slots() the booking form uses, so the
 * desk and the patient can never see different availability.
 *
 * @package ShebaCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const SHEBA_CORE_ADMIN_SLUG = 'sheba-appointments';

/** Menu under Clinic. */
function sheba_core_admin_menu(): void {
	add_submenu_page(
		'edit.php?post_type=sheba_doctor',
		__( 'Appointments', 'sheba-core' ),
		__( 'Appointments', 'sheba-core' ),
		'manage_options',
		SHEBA_CORE_ADMIN_SLUG,
		'sheba_core_render_admin_page'
	);
}
add_action( 'admin_menu', 'sheba_core_admin_menu' );

/** Row actions. */
function sheba_core_admin_actions(): void {
	if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

	if ( SHEBA_CORE_ADMIN_SLUG !== $page ) {
		return;
	}

	$action = isset( $_GET['sheba_action'] ) ? sanitize_key( wp_unslash( $_GET['sheba_action'] ) ) : '';
	$id     = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;

	if ( ! $action || ! $id ) {
		return;
	}

	$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

	if ( ! wp_verify_nonce( $nonce, 'sheba_admin_' . $action . '_' . $id ) ) {
		wp_die(
			esc_html__( 'That link has expired. Please go back and try again.', 'sheba-core' ),
			esc_html__( 'Expired link', 'sheba-core' ),
			array( 'response' => 403 )
		);
	}

	$map = array(
		'confirm'  => 'confirmed',
		'complete' => 'completed',
		'cancel'   => 'cancelled',
		'no_show'  => 'no_show',
	);

	$done = '';

	if ( isset( $map[ $action ] ) ) {
		$done = sheba_core_set_status( $id, $map[ $action ] ) ? $action : '';
	} elseif ( 'delete' === $action ) {
		$done = sheba_core_delete( $id ) ? 'deleted' : '';
	}

	$args = array(
		'post_type'  => 'sheba_doctor',
		'page'       => SHEBA_CORE_ADMIN_SLUG,
		// phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it
		'sheba_done' => $done ?: 'error',
	);

	// Keep the desk's filters.
	foreach ( array( 'sheba_status', 'sheba_date', 'sheba_doctor' ) as $keep ) {
		if ( ! empty( $_GET[ $keep ] ) ) {
			$args[ $keep ] = sanitize_text_field( wp_unslash( $_GET[ $keep ] ) );
		}
	}

	wp_safe_redirect( add_query_arg( $args, admin_url( 'edit.php' ) ) );
	exit;
}
add_action( 'admin_init', 'sheba_core_admin_actions' );

/** Nonce-protected action URL. */
function sheba_core_action_url( string $action, int $id ): string {
	return wp_nonce_url(
		add_query_arg(
			array(
				'post_type'    => 'sheba_doctor',
				'page'         => SHEBA_CORE_ADMIN_SLUG,
				'sheba_action' => $action,
				'id'           => $id,
			),
			admin_url( 'edit.php' )
		),
		'sheba_admin_' . $action . '_' . $id
	);
}

/** The screen. */
function sheba_core_render_admin_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to view appointments.', 'sheba-core' ) );
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query-string filter; every state change goes through admin-post.php with a nonce
	$status = isset( $_GET['sheba_status'] ) ? sanitize_key( wp_unslash( $_GET['sheba_status'] ) ) : '';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query-string filter; every state change goes through admin-post.php with a nonce
	$date = isset( $_GET['sheba_date'] ) ? sanitize_text_field( wp_unslash( $_GET['sheba_date'] ) ) : '';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query-string filter; every state change goes through admin-post.php with a nonce
	$doctor = isset( $_GET['sheba_doctor'] ) ? absint( wp_unslash( $_GET['sheba_doctor'] ) ) : 0;
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query-string filter; every state change goes through admin-post.php with a nonce
	$paged = isset( $_GET['paged'] ) ? max( 1, absint( wp_unslash( $_GET['paged'] ) ) ) : 1;
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query-string filter; every state change goes through admin-post.php with a nonce
	$done = isset( $_GET['sheba_done'] ) ? sanitize_key( wp_unslash( $_GET['sheba_done'] ) ) : '';

	$per_page = 25;
	$result   = sheba_core_get_appointments(
		array(
			'status'   => $status,
			'date'     => $date,
			'doctor'   => $doctor,
			'per_page' => $per_page,
			'page'     => $paged,
		)
	);

	$statuses = sheba_core_statuses();
	$pages    = max( 1, (int) ceil( $result['total'] / $per_page ) );

	$notices = array(
		'confirm'  => __( 'Appointment confirmed.', 'sheba-core' ),
		'complete' => __( 'Marked as completed.', 'sheba-core' ),
		'cancel'   => __( 'Appointment cancelled — the slot is free again.', 'sheba-core' ),
		'no_show'  => __( 'Marked as no-show — the slot is free again.', 'sheba-core' ),
		'deleted'  => __( 'Appointment deleted.', 'sheba-core' ),
		'error'    => __( 'Nothing changed — it may already be gone.', 'sheba-core' ),
	);

	$doctors = get_posts(
		array(
			'post_type'      => 'sheba_doctor',
			'posts_per_page' => 50,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
	?>
	<div class="wrap">
		<h1 class="wp-heading-inline"><?php esc_html_e( 'Appointments', 'sheba-core' ); ?></h1>
		<hr class="wp-header-end">

		<?php if ( $done && isset( $notices[ $done ] ) ) : ?>
			<div class="notice <?php echo 'error' === $done ? 'notice-error' : 'notice-success'; ?> is-dismissible">
				<p><?php echo esc_html( $notices[ $done ] ); ?></p>
			</div>
		<?php endif; ?>

		<ul class="subsubsub">
			<?php
			$links = array();
			$tabs  = array( '' => __( 'All', 'sheba-core' ) ) + $statuses;

			foreach ( $tabs as $key => $label ) {
				$args = array(
					'post_type' => 'sheba_doctor',
					'page'      => SHEBA_CORE_ADMIN_SLUG,
				);

				if ( '' !== $key ) {
					$args['sheba_status'] = $key;
				}

				$count = sheba_core_get_appointments(
					array(
						'status'   => $key,
						'per_page' => 1,
					)
				)['total'];

				$links[] = sprintf(
					'<li><a href="%s" class="%s">%s <span class="count">(%s)</span></a></li>',
					esc_url( add_query_arg( $args, admin_url( 'edit.php' ) ) ),
					$key === $status ? 'current' : '',
					esc_html( $label ),
					esc_html( number_format_i18n( $count ) )
				);
			}

			echo implode( ' | ', $links ); // phpcs:ignore WordPress.Security.EscapeOutput
			?>
		</ul>

		<form method="get" class="sheba-filters">
			<input type="hidden" name="post_type" value="sheba_doctor">
			<input type="hidden" name="page" value="<?php echo esc_attr( SHEBA_CORE_ADMIN_SLUG ); ?>">

			<label for="sheba_date" class="screen-reader-text"><?php esc_html_e( 'Date', 'sheba-core' ); ?></label>
			<input type="date" id="sheba_date" name="sheba_date" value="<?php echo esc_attr( $date ); ?>">

			<label for="sheba_doctor" class="screen-reader-text"><?php esc_html_e( 'Doctor', 'sheba-core' ); ?></label>
			<select id="sheba_doctor" name="sheba_doctor">
				<option value="0"><?php esc_html_e( 'All doctors', 'sheba-core' ); ?></option>
				<?php foreach ( $doctors as $doc ) : ?>
					<option value="<?php echo esc_attr( (string) $doc->ID ); ?>" <?php selected( $doctor, $doc->ID ); ?>>
						<?php echo esc_html( get_the_title( $doc ) ); ?>
					</option>
				<?php endforeach; ?>
			</select>

			<?php submit_button( __( 'Filter', 'sheba-core' ), 'secondary', '', false ); ?>

			<a class="button" href="
			<?php
			echo esc_url(
				add_query_arg(
					array(
						'post_type' => 'sheba_doctor',
						'page'      => SHEBA_CORE_ADMIN_SLUG,
					),
					admin_url( 'edit.php' )
				)
			);
			?>
									">
				<?php esc_html_e( 'Clear', 'sheba-core' ); ?>
			</a>
		</form>

		<?php
		// The day view: one row per doctor showing free vs booked for that date.
		if ( '' !== $date ) :
			?>
			<?php /* translators: %s: the date being viewed, e.g. 12 Dec 2026. */ ?>
			<h2><?php printf( esc_html__( 'Chamber load on %s', 'sheba-core' ), esc_html( $date ) ); ?></h2>

			<table class="widefat striped sheba-load">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Doctor', 'sheba-core' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Free', 'sheba-core' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Booked', 'sheba-core' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Not bookable', 'sheba-core' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					$any = false;

					foreach ( $doctors as $doc ) {
						$summary = sheba_core_day_summary( (int) $doc->ID, $date );

						if ( 0 === $summary['free'] + $summary['booked'] + $summary['past'] ) {
							continue; // Not sitting that day.
						}

						$any = true;
						printf(
							'<tr><td>%s</td><td>%d</td><td>%d</td><td>%d</td></tr>',
							esc_html( get_the_title( $doc ) ),
							(int) $summary['free'],
							(int) $summary['booked'],
							(int) $summary['past']
						);
					}

					if ( ! $any ) {
						echo '<tr><td colspan="4">' . esc_html__( 'No doctor holds a clinic on this date.', 'sheba-core' ) . '</td></tr>';
					}
					?>
				</tbody>
			</table>
			<?php
		endif;
		?>

		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Reference', 'sheba-core' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Patient', 'sheba-core' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Phone', 'sheba-core' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Doctor', 'sheba-core' ); ?></th>
					<th scope="col"><?php esc_html_e( 'When', 'sheba-core' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Status', 'sheba-core' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Actions', 'sheba-core' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( ! $result['rows'] ) : ?>
					<tr><td colspan="7"><?php esc_html_e( 'No appointments found.', 'sheba-core' ); ?></td></tr>
				<?php else : ?>
					<?php foreach ( $result['rows'] as $row ) : ?>
						<tr>
							<td><code><?php echo esc_html( $row->reference ); ?></code></td>
							<td>
								<?php echo esc_html( $row->patient_name ); ?>
								<?php if ( $row->reason ) : ?>
									<br><small><?php echo esc_html( wp_trim_words( (string) $row->reason, 10 ) ); ?></small>
								<?php endif; ?>
							</td>
							<td><a href="tel:<?php echo esc_attr( $row->phone ); ?>"><?php echo esc_html( $row->phone ); ?></a></td>
							<td><?php echo esc_html( $row->doctor_name ); ?></td>
							<td>
								<?php echo esc_html( (string) $row->appointment_date ); ?><br>
								<small><?php echo esc_html( sheba_core_format_time( (string) $row->appointment_time ) ); ?></small>
							</td>
							<td>
								<span class="sheba-pill sheba-pill--<?php echo esc_attr( str_replace( '_', '-', $row->status ) ); ?>">
									<?php echo esc_html( $statuses[ $row->status ] ?? $row->status ); ?>
								</span>
							</td>
							<td>
								<?php if ( 'confirmed' !== $row->status ) : ?>
									<a href="<?php echo esc_url( sheba_core_action_url( 'confirm', (int) $row->id ) ); ?>"><?php esc_html_e( 'Confirm', 'sheba-core' ); ?></a> |
								<?php endif; ?>
								<?php if ( 'completed' !== $row->status ) : ?>
									<a href="<?php echo esc_url( sheba_core_action_url( 'complete', (int) $row->id ) ); ?>"><?php esc_html_e( 'Complete', 'sheba-core' ); ?></a> |
								<?php endif; ?>
								<?php if ( 'cancelled' !== $row->status ) : ?>
									<a href="<?php echo esc_url( sheba_core_action_url( 'cancel', (int) $row->id ) ); ?>"><?php esc_html_e( 'Cancel', 'sheba-core' ); ?></a> |
								<?php endif; ?>
								<?php if ( 'no_show' !== $row->status ) : ?>
									<a href="<?php echo esc_url( sheba_core_action_url( 'no_show', (int) $row->id ) ); ?>"><?php esc_html_e( 'No-show', 'sheba-core' ); ?></a> |
								<?php endif; ?>
								<a class="submitdelete" href="<?php echo esc_url( sheba_core_action_url( 'delete', (int) $row->id ) ); ?>"
									onclick="return confirm('<?php echo esc_js( __( 'Delete this appointment permanently?', 'sheba-core' ) ); ?>');">
									<?php esc_html_e( 'Delete', 'sheba-core' ); ?>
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

/** Admin CSS for the pills and the filter row. */
function sheba_core_admin_styles(): void {
	$screen = get_current_screen();

	if ( ! $screen || false === strpos( (string) $screen->id, SHEBA_CORE_ADMIN_SLUG ) ) {
		return;
	}
	?>
	<style>
		.sheba-filters{margin:12px 0;display:flex;gap:8px;align-items:center;flex-wrap:wrap}
		.sheba-pill{display:inline-block;padding:2px 8px;border-radius:999px;font-size:12px;font-weight:600}
		.sheba-pill--pending{background:#fef3c7;color:#92400e}
		.sheba-pill--confirmed{background:#dcfce7;color:#166534}
		.sheba-pill--completed{background:#dbeafe;color:#1e40af}
		.sheba-pill--cancelled{background:#f3f4f6;color:#4b5563}
		.sheba-pill--no-show{background:#fee2e2;color:#991b1b}
		.sheba-load{margin:8px 0 20px;max-width:760px}
	</style>
	<?php
}
add_action( 'admin_head', 'sheba_core_admin_styles' );
