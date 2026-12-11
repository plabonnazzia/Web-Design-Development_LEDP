<?php
/**
 * Sidebar. Falls back to clinic information rather than an empty column.
 *
 * @package Sheba
 */

if ( ! is_active_sidebar( 'sidebar-1' ) ) {
	return;
}
?>

<aside class="layout__side sidebar" aria-label="<?php esc_attr_e( 'Sidebar', 'sheba' ); ?>">
	<?php dynamic_sidebar( 'sidebar-1' ); ?>
</aside>
