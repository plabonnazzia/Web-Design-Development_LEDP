<?php
/**
 * Empty state.
 *
 * @package Folio
 */

?>
<div class="empty">
	<h2 class="empty__title">
		<?php
		if ( is_search() ) {
			esc_html_e( 'Nothing matched that.', 'folio' );
		} else {
			esc_html_e( 'Nothing here yet.', 'folio' );
		}
		?>
	</h2>
	<p class="empty__text"><?php esc_html_e( 'Try the work index — it is what most visitors came for.', 'folio' ); ?></p>
	<p class="empty__actions">
		<a class="btn btn--accent" href="<?php echo esc_url( home_url( '/work/' ) ); ?>"><?php esc_html_e( 'See the work', 'folio' ); ?></a>
		<a class="btn btn--ghost" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'folio' ); ?></a>
	</p>
</div>
