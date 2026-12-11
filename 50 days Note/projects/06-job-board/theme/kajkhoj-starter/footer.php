<?php
/**
 * Footer.
 *
 * @package Kajkhoj_Starter
 */

?>
</main>

<footer class="site-footer">
	<div class="wrap site-footer__inner">
		<div class="site-footer__col">
			<p class="site-footer__brand"><?php bloginfo( 'name' ); ?></p>
			<p class="site-footer__note">
				<?php esc_html_e( 'A demo job board built for a course project. Every job, company and salary is fictional; nothing here is a real vacancy.', 'kajkhoj-starter' ); ?>
			</p>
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
		</div>

		<div class="site-footer__col">
			<p>
				<?php
				printf(
					/* translators: %s: year. */
					esc_html__( '© %s — demo content', 'kajkhoj-starter' ),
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
