<?php
/**
 * Footer: three widget columns with sensible fallbacks, then the legal line.
 *
 * The fallbacks matter — an empty widget area on a fresh install would leave
 * three blank columns. Each column falls back to information a restaurant
 * actually needs: hours, address, and the phone number.
 *
 * @package Swad
 */

?>
</main><!-- /#main -->

<footer class="site-footer">
	<div class="wrap">
		<div class="site-footer__grid">
			<div class="site-footer__col">
				<?php if ( is_active_sidebar( 'footer-1' ) ) : ?>
					<?php dynamic_sidebar( 'footer-1' ); ?>
				<?php else : ?>
					<h2 class="widget__title"><?php esc_html_e( 'Find us', 'swad' ); ?></h2>
					<p class="site-footer__text">
						<?php echo esc_html( get_theme_mod( 'swad_address', __( 'Demo Plaza, Agrabad, Chattogram (demo address)', 'swad' ) ) ); ?>
					</p>
					<p class="site-footer__text">
						<a href="tel:<?php echo esc_attr( get_theme_mod( 'swad_phone', '01XXXXXXXXX' ) ); ?>">
							<?php echo esc_html( get_theme_mod( 'swad_phone', '01XXXXXXXXX' ) ); ?>
						</a>
					</p>
				<?php endif; ?>
			</div>

			<div class="site-footer__col">
				<?php if ( is_active_sidebar( 'footer-2' ) ) : ?>
					<?php dynamic_sidebar( 'footer-2' ); ?>
				<?php elseif ( function_exists( 'swad_core_hours_row' ) ) : ?>
					<h2 class="widget__title"><?php esc_html_e( 'Opening hours', 'swad' ); ?></h2>
					<ul class="site-footer__hours">
						<?php foreach ( swad_core_week_order() as $day ) : ?>
							<li<?php echo $day === swad_core_today_index() ? ' class="is-today"' : ''; ?>>
								<span><?php echo esc_html( wp_date( 'D', strtotime( 'sunday +' . $day . ' days' ) ) ); ?></span>
								<span><?php echo esc_html( swad_core_hours_row( $day ) ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>

			<div class="site-footer__col">
				<?php if ( is_active_sidebar( 'footer-3' ) ) : ?>
					<?php dynamic_sidebar( 'footer-3' ); ?>
				<?php else : ?>
					<h2 class="widget__title"><?php esc_html_e( 'Follow', 'swad' ); ?></h2>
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
							<li><a href="<?php echo esc_url( home_url( '/menu/' ) ); ?>"><?php esc_html_e( 'Our menu', 'swad' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/about/' ) ); ?>"><?php esc_html_e( 'About us', 'swad' ); ?></a></li>
						<?php endif; ?>
					</ul>
					<p class="site-footer__note">
						<?php esc_html_e( 'This is a demo site built as a course project. No real restaurant, no real bookings.', 'swad' ); ?>
					</p>
				<?php endif; ?>
			</div>
		</div>

		<div class="site-footer__bottom">
			<p class="site-footer__copy">
				<?php
				printf(
					/* translators: 1: current year, 2: site name. */
					esc_html__( '© %1$s %2$s. All rights reserved (demo).', 'swad' ),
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
