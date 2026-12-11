<?php
/**
 * Sidebar — silent when empty.
 *
 * @package Folio
 */

if ( ! is_active_sidebar( 'sidebar-1' ) ) {
	return;
}
?>

<aside class="layout__side sidebar" aria-label="<?php esc_attr_e( 'Sidebar', 'folio' ); ?>">
	<?php dynamic_sidebar( 'sidebar-1' ); ?>
</aside>
