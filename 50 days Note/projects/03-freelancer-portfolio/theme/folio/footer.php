<?php
/**
 * Footer.
 *
 * @package Folio
 */

?>
</main>

<footer class="site-footer">
	<div class="wrap">
		<div class="site-footer__grid">
			<div class="site-footer__brand">
				<?php folio_brand(); ?>
				<p class="site-footer__text">
					<?php
					echo esc_html(
						get_theme_mod(
							'folio_footer_text',
							__( 'WordPress themes and plugins, built carefully, documented honestly. This is a demo portfolio for a course project.', 'folio' )
						)
					);
					?>
				</p>
			</div>

			<div class="site-footer__col">
				<?php if ( is_active_sidebar( 'footer-1' ) ) : ?>
					<?php dynamic_sidebar( 'footer-1' ); ?>
				<?php else : ?>
					<h2 class="widget__title"><?php esc_html_e( 'Elsewhere', 'folio' ); ?></h2>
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
							<li><a href="<?php echo esc_url( home_url( '/work/' ) ); ?>"><?php esc_html_e( 'Work', 'folio' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/about/' ) ); ?>"><?php esc_html_e( 'About', 'folio' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/#contact' ) ); ?>"><?php esc_html_e( 'Contact', 'folio' ); ?></a></li>
						<?php endif; ?>
					</ul>
				<?php endif; ?>
			</div>

			<div class="site-footer__col">
				<?php if ( is_active_sidebar( 'footer-2' ) ) : ?>
					<?php dynamic_sidebar( 'footer-2' ); ?>
				<?php else : ?>
					<h2 class="widget__title"><?php esc_html_e( 'Say hello', 'folio' ); ?></h2>
					<p class="site-footer__text">
						<a href="mailto:<?php echo esc_attr( get_theme_mod( 'folio_email', 'demo@example.com' ) ); ?>">
							<?php echo esc_html( get_theme_mod( 'folio_email', 'demo@example.com' ) ); ?>
						</a>
					</p>
					<p class="site-footer__text">
						<?php echo esc_html( get_theme_mod( 'folio_location', __( 'Chattogram, Bangladesh (demo)', 'folio' ) ) ); ?>
					</p>
				<?php endif; ?>
			</div>
		</div>

		<div class="site-footer__bottom">
			<p>
				<?php
				printf(
					/* translators: 1: year, 2: site name. */
					esc_html__( '© %1$s %2$s — demo content, no real client.', 'folio' ),
					esc_html( wp_date( 'Y' ) ),
					esc_html( get_bloginfo( 'name' ) )
				);
				?>
			</p>
			<p class="site-footer__top">
				<a href="#top"><?php esc_html_e( 'Back to top', 'folio' ); ?></a>
			</p>
		</div>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
