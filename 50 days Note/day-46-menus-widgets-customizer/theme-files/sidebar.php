<?php
/**
 * Sidebar — day 46.
 *
 * With no widgets the layout collapses (day 45), but when an admin is logged in
 * we show a hint pointing at Appearance → Widgets, so the empty state is
 * explainable instead of mysterious.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! is_active_sidebar( 'sidebar-1' ) ) {
	if ( current_user_can( 'edit_theme_options' ) ) {
		?>
		<div class="sidebar-placeholder border rounded p-3 small">
			<p class="mb-2"><strong><?php esc_html_e( 'No widgets in the sidebar yet.', 'shikkha' ); ?></strong></p>
			<p class="mb-0">
				<a href="<?php echo esc_url( admin_url( 'widgets.php' ) ); ?>">
					<?php esc_html_e( 'Add widgets in Appearance → Widgets', 'shikkha' ); ?>
				</a>
			</p>
		</div>
		<?php
	}
	return;
}
?>
<div class="sidebar-inner">
	<?php dynamic_sidebar( 'sidebar-1' ); ?>
</div>
