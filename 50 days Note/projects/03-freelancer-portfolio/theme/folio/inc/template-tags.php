<?php
/**
 * Template tags for Folio.
 *
 * @package Folio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Brand: custom logo if present, otherwise the name in display type. */
function folio_brand(): void {
	if ( has_custom_logo() ) {
		the_custom_logo();

		return;
	}
	?>
	<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
		<?php bloginfo( 'name' ); ?><span class="brand__dot" aria-hidden="true">.</span>
	</a>
	<?php
}

/** Primary nav with a pages fallback. */
function folio_primary_nav(): void {
	if ( has_nav_menu( 'primary' ) ) {
		wp_nav_menu(
			array(
				'theme_location' => 'primary',
				'container'      => false,
				'menu_class'     => 'nav__list',
				'depth'          => 2,
				'fallback_cb'    => false,
			)
		);

		return;
	}
	?>
	<ul class="nav__list">
		<?php if ( post_type_exists( 'folio_project' ) ) : ?>
			<li class="menu-item">
				<?php // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it ?>
				<a href="<?php echo esc_url( get_post_type_archive_link( 'folio_project' ) ?: home_url( '/' ) ); ?>">
					<?php esc_html_e( 'Work', 'folio' ); ?>
				</a>
			</li>
		<?php endif; ?>
		<?php
		wp_list_pages(
			array(
				'title_li' => '',
				'depth'    => 1,
			)
		);
		?>
	</ul>
	<?php
}

/**
 * A project's facts as a definition list: client, year, role, skills.
 * Values are escaped here so the template stays readable.
 */
function folio_project_facts( int $post_id ): void {
	$client = (string) get_post_meta( $post_id, '_folio_client', true );
	$year   = (string) get_post_meta( $post_id, '_folio_year', true );
	$role   = (string) get_post_meta( $post_id, '_folio_role', true );
	$url    = (string) get_post_meta( $post_id, '_folio_url', true );
	$terms  = get_the_terms( $post_id, 'folio_skill' );
	$skills = ( is_array( $terms ) && $terms ) ? $terms : array();

	if ( ! $client && ! $year && ! $role && ! $skills && ! $url ) {
		return;
	}
	?>
	<dl class="facts">
		<?php if ( $client ) : ?>
			<div class="facts__row">
				<dt><?php esc_html_e( 'Client', 'folio' ); ?></dt>
				<dd><?php echo esc_html( $client ); ?></dd>
			</div>
		<?php endif; ?>

		<?php if ( $role ) : ?>
			<div class="facts__row">
				<dt><?php esc_html_e( 'Role', 'folio' ); ?></dt>
				<dd><?php echo esc_html( $role ); ?></dd>
			</div>
		<?php endif; ?>

		<?php if ( $year ) : ?>
			<div class="facts__row">
				<dt><?php esc_html_e( 'Year', 'folio' ); ?></dt>
				<dd><?php echo esc_html( $year ); ?></dd>
			</div>
		<?php endif; ?>

		<?php if ( $skills ) : ?>
			<div class="facts__row">
				<dt><?php esc_html_e( 'Skills', 'folio' ); ?></dt>
				<dd>
					<ul class="facts__skills">
						<?php foreach ( $skills as $term ) : ?>
							<li><a href="<?php echo esc_url( (string) get_term_link( $term ) ); ?>"><?php echo esc_html( $term->name ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</dd>
			</div>
		<?php endif; ?>

		<?php if ( $url ) : ?>
			<div class="facts__row">
				<dt><?php esc_html_e( 'Live', 'folio' ); ?></dt>
				<dd>
					<a href="<?php echo esc_url( $url ); ?>" rel="noopener noreferrer nofollow" target="_blank">
						<?php
						// The visible text is the host, so the reader knows where it goes.
						echo esc_html( (string) wp_parse_url( $url, PHP_URL_HOST ) );
						?>
						<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'folio' ); ?></span>
					</a>
				</dd>
			</div>
		<?php endif; ?>
	</dl>
	<?php
}

/** Pagination. */
function folio_pagination(): void {
	the_posts_pagination(
		array(
			'mid_size'           => 1,
			'prev_text'          => __( 'Newer', 'folio' ),
			'next_text'          => __( 'Older', 'folio' ),
			'screen_reader_text' => __( 'Posts navigation', 'folio' ),
			'class'              => 'pager',
		)
	);
}
