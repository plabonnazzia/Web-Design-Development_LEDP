<?php
/**
 * Empty state.
 *
 * @package Basha
 */

?>
<div class="empty">
	<h2 class="empty__title"><?php esc_html_e( 'Nothing here', 'basha' ); ?></h2>
	<p class="empty__text">
		<?php esc_html_e( 'No properties match. Try clearing the price range, or pick a different area — the filters are strict on purpose.', 'basha' ); ?>
	</p>
	<p>
		<a class="btn btn--ghost btn--sm" href="<?php echo esc_url( basha_archive_url() ); ?>"><?php esc_html_e( 'See every property', 'basha' ); ?></a>
	</p>
</div>
