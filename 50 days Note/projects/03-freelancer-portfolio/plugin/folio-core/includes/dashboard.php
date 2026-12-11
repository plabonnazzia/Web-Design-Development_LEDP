<?php
/**
 * Dashboard widget: unread enquiries at a glance.
 *
 * A freelancer who forgets to open wp-admin is exactly the person this widget is
 * for. It shows the count, the three most recent, and a link straight into the
 * inbox — nothing more.
 *
 * @package FolioCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the widget. */
function folio_core_dashboard_widget(): void {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	wp_add_dashboard_widget(
		'folio_core_enquiries',
		__( 'Enquiries', 'folio-core' ),
		'folio_core_render_dashboard_widget'
	);
}
add_action( 'wp_dashboard_setup', 'folio_core_dashboard_widget' );

/** Render it. */
function folio_core_render_dashboard_widget(): void {
	$new    = folio_core_count_new();
	$recent = folio_core_get_enquiries(
		array(
			'per_page' => 3,
			'page'     => 1,
		)
	);

	$inbox = admin_url( 'edit.php?post_type=folio_project&page=folio-enquiries' );
	?>
	<p class="folio-dash-count">
		<?php
		if ( $new > 0 ) {
			printf(
				'<span class="folio-dash-badge">%s</span> %s',
				esc_html( number_format_i18n( $new ) ),
				esc_html( _n( 'unread enquiry', 'unread enquiries', $new, 'folio-core' ) )
			);
		} else {
			esc_html_e( 'No unread enquiries.', 'folio-core' );
		}
		?>
	</p>

	<?php if ( $recent['rows'] ) : ?>
		<ul class="folio-dash-list">
			<?php foreach ( $recent['rows'] as $row ) : ?>
				<li>
					<strong><?php echo esc_html( $row->name ); ?></strong>
					<span class="folio-dash-meta">
						<?php echo esc_html( mysql2date( 'j M', (string) $row->created_at ) ); ?>
					</span>
					<br>
					<span class="folio-dash-excerpt">
						<?php echo esc_html( wp_trim_words( (string) $row->message, 12, '…' ) ); ?>
					</span>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<p>
		<a class="button button-primary" href="<?php echo esc_url( $inbox ); ?>">
			<?php esc_html_e( 'Open the inbox', 'folio-core' ); ?>
		</a>
	</p>

	<style>
		.folio-dash-badge{display:inline-block;min-width:22px;padding:0 6px;border-radius:11px;background:#2271b1;color:#fff;font-weight:600;text-align:center}
		.folio-dash-list{margin:8px 0;padding-left:16px}
		.folio-dash-list li{margin-bottom:10px}
		.folio-dash-meta{color:#646970;font-size:12px}
		.folio-dash-excerpt{color:#50575e}
	</style>
	<?php
}
