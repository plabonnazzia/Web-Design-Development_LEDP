<?php
/**
 * Admin screen: the applications list.
 *
 * Menu is gated with `manage_options`; every action re-checks the capability AND
 * the nonce, because a menu entry is not a permission check.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the top-level menu.
 */
function shikkha_core_admin_menu(): void {
	add_menu_page(
		__( 'Shikkha admissions', 'shikkha-core' ),
		__( 'Admissions', 'shikkha-core' ),
		'manage_options',
		'shikkha-admissions',
		'shikkha_core_render_admin_page',
		'dashicons-clipboard',
		26
	);
}
add_action( 'admin_menu', 'shikkha_core_admin_menu' );

/**
 * Handle status updates and deletions (POST only, nonce + capability checked).
 */
function shikkha_core_handle_admin_action(): void {
	if ( ! isset( $_POST['shikkha_admin_action'] ) ) {
		return;
	}

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to change applications.', 'shikkha-core' ), 403 );
	}

	check_admin_referer( 'shikkha_core_admin', 'shikkha_core_admin_nonce' );

	$action = sanitize_key( wp_unslash( $_POST['shikkha_admin_action'] ) );
	$id     = isset( $_POST['admission_id'] ) ? absint( wp_unslash( $_POST['admission_id'] ) ) : 0;

	$message = 'nothing';

	if ( 'set_status' === $action && $id > 0 ) {
		$status  = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';
		$message = shikkha_core_set_status( $id, $status ) ? 'updated' : 'failed';
	} elseif ( 'delete' === $action && $id > 0 ) {
		$message = shikkha_core_delete_admission( $id ) ? 'deleted' : 'failed';
	}

	wp_safe_redirect(
		add_query_arg(
			array(
				'page'            => 'shikkha-admissions',
				'shikkha_message' => $message,
			),
			self_admin_url( 'admin.php' )
		)
	);
	exit;
}
add_action( 'admin_init', 'shikkha_core_handle_admin_action' );

/**
 * Render the list screen.
 */
function shikkha_core_render_admin_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$statuses = shikkha_core_statuses();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query-string filter; every state change goes through admin-post.php with a nonce
	$filter = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';
	$filter = 'all' === $filter || isset( $statuses[ $filter ] ) ? $filter : 'all';

	$per_page = 20;
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query-string filter; every state change goes through admin-post.php with a nonce
	$paged  = isset( $_GET['paged'] ) ? max( 1, absint( wp_unslash( $_GET['paged'] ) ) ) : 1;
	$offset = ( $paged - 1 ) * $per_page;

	$rows  = shikkha_core_get_admissions( $filter, $per_page, $offset );
	$total = shikkha_core_count_admissions( $filter );
	$pages = max( 1, (int) ceil( $total / $per_page ) );

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query-string filter; every state change goes through admin-post.php with a nonce
	$flash = isset( $_GET['shikkha_message'] ) ? sanitize_key( wp_unslash( $_GET['shikkha_message'] ) ) : '';
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Admission applications', 'shikkha-core' ); ?></h1>
		<p class="description">
			<?php esc_html_e( 'Demo data. Rows are stored in a custom table, not as posts.', 'shikkha-core' ); ?>
		</p>

		<?php if ( 'updated' === $flash ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Status updated.', 'shikkha-core' ); ?></p></div>
		<?php elseif ( 'deleted' === $flash ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Application deleted.', 'shikkha-core' ); ?></p></div>
		<?php elseif ( 'failed' === $flash ) : ?>
			<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'The change did not apply. The record may no longer exist.', 'shikkha-core' ); ?></p></div>
		<?php endif; ?>

		<ul class="subsubsub">
			<?php
			$tabs = array( 'all' => __( 'All', 'shikkha-core' ) );
			$tabs = array_merge( $tabs, $statuses );

			$parts = array();
			foreach ( $tabs as $key => $label ) {
				$url     = add_query_arg(
					array(
						'page'   => 'shikkha-admissions',
						'status' => $key,
					),
					self_admin_url( 'admin.php' )
				);
				$count   = shikkha_core_count_admissions( $key );
				$parts[] = sprintf(
					'<li><a href="%1$s"%2$s>%3$s <span class="count">(%4$d)</span></a></li>',
					esc_url( $url ),
					$filter === $key ? ' class="current" aria-current="page"' : '',
					esc_html( $label ),
					(int) $count
				);
			}
			echo wp_kses_post( implode( ' | ', $parts ) );
			?>
		</ul>

		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Reference', 'shikkha-core' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Applicant', 'shikkha-core' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Course', 'shikkha-core' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Applied', 'shikkha-core' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Status', 'shikkha-core' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Actions', 'shikkha-core' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( array() === $rows ) : ?>
					<tr><td colspan="6"><?php esc_html_e( 'No applications yet. Submit the demo form to create one.', 'shikkha-core' ); ?></td></tr>
				<?php endif; ?>

				<?php foreach ( $rows as $row ) : ?>
					<tr>
						<td><code><?php echo esc_html( $row['reference'] ); ?></code></td>
						<td>
							<strong><?php echo esc_html( $row['student_name'] ); ?></strong><br>
							<span class="description">
								<?php echo esc_html( $row['email'] ); ?> ·
								<?php echo esc_html( $row['phone'] ); ?>
							</span>
						</td>
						<td><?php echo esc_html( '' !== $row['course_title'] ? $row['course_title'] : '—' ); ?></td>
						<td><?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' H:i', $row['created_at'] ) ); ?></td>
						<td>
							<span class="shikkha-status shikkha-status--<?php echo esc_attr( $row['status'] ); ?>">
								<?php echo esc_html( $statuses[ $row['status'] ] ?? $row['status'] ); ?>
							</span>
						</td>
						<td>
							<form method="post" style="display:inline">
								<?php wp_nonce_field( 'shikkha_core_admin', 'shikkha_core_admin_nonce' ); ?>
								<input type="hidden" name="shikkha_admin_action" value="set_status">
								<input type="hidden" name="admission_id" value="<?php echo esc_attr( (string) $row['id'] ); ?>">
								<label class="screen-reader-text" for="status_<?php echo esc_attr( (string) $row['id'] ); ?>">
									<?php esc_html_e( 'New status', 'shikkha-core' ); ?>
								</label>
								<select id="status_<?php echo esc_attr( (string) $row['id'] ); ?>" name="status">
									<?php foreach ( $statuses as $key => $label ) : ?>
										<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $row['status'], $key ); ?>>
											<?php echo esc_html( $label ); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<button type="submit" class="button button-small"><?php esc_html_e( 'Save', 'shikkha-core' ); ?></button>
							</form>

							<form method="post" style="display:inline"
									onsubmit="return confirm('<?php echo esc_js( __( 'Delete this application permanently?', 'shikkha-core' ) ); ?>');">
								<?php wp_nonce_field( 'shikkha_core_admin', 'shikkha_core_admin_nonce' ); ?>
								<input type="hidden" name="shikkha_admin_action" value="delete">
								<input type="hidden" name="admission_id" value="<?php echo esc_attr( (string) $row['id'] ); ?>">
								<button type="submit" class="button button-small button-link-delete">
									<?php esc_html_e( 'Delete', 'shikkha-core' ); ?>
								</button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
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
								'prev_text' => esc_html__( 'Previous', 'shikkha-core' ),
								'next_text' => esc_html__( 'Next', 'shikkha-core' ),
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
