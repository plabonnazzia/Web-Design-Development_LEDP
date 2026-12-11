<?php
/**
 * Footer.
 *
 * @package Basha
 */

?>
</main>

<footer class="site-footer">
	<div class="wrap">
		<div class="site-footer__grid">
			<div class="site-footer__col">
				<?php if ( is_active_sidebar( 'footer-1' ) ) : ?>
					<?php dynamic_sidebar( 'footer-1' ); ?>
				<?php else : ?>
					<h2 class="widget__title"><?php esc_html_e( 'Basha (demo)', 'basha' ); ?></h2>
					<p><?php echo esc_html( get_theme_mod( 'basha_address', __( 'Demo Tower, Agrabad, Chattogram', 'basha' ) ) ); ?></p>
					<p><?php echo esc_html( get_theme_mod( 'basha_hours', __( 'Sat–Thu, 10:00 am – 7:00 pm', 'basha' ) ) ); ?></p>
				<?php endif; ?>
			</div>

			<div class="site-footer__col">
				<?php if ( is_active_sidebar( 'footer-2' ) ) : ?>
					<?php dynamic_sidebar( 'footer-2' ); ?>
				<?php else : ?>
					<h2 class="widget__title"><?php esc_html_e( 'Browse', 'basha' ); ?></h2>
					<ul class="site-footer__links">
						<li><a href="<?php echo esc_url( basha_archive_url() ); ?>"><?php esc_html_e( 'All properties', 'basha' ); ?></a></li>
						<li><a href="<?php echo esc_url( add_query_arg( 'purpose', 'sale', basha_archive_url() ) ); ?>"><?php esc_html_e( 'For sale', 'basha' ); ?></a></li>
						<li><a href="<?php echo esc_url( add_query_arg( 'purpose', 'rent', basha_archive_url() ) ); ?>"><?php esc_html_e( 'For rent', 'basha' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/calculator/' ) ); ?>"><?php esc_html_e( 'Budget check', 'basha' ); ?></a></li>
					</ul>
				<?php endif; ?>
			</div>

			<div class="site-footer__col">
				<?php if ( is_active_sidebar( 'footer-3' ) ) : ?>
					<?php dynamic_sidebar( 'footer-3' ); ?>
				<?php else : ?>
					<h2 class="widget__title"><?php esc_html_e( 'Talk to us', 'basha' ); ?></h2>
					<p><?php basha_phone_link(); ?></p>
					<p class="site-footer__note">
						<?php esc_html_e( 'A course project: no real agency, no real property, no real phone line. Prices and addresses are invented.', 'basha' ); ?>
					</p>
				<?php endif; ?>
			</div>
		</div>

		<div class="site-footer__bottom">
			<p>
				<?php
				printf(
					/* translators: 1: year, 2: site name. */
					esc_html__( '© %1$s %2$s — demo content', 'basha' ),
					esc_html( wp_date( 'Y' ) ),
					esc_html( get_bloginfo( 'name' ) )
				);
				?>
			</p>

			<?php if ( has_nav_menu( 'legal' ) ) : ?>
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'legal',
						'container'      => false,
						'menu_class'     => 'site-footer__legal',
						'depth'          => 1,
						'fallback_cb'    => false,
					)
				);
				?>
			<?php endif; ?>
		</div>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
