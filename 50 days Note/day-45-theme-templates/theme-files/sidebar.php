<?php
/**
 * Sidebar — day 45.
 *
 * The guard lives in the template that includes this file (is_active_sidebar()),
 * but the inner check stays so this file is safe to include anywhere.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! is_active_sidebar( 'sidebar-1' ) ) {
	return;
}
?>
<div class="sidebar-inner">
	<?php dynamic_sidebar( 'sidebar-1' ); ?>
</div>
