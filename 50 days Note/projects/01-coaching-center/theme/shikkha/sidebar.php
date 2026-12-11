<?php
/**
 * Sidebar widget area.
 *
 * @package Shikkha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! is_active_sidebar( 'sidebar-1' ) ) {
	// Explain the empty state to admins only; visitors see nothing.
	if ( current_user_can( 'edit_theme_options' ) ) {
		?>
		<div class="sidebar-placeholder border rounded p-3 small">
			<p class="mb-2"><strong><?php esc_html_e( 'No widgets in this sidebar yet.', 'shikkha' ); ?></strong></p>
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
