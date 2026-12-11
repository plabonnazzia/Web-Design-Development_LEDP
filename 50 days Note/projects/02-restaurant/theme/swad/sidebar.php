<?php
/**
 * Sidebar. When no widget is active it does NOT print an empty column — it
 * prints the three things a restaurant sidebar is actually good for.
 *
 * @package Swad
 */

if ( ! is_active_sidebar( 'sidebar-1' ) && ! function_exists( 'swad_core_hours_row' ) ) {
	return;
}
?>

<aside class="layout__side sidebar" aria-label="<?php esc_attr_e( 'Sidebar', 'swad' ); ?>">
	<?php if ( is_active_sidebar( 'sidebar-1' ) ) : ?>
		<?php dynamic_sidebar( 'sidebar-1' ); ?>
	<?php else : ?>
		<section class="widget">
			<h2 class="widget__title"><?php esc_html_e( 'Opening hours', 'swad' ); ?></h2>
			<?php echo do_shortcode( '[swad_hours compact="yes"]' ); ?>
		</section>

		<section class="widget">
			<h2 class="widget__title"><?php esc_html_e( 'Reservations', 'swad' ); ?></h2>
			<p><?php esc_html_e( 'Tables are held for 15 minutes. For groups over twelve, please phone us.', 'swad' ); ?></p>
			<p>
				<a class="btn btn--primary btn--sm" href="<?php echo esc_url( home_url( '/#book' ) ); ?>">
					<?php esc_html_e( 'Book a table', 'swad' ); ?>
				</a>
			</p>
		</section>

		<section class="widget">
			<h2 class="widget__title"><?php esc_html_e( 'Find us', 'swad' ); ?></h2>
			<p><?php echo esc_html( get_theme_mod( 'swad_address', __( 'Demo Plaza, Agrabad, Chattogram (demo address)', 'swad' ) ) ); ?></p>
			<p>
				<a href="tel:<?php echo esc_attr( get_theme_mod( 'swad_phone', '01XXXXXXXXX' ) ); ?>">
					<?php echo esc_html( get_theme_mod( 'swad_phone', '01XXXXXXXXX' ) ); ?>
				</a>
			</p>
		</section>
	<?php endif; ?>
</aside>
