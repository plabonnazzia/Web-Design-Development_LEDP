<?php
/**
 * The enquiries inbox.
 *
 * Same pattern as projects 01 and 02 — status tabs, PRG actions, per-row nonces
 * — plus one thing neither of those has: opening an enquiry marks it read, which
 * is what makes "New (3)" in the dashboard widget actually mean something.
 *
 * @package FolioCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FOLIO_CORE_INBOX_SLUG = 'folio-enquiries';

/** The submenu. */
function folio_core_inbox_menu(): void {
	add_submenu_page(
		'edit.php?post_type=folio_project',
		__( 'Enquiries', 'folio-core' ),
		/* translators: %d: unread count, shown as a bubble in the menu. */
		sprintf( __( 'Enquiries %s', 'folio-core' ), folio_core_count_new() > 0 ? '<span class="awaiting-mod">' . (int) folio_core_count_new() . '</span>' : '' ),
		'manage_options',
		FOLIO_CORE_INBOX_SLUG,
		'folio_core_render_inbox'
	);
}
add_action( 'admin_menu', 'folio_core_inbox_menu' );

/** Row actions and the read-on-open rule. */
function folio_core_inbox_actions(): void {
	if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

	if ( FOLIO_CORE_INBOX_SLUG !== $page ) {
		return;
	}

	// Opening the inbox with ?view=<id> marks that enquiry read.
	$view = isset( $_GET['view'] ) ? absint( wp_unslash( $_GET['view'] ) ) : 0;

	if ( $view ) {
		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

		if ( wp_verify_nonce( $nonce, 'folio_view_' . $view ) ) {
			folio_core_set_status( $view, 'read' );
		}
	}

	$action = isset( $_GET['folio_action'] ) ? sanitize_key( wp_unslash( $_GET['folio_action'] ) ) : '';
	$id     = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;

	if ( ! $action || ! $id ) {
		return;
	}

	$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

	if ( ! wp_verify_nonce( $nonce, 'folio_action_' . $action . '_' . $id ) ) {
		wp_die(
			esc_html__( 'That link has expired. Go back and try again.', 'folio-core' ),
			esc_html__( 'Expired link', 'folio-core' ),
			array( 'response' => 403 )
		);
	}

	$done = '';

	switch ( $action ) {
		case 'read':
			$done = folio_core_set_status( $id, 'read' ) ? 'read' : '';
			break;
		case 'replied':
			$done = folio_core_set_status( $id, 'replied' ) ? 'replied' : '';
			break;
		case 'spam':
			$done = folio_core_set_status( $id, 'spam' ) ? 'spam' : '';
			break;
		case 'delete':
			$done = folio_core_delete( $id ) ? 'deleted' : '';
			break;
	}

	wp_safe_redirect(
		add_query_arg(
			array(
				'post_type'  => 'folio_project',
				'page'       => FOLIO_CORE_INBOX_SLUG,
				// phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it
				'folio_done' => $done ?: 'error',
			),
			admin_url( 'edit.php' )
		)
	);
	exit;
}
add_action( 'admin_init', 'folio_core_inbox_actions' );

/** Build a nonce-protected action URL. */
function folio_core_action_url( string $action, int $id ): string {
	return wp_nonce_url(
		add_query_arg(
			array(
				'post_type'    => 'folio_project',
				'page'         => FOLIO_CORE_INBOX_SLUG,
				'folio_action' => $action,
				'id'           => $id,
			),
			admin_url( 'edit.php' )
		),
		'folio_action_' . $action . '_' . $id
	);
}

