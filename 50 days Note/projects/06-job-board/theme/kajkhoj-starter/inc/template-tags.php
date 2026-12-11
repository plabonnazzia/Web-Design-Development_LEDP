<?php
/**
 * Template helpers. Small on purpose.
 *
 * @package Kajkhoj_Starter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Logo or wordmark. */
function kajkhoj_starter_brand(): void {
	if ( has_custom_logo() ) {
		the_custom_logo();

		return;
	}
	?>
	<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
		<span class="brand__dot" aria-hidden="true"></span>
		<span class="brand__name"><?php bloginfo( 'name' ); ?></span>
	</a>
	<?php
}

/** Primary nav, with a fallback that works before a menu exists. */
function kajkhoj_starter_nav(): void {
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

	$jobs = get_post_type_archive_link( 'kajkhoj_job' );
	?>
	<ul class="nav__list">
		<li><a href="<?php echo esc_url( $jobs ? $jobs : home_url( '/jobs/' ) ); ?>"><?php esc_html_e( 'Jobs', 'kajkhoj-starter' ); ?></a></li>
		<li><a href="<?php echo esc_url( home_url( '/post-a-job/' ) ); ?>"><?php esc_html_e( 'Post a job', 'kajkhoj-starter' ); ?></a></li>
	</ul>
	<?php
}

/** Pagination that reads the same everywhere. */
function kajkhoj_starter_pagination(): void {
	the_posts_pagination(
		array(
			'mid_size'           => 1,
			'prev_text'          => __( 'Previous', 'kajkhoj-starter' ),
			'next_text'          => __( 'Next', 'kajkhoj-starter' ),
			'screen_reader_text' => __( 'Page navigation', 'kajkhoj-starter' ),
		)
	);
}

/** Published jobs, for the home page count. */
function kajkhoj_starter_job_count(): int {
	$counts = wp_count_posts( 'kajkhoj_job' );

	return isset( $counts->publish ) ? (int) $counts->publish : 0;
}

/** The link to the board, wherever the plugin put it. */
function kajkhoj_starter_board_url(): string {
	$link = get_post_type_archive_link( 'kajkhoj_job' );

	return $link ? $link : home_url( '/jobs/' );
}
