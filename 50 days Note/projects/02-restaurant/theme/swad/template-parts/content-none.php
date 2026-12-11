<?php
/**
 * The empty state. One template part, used by index, archive and search, so the
 * three of them cannot drift apart.
 *
 * @package Swad
 */

?>
<div class="empty">
	<h2 class="empty__title">
		<?php
		if ( is_search() ) {
			esc_html_e( 'Nothing matched that search.', 'swad' );
		} elseif ( is_archive() ) {
			esc_html_e( 'Nothing here yet.', 'swad' );
		} else {
			esc_html_e( 'No posts yet.', 'swad' );
		}
		?>
	</h2>

	<p class="empty__text">
		<?php esc_html_e( 'Try the menu instead — it is where most visitors want to go.', 'swad' ); ?>
	</p>

	<p class="empty__actions">
		<a class="btn btn--primary" href="<?php echo esc_url( home_url( '/menu/' ) ); ?>">
			<?php esc_html_e( 'Browse the menu', 'swad' ); ?>
		</a>

		<?php if ( is_search() ) : ?>
			<a class="btn btn--ghost" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<?php esc_html_e( 'Go home', 'swad' ); ?>
			</a>
		<?php endif; ?>
	</p>
</div>
