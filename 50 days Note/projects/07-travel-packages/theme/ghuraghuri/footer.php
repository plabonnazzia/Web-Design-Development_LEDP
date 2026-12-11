<?php
/**
 * Footer.
 *
 * @package Ghuraghuri
 */

?>
</main>

<footer class="site-footer">
	<div class="wrap site-footer__inner">
		<div class="site-footer__brandcol">
			<p class="site-footer__brand"><?php bloginfo( 'name' ); ?></p>
			<p class="site-footer__note">
				<?php esc_html_e( 'A demo tour operator built as project 07 of a 50-day web design course. Every tour, price, date and seat count is fictional, and no money changes hands anywhere in this site.', 'ghuraghuri' ); ?>
			</p>
		</div>

		<div class="site-footer__col">
			<h2 class="site-footer__head"><?php esc_html_e( 'Talk to us', 'ghuraghuri' ); ?></h2>
			<ul class="site-footer__links">
				<li><?php echo esc_html( ghuraghuri_mod( 'ghuraghuri_address', __( 'Agrabad, Chattogram', 'ghuraghuri' ) ) ); ?></li>
				<li><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', ghuraghuri_mod( 'ghuraghuri_phone', '01XXXXXXXXX' ) ) ); ?>"><?php echo esc_html( ghuraghuri_mod( 'ghuraghuri_phone', '01XXXXXXXXX' ) ); ?></a></li>
				<li><a href="mailto:<?php echo esc_attr( antispambot( ghuraghuri_mod( 'ghuraghuri_email', 'hello@example.com' ) ) ); ?>"><?php echo esc_html( antispambot( ghuraghuri_mod( 'ghuraghuri_email', 'hello@example.com' ) ) ); ?></a></li>
			</ul>
		</div>

		<div class="site-footer__col">
			<?php if ( is_active_sidebar( 'footer-1' ) ) : ?>
				<?php dynamic_sidebar( 'footer-1' ); ?>
			<?php elseif ( has_nav_menu( 'footer' ) ) : ?>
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
			<?php endif; ?>

			<p class="site-footer__credit">
				<?php
				printf(
					/* translators: %s: year. */
					esc_html__( '© %s Ghuraghuri (demo)', 'ghuraghuri' ),
					esc_html( wp_date( 'Y' ) )
				);
				?>
			</p>
		</div>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
