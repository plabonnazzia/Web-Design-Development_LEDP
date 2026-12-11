<?php
/**
 * Template tags — small presentation helpers used by the templates.
 *
 * Keeping them here means templates read like prose instead of PHP puzzles.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Menu shown in the header before the owner builds one.
 *
 * Keeps the site navigable instead of printing "no menu assigned". Links point
 * at the archive permalinks when the plugin is active, and at conventional
 * page slugs otherwise.
 */
function shikkha_primary_menu_fallback(): void {
	// phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it
	$courses = get_post_type_archive_link( 'shikkha_course' ) ?: home_url( '/courses/' );
	// phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it
	$teachers = get_post_type_archive_link( 'shikkha_teacher' ) ?: home_url( '/teachers/' );
	// phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it
	$notices = get_post_type_archive_link( 'shikkha_notice' ) ?: home_url( '/notices/' );

	$items = array(
		array(
			'label' => __( 'Home', 'shikkha' ),
			'url'   => home_url( '/' ),
		),
		array(
			'label' => __( 'Courses', 'shikkha' ),
			'url'   => $courses,
		),
		array(
			'label' => __( 'Teachers', 'shikkha' ),
			'url'   => $teachers,
		),
		array(
			'label' => __( 'Notices', 'shikkha' ),
			'url'   => $notices,
		),
		array(
			'label' => __( 'Contact', 'shikkha' ),
			'url'   => home_url( '/contact/' ),
		),
	);

	echo '<ul class="navbar-nav mx-auto mb-2 mb-lg-0">';

	foreach ( $items as $item ) {
		printf(
			'<li class="nav-item"><a class="nav-link" href="%1$s">%2$s</a></li>',
			esc_url( $item['url'] ),
			esc_html( $item['label'] )
		);
	}

	echo '</ul>';
}

/**
 * Print the site title or a custom logo, whichever the owner chose.
 */
function shikkha_brand(): void {
	if ( has_custom_logo() ) {
		the_custom_logo();
		return;
	}

	printf(
		'<a class="shikkha-brand" href="%1$s" rel="home">%2$s</a>',
		esc_url( home_url( '/' ) ),
		esc_html( get_bloginfo( 'name' ) )
	);
}

/**
 * Post meta line: date + optional course level / category.
 */
function shikkha_entry_meta(): void {
	echo '<p class="shikkha-entry-meta small">';

	printf(
		'<time datetime="%1$s">%2$s</time>',
		esc_attr( get_the_date( DATE_W3C ) ),
		esc_html( get_the_date() )
	);

	$terms = get_the_term_list( get_the_ID(), 'shikkha_course_category', ' · ', ', ' );

	if ( $terms && ! is_wp_error( $terms ) ) {
		echo '<span class="shikkha-terms"> · ' . wp_kses_post( $terms ) . '</span>';
	} else {
		$cats = get_the_category_list( ', ' );
		if ( $cats ) {
			echo ' · ' . wp_kses_post( $cats );
		}
	}

	echo '</p>';
}

/**
 * A "NEW" pill for notices published within the last 7 days.
 *
 * Delegates to shikkha_core_is_new() when the plugin is active so the rule has
 * exactly one implementation; falls back to the same 7-day maths otherwise.
 *
 * @param int $post_id Notice post id.
 */
function shikkha_new_badge( int $post_id ): void {
	$meta = (string) get_post_meta( $post_id, '_shikkha_notice_date', true );
	$date = '' !== $meta ? $meta : (string) get_the_date( 'Y-m-d', $post_id );

	$is_new = function_exists( 'shikkha_core_is_new' )
		? shikkha_core_is_new( $date )
		: ( strtotime( $date ) >= strtotime( current_time( 'Y-m-d' ) . ' -7 days' ) );

	if ( ! $is_new ) {
		return;
	}

	printf(
		'<span class="shikkha-badge-new">%1$s<span class="screen-reader-text"> %2$s</span></span>',
		esc_html__( 'NEW', 'shikkha' ),
		esc_html__( '(posted within the last 7 days)', 'shikkha' )
	);
}

/**
 * Pinned marker for a notice.
 *
 * @param int $post_id Notice post id.
 */
function shikkha_pinned_marker( int $post_id ): void {
	if ( ! get_post_meta( $post_id, '_shikkha_pinned', true ) ) {
		return;
	}

	printf(
		'<span class="shikkha-pin" title="%1$s"><span aria-hidden="true">📌</span><span class="screen-reader-text">%1$s</span></span>',
		esc_attr__( 'Pinned notice', 'shikkha' )
	);
}

/**
 * Human-readable course mode label.
 *
 * @param string $mode offline|online|hybrid.
 * @return string
 */
function shikkha_mode_label( string $mode ): string {
	switch ( $mode ) {
		case 'online':
			return __( 'Online', 'shikkha' );
		case 'hybrid':
			return __( 'Hybrid', 'shikkha' );
		case 'offline':
		default:
			return __( 'Offline', 'shikkha' );
	}
}

/**
 * Course facts line: duration + demo fee.
 *
 * @param int $post_id Course post id.
 */
function shikkha_course_facts( int $post_id ): void {
	$fee      = (string) get_post_meta( $post_id, '_shikkha_fee', true );
	$duration = (string) get_post_meta( $post_id, '_shikkha_duration', true );
	$mode     = (string) get_post_meta( $post_id, '_shikkha_mode', true );

	$parts = array();

	if ( '' !== $duration ) {
		/* translators: %s: number of days. */
		$parts[] = sprintf( __( '%s days', 'shikkha' ), $duration );
	}

	if ( '' !== $mode ) {
		$parts[] = shikkha_mode_label( $mode );
	}

	if ( '' !== $fee ) {
		/* translators: %s: demo course fee in BDT. */
		$parts[] = sprintf( __( 'Demo fee: BDT %s', 'shikkha' ), $fee );
	}

	if ( array() === $parts ) {
		return;
	}

	echo '<p class="shikkha-course-facts small">' . esc_html( implode( ' · ', $parts ) ) . '</p>';
}

/**
 * Print a "read more" link with screen-reader context.
 *
 * @param int|null $post_id Post id (defaults to current).
 */
function shikkha_read_more( ?int $post_id = null ): void {
	$post_id = $post_id ?? (int) get_the_ID();

	printf(
		'<a class="btn btn-outline-primary btn-sm" href="%1$s">%2$s<span class="screen-reader-text"> %3$s</span></a>',
		esc_url( (string) get_permalink( $post_id ) ),
		esc_html__( 'Read more', 'shikkha' ),
		sprintf(
			/* translators: %s: post title (screen readers only). */
			esc_html__( 'about %s', 'shikkha' ),
			esc_html( get_the_title( $post_id ) )
		)
	);
}