/** The inbox screen. */
function folio_core_render_inbox(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to read enquiries.', 'folio-core' ) );
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query-string filter; every state change goes through admin-post.php with a nonce
	$status = isset( $_GET['folio_status'] ) ? sanitize_key( wp_unslash( $_GET['folio_status'] ) ) : '';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query-string filter; every state change goes through admin-post.php with a nonce
	$paged = isset( $_GET['paged'] ) ? max( 1, absint( wp_unslash( $_GET['paged'] ) ) ) : 1;
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query-string filter; every state change goes through admin-post.php with a nonce
	$done = isset( $_GET['folio_done'] ) ? sanitize_key( wp_unslash( $_GET['folio_done'] ) ) : '';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query-string filter; every state change goes through admin-post.php with a nonce
	$view = isset( $_GET['view'] ) ? absint( wp_unslash( $_GET['view'] ) ) : 0;

	$per_page = 15;
	$result   = folio_core_get_enquiries(
		array(
			'status'   => $status,
			'per_page' => $per_page,
			'page'     => $paged,
		)
	);

	$statuses = folio_core_statuses();
	$pages    = max( 1, (int) ceil( $result['total'] / $per_page ) );

	$notices = array(
		'read'    => __( 'Marked as read.', 'folio-core' ),
		'replied' => __( 'Marked as replied.', 'folio-core' ),
		'spam'    => __( 'Moved to spam.', 'folio-core' ),
		'deleted' => __( 'Enquiry deleted.', 'folio-core' ),
		'error'   => __( 'Nothing changed — it may already be gone.', 'folio-core' ),
	);

	// The detail panel, when ?view=<id> is present.
	$detail = $view ? folio_core_find_enquiry_by_id( $view ) : null;
	?>
	<div class="wrap">
		<h1 class="wp-heading-inline"><?php esc_html_e( 'Enquiries', 'folio-core' ); ?></h1>
		<a class="page-title-action" href="<?php echo esc_url( admin_url( 'edit.php?post_type=folio_project&page=folio-settings' ) ); ?>">
			<?php esc_html_e( 'Settings', 'folio-core' ); ?>
		</a>
		<hr class="wp-header-end">

		<?php if ( $done && isset( $notices[ $done ] ) ) : ?>
			<div class="notice <?php echo 'error' === $done ? 'notice-error' : 'notice-success'; ?> is-dismissible">
				<p><?php echo esc_html( $notices[ $done ] ); ?></p>
			</div>
		<?php endif; ?>

		<ul class="subsubsub">
			<?php
			$links = array();
			$tabs  = array( '' => __( 'All', 'folio-core' ) ) + $statuses;

			foreach ( $tabs as $key => $label ) {
				$args = array(
					'post_type' => 'folio_project',
					'page'      => FOLIO_CORE_INBOX_SLUG,
				);

				if ( '' !== $key ) {
					$args['folio_status'] = $key;
				}

				$count = folio_core_get_enquiries(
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

		<?php if ( $detail ) : ?>
			<div class="folio-detail">
				<h2>
					<?php
					printf(
						/* translators: %s: sender name. */
						esc_html__( 'From %s', 'folio-core' ),
						esc_html( $detail->name )
					);
					?>
					<code><?php echo esc_html( $detail->reference ); ?></code>
				</h2>

				<p>
					<a href="mailto:<?php echo esc_attr( $detail->email ); ?>"><?php echo esc_html( $detail->email ); ?></a>
					<?php if ( $detail->company ) : ?>
						· <?php echo esc_html( $detail->company ); ?>
					<?php endif; ?>
					<?php if ( $detail->budget ) : ?>
						· <?php echo esc_html( folio_core_budgets()[ $detail->budget ] ?? $detail->budget ); ?>
					<?php endif; ?>
				</p>

				<blockquote><?php echo nl2br( esc_html( (string) $detail->message ) ); ?></blockquote>

				<p>
					<a class="button button-primary" href="<?php echo esc_url( folio_core_action_url( 'replied', (int) $detail->id ) ); ?>">
						<?php esc_html_e( 'Mark replied', 'folio-core' ); ?>
					</a>
					<a class="button" href="<?php echo esc_url( folio_core_action_url( 'spam', (int) $detail->id ) ); ?>">
						<?php esc_html_e( 'Spam', 'folio-core' ); ?>
					</a>
					<a class="button button-link-delete" href="<?php echo esc_url( folio_core_action_url( 'delete', (int) $detail->id ) ); ?>">
						<?php esc_html_e( 'Delete', 'folio-core' ); ?>
					</a>
				</p>
			</div>
		<?php endif; ?>

		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'From', 'folio-core' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Email', 'folio-core' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Budget', 'folio-core' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Received', 'folio-core' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Status', 'folio-core' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Actions', 'folio-core' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( ! $result['rows'] ) : ?>
					<tr><td colspan="6"><?php esc_html_e( 'No enquiries yet.', 'folio-core' ); ?></td></tr>
				<?php else : ?>
					<?php foreach ( $result['rows'] as $row ) : ?>
						<tr<?php echo 'new' === $row->status ? ' class="folio-unread"' : ''; ?>>
							<td>
								<strong>
									<a href="
									<?php
									echo esc_url(
										wp_nonce_url(
											add_query_arg(
												array(
													'post_type' => 'folio_project',
													'page' => FOLIO_CORE_INBOX_SLUG,
													'view' => (int) $row->id,
												),
												admin_url( 'edit.php' )
											),
											'folio_view_' . (int) $row->id
										)
									);
									?>
												">
										<?php echo esc_html( $row->name ); ?>
									</a>
								</strong>
								<?php if ( $row->company ) : ?>
									<br><small><?php echo esc_html( $row->company ); ?></small>
								<?php endif; ?>
							</td>
							<td><a href="mailto:<?php echo esc_attr( $row->email ); ?>"><?php echo esc_html( $row->email ); ?></a></td>
							<td><?php echo esc_html( '' !== $row->budget ? ( folio_core_budgets()[ $row->budget ] ?? $row->budget ) : '—' ); ?></td>
							<td><time datetime="<?php echo esc_attr( str_replace( ' ', 'T', (string) $row->created_at ) ); ?>"><?php echo esc_html( mysql2date( 'j M Y, H:i', (string) $row->created_at ) ); ?></time></td>
							<td><span class="folio-pill folio-pill--<?php echo esc_attr( $row->status ); ?>"><?php echo esc_html( $statuses[ $row->status ] ?? $row->status ); ?></span></td>
							<td>
								<a href="<?php echo esc_url( folio_core_action_url( 'replied', (int) $row->id ) ); ?>"><?php esc_html_e( 'Replied', 'folio-core' ); ?></a> |
								<a href="<?php echo esc_url( folio_core_action_url( 'spam', (int) $row->id ) ); ?>"><?php esc_html_e( 'Spam', 'folio-core' ); ?></a> |
								<a class="submitdelete" href="<?php echo esc_url( folio_core_action_url( 'delete', (int) $row->id ) ); ?>"
									onclick="return confirm('<?php echo esc_js( __( 'Delete this enquiry permanently?', 'folio-core' ) ); ?>');">
									<?php esc_html_e( 'Delete', 'folio-core' ); ?>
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

/**
 * One enquiry by primary key — the inbox detail panel needs it, and reading by
 * id is a different query from reading by reference.
 */
function folio_core_find_enquiry_by_id( int $id ): ?object {
	global $wpdb;

	$table = folio_core_table();
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the interpolated value is the table name, built from $wpdb->prefix
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d LIMIT 1", $id ) );

	// phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it
	return $row ?: null;
}

/** A little admin CSS for the pills and the unread marker. */
function folio_core_admin_styles(): void {
	$screen = get_current_screen();

	if ( ! $screen || false === strpos( (string) $screen->id, FOLIO_CORE_INBOX_SLUG ) ) {
		return;
	}
	?>
	<style>
		.folio-pill{display:inline-block;padding:2px 8px;border-radius:999px;font-size:12px;font-weight:600}
		.folio-pill--new{background:#dbeafe;color:#1e40af}
		.folio-pill--read{background:#f3f4f6;color:#4b5563}
		.folio-pill--replied{background:#dcfce7;color:#166534}
		.folio-pill--spam{background:#fee2e2;color:#991b1b}
		.folio-unread td:first-child{box-shadow:inset 3px 0 0 #2271b1}
		.folio-detail{background:#fff;border:1px solid #dcdcde;border-left:4px solid #2271b1;padding:16px;margin:16px 0}
		.folio-detail h2{margin-top:0}
		.folio-detail blockquote{margin:12px 0;padding:12px;background:#f6f7f7;border-left:3px solid #dcdcde}
	</style>
	<?php
}
add_action( 'admin_head', 'folio_core_admin_styles' );
