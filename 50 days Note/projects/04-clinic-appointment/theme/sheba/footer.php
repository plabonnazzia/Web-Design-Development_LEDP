<?php
/**
 * Footer with three columns and a legal line.
 *
 * @package Sheba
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
					<h2 class="widget__title"><?php esc_html_e( 'The clinic', 'sheba' ); ?></h2>
					<p class="site-footer__text">
						<?php echo esc_html( get_theme_mod( 'sheba_address', __( 'Demo Plaza, Agrabad, Chattogram (demo address)', 'sheba' ) ) ); ?>
					</p>
					<p class="site-footer__text">
						<?php echo esc_html( get_theme_mod( 'sheba_hours', __( 'Sat–Thu, 9:00 am – 8:00 pm', 'sheba' ) ) ); ?>
					</p>
				<?php endif; ?>
			</div>

			<div class="site-footer__col">
				<?php if ( is_active_sidebar( 'footer-2' ) ) : ?>
					<?php dynamic_sidebar( 'footer-2' ); ?>
				<?php else : ?>
					<h2 class="widget__title"><?php esc_html_e( 'Appointments', 'sheba' ); ?></h2>
					<p class="site-footer__text">
						<?php
						printf(
							/* translators: %s: phone number. */
							esc_html__( 'Call %s or book online. Emergencies: go to the nearest hospital, not to us.', 'sheba' ),
							esc_html( get_theme_mod( 'sheba_phone', '01XXXXXXXXX' ) )
						);
						?>
					</p>
					<p class="site-footer__text">
						<a href="<?php echo esc_url( home_url( '/#book' ) ); ?>"><?php esc_html_e( 'Book online', 'sheba' ); ?></a>
					</p>
				<?php endif; ?>
			</div>

			<div class="site-footer__col">
				<?php if ( is_active_sidebar( 'footer-3' ) ) : ?>
					<?php dynamic_sidebar( 'footer-3' ); ?>
				<?php else : ?>
					<h2 class="widget__title"><?php esc_html_e( 'More', 'sheba' ); ?></h2>
					<ul class="site-footer__links">
						<?php if ( has_nav_menu( 'footer' ) ) : ?>
							<?php
							wp_nav_menu(
								array(
									'theme_location' => 'footer',
									'container'      => false,
									'menu_class'     => 'site-footer__links',
									'depth'          => 1,
									'fallback_cb'    => false,
								)
							);
							?>
						<?php else : ?>
							<li><a href="<?php echo esc_url( home_url( '/doctors/' ) ); ?>"><?php esc_html_e( 'Our doctors', 'sheba' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/about/' ) ); ?>"><?php esc_html_e( 'About the clinic', 'sheba' ); ?></a></li>
						<?php endif; ?>
					</ul>
					<p class="site-footer__note">
						<?php esc_html_e( 'Demo site for a course project. No real clinic, no real doctor, no medical advice.', 'sheba' ); ?>
					</p>
				<?php endif; ?>
			</div>
		</div>

		<div class="site-footer__bottom">
			<p>
				<?php
				printf(
					/* translators: 1: year, 2: site name. */
					esc_html__( '© %1$s %2$s — demo content', 'sheba' ),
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
