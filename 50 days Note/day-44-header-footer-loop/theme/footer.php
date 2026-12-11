<?php
/**
 * Site footer — day 44.
 *
 * Widget areas are guarded with is_active_sidebar() so an empty footer never
 * leaves an empty column. wp_footer() is mandatory.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
</div><!-- #content -->

<footer class="site-footer" role="contentinfo">
	<div class="container">
		<div class="row g-4">

			<div class="col-md-4">
				<h2 class="footer-heading"><?php bloginfo( 'name' ); ?></h2>
				<p class="footer-about">
					<?php
					$description = get_bloginfo( 'description', 'display' );
					if ( $description ) {
						echo esc_html( $description );
					} else {
						esc_html_e( 'Demo coaching-centre site built during a web design course.', 'shikkha' );
					}
					?>
				</p>
				<p class="footer-note">
					<?php esc_html_e( 'Demo site — no real institution is represented.', 'shikkha' ); ?>
				</p>
			</div>

			<?php if ( is_active_sidebar( 'footer-1' ) ) : ?>
				<div class="col-md-4 footer-widgets">
					<?php dynamic_sidebar( 'footer-1' ); ?>
				</div>
			<?php endif; ?>

			<div class="col-md-4">
				<?php if ( has_nav_menu( 'footer' ) ) : ?>
					<nav aria-label="<?php esc_attr_e( 'Footer navigation', 'shikkha' ); ?>">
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
		</div>

		<p class="footer-legal">
			<?php
			printf(
				/* translators: 1: current year, 2: site name. */
				esc_html__( '© %1$s %2$s. Demo content only.', 'shikkha' ),
				esc_html( gmdate( 'Y' ) ),
				esc_html( get_bloginfo( 'name' ) )
			);
			?>
		</p>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
