<?php
/**
 * Site footer.
 *
 * @package Shikkha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Close the <main> opened in header.php — one place owns the open/close pair.
?>
</main><!-- #main -->

<footer class="site-footer" role="contentinfo">
	<div class="container">
		<div class="row g-4">

			<div class="col-lg-4">
				<h2 class="footer-heading"><?php bloginfo( 'name' ); ?></h2>
				<p class="footer-about">
					<?php
					$description = get_bloginfo( 'description', 'display' );
					echo esc_html( $description ? $description : __( 'Demo coaching-centre site.', 'shikkha' ) );
					?>
				</p>

				<?php if ( is_active_sidebar( 'footer-1' ) ) : ?>
					<div class="footer-widgets">
						<?php dynamic_sidebar( 'footer-1' ); ?>
					</div>
				<?php endif; ?>
			</div>

			<div class="col-lg-4">
				<?php if ( has_nav_menu( 'footer' ) ) : ?>
					<nav aria-label="<?php esc_attr_e( 'Footer navigation', 'shikkha' ); ?>">
						<h2 class="footer-heading h6 text-uppercase">
							<?php esc_html_e( 'Quick links', 'shikkha' ); ?>
						</h2>
						<?php
						wp_nav_menu(
							array(
								'theme_location' => 'footer',
								'container'      => false,
								'menu_class'     => 'footer-menu list-unstyled',
								'depth'          => 1,
							)
						);
						?>
					</nav>
				<?php endif; ?>

				<?php if ( is_active_sidebar( 'footer-2' ) ) : ?>
					<div class="footer-widgets">
						<?php dynamic_sidebar( 'footer-2' ); ?>
					</div>
				<?php endif; ?>
			</div>

			<div class="col-lg-4">
				<h2 class="footer-heading h6 text-uppercase">
					<?php esc_html_e( 'Contact (dummy)', 'shikkha' ); ?>
				</h2>
				<address class="footer-contact">
					<?php esc_html_e( 'Demo Plaza, Agrabad, Chattogram', 'shikkha' ); ?><br>
					<a href="tel:+8801XXXXXXXXX">01XXXXXXXXX</a><br>
					<a href="mailto:demo@example.com">demo@example.com</a>
				</address>

				<?php if ( is_active_sidebar( 'footer-3' ) ) : ?>
					<div class="footer-widgets">
						<?php dynamic_sidebar( 'footer-3' ); ?>
					</div>
				<?php endif; ?>
			</div>
		</div>

		<div class="footer-bottom">
			<p class="footer-note">
				<?php echo wp_kses_post( shikkha_option( 'footer_note' ) ); ?>
			</p>

			<p class="footer-legal">
				<?php
				printf(
					/* translators: 1: current year, 2: site name. */
					esc_html__( '© %1$s %2$s. Built for a course portfolio; demo content only.', 'shikkha' ),
					esc_html( gmdate( 'Y' ) ),
					esc_html( get_bloginfo( 'name' ) )
				);
				?>
			</p>

			<?php if ( has_nav_menu( 'legal' ) ) : ?>
				<nav class="footer-legal-links" aria-label="<?php esc_attr_e( 'Legal', 'shikkha' ); ?>">
					<?php
					wp_nav_menu(
						array(
							'theme_location' => 'legal',
							'container'      => false,
							'menu_class'     => 'list-inline mb-0',
							'depth'          => 1,
						)
					);
					?>
				</nav>
			<?php endif; ?>
		</div>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
