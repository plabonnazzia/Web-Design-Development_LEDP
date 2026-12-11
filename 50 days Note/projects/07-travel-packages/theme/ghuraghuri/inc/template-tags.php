<?php
/**
 * Template helpers.
 *
 * @package Ghuraghuri
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Logo or wordmark. */
function ghuraghuri_brand(): void {
	if ( has_custom_logo() ) {
		the_custom_logo();

		return;
	}
	?>
	<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
		<span class="brand__mark" aria-hidden="true">⌁</span>
		<span class="brand__name"><?php bloginfo( 'name' ); ?></span>
	</a>
	<?php
}

/** Primary nav with a sensible fallback. */
function ghuraghuri_nav(): void {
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

	$tours = get_post_type_archive_link( 'ghuraghuri_package' );
	?>
	<ul class="nav__list">
		<li><a href="<?php echo esc_url( $tours ? $tours : home_url( '/tours/' ) ); ?>"><?php esc_html_e( 'Tours', 'ghuraghuri' ); ?></a></li>
		<li><a href="<?php echo esc_url( home_url( '/about/' ) ); ?>"><?php esc_html_e( 'About', 'ghuraghuri' ); ?></a></li>
	</ul>
	<?php
}

/** Archive link, wherever the plugin put it. */
function ghuraghuri_tours_url(): string {
	$link = get_post_type_archive_link( 'ghuraghuri_package' );

	return $link ? $link : home_url( '/tours/' );
}

/** Pagination. */
function ghuraghuri_pagination(): void {
	the_posts_pagination(
		array(
			'mid_size'           => 1,
			'prev_text'          => __( 'Previous', 'ghuraghuri' ),
			'next_text'          => __( 'Next', 'ghuraghuri' ),
			'screen_reader_text' => __( 'Page navigation', 'ghuraghuri' ),
		)
	);
}

/** "From ৳12,500" for a tour, or '' if the plugin is off. */
function ghuraghuri_price_line( int $package_id ): string {
	if ( ! function_exists( 'ghuraghuri_from_price' ) ) {
		return '';
	}

	return ghuraghuri_money( ghuraghuri_from_price( $package_id ) );
}

/** The theme's own default hero text. */
function ghuraghuri_hero_title(): string {
	$custom = get_theme_mod( 'ghuraghuri_hero_title', '' );

	return '' !== $custom ? $custom : __( 'Small groups. Long horizons.', 'ghuraghuri' );
}

/** Hero paragraph. */
function ghuraghuri_hero_text(): string {
	$custom = get_theme_mod( 'ghuraghuri_hero_text', '' );

	return '' !== $custom
		? $custom
		: __( 'Sundarbans by launch, the haor in winter, the hill tracts on foot. Fixed departures, honest prices, and a phone number that a human answers.', 'ghuraghuri' );
}
