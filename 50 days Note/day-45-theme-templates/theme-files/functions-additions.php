<?php
/**
 * Day 45 additions — append to the theme's functions.php.
 *
 * Three small hooks that make the new templates behave:
 *   1. excerpt length/ellipsis for cards
 *   2. ordering + count for the notice archive (day 39's content plan)
 *   3. no comments on pages, even if the Discussion settings allow them
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 1. Shorter excerpts — cards need two lines, not five.
 */
function shikkha_excerpt_length( int $length ): int {
	return is_admin() ? $length : 24;
}
add_filter( 'excerpt_length', 'shikkha_excerpt_length' );

function shikkha_excerpt_more( string $more ): string {
	return is_admin() ? $more : '…';
}
add_filter( 'excerpt_more', 'shikkha_excerpt_more' );

/**
 * 2. Notice archive ordering.
 *
 * `pre_get_posts` changes the MAIN query, so pagination, template hierarchy and
 * feeds all stay consistent. The is_admin() guard is not optional: without it the
 * dashboard list re-orders itself and confuses editors.
 */
function shikkha_pre_get_posts( WP_Query $query ): void {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}

	if ( $query->is_post_type_archive( 'shikkha_notice' ) ) {
		$query->set( 'posts_per_page', 10 );
		$query->set( 'orderby', 'date' );
		$query->set( 'order', 'DESC' );
	}

	// Course archive: show all published courses, newest first
	if ( $query->is_post_type_archive( 'shikkha_course' ) ) {
		$query->set( 'posts_per_page', 12 );
	}

	// Keep search results focused on the site's real content types
	if ( $query->is_search() ) {
		$query->set( 'post_type', array( 'post', 'page', 'shikkha_course', 'shikkha_notice' ) );
	}
}
add_action( 'pre_get_posts', 'shikkha_pre_get_posts' );

/**
 * 3. Comments off on pages (pages are not a discussion surface here).
 */
function shikkha_comments_open( bool $open, int $post_id ): bool {
	if ( 'page' === get_post_type( $post_id ) ) {
		return false;
	}
	return $open;
}
add_filter( 'comments_open', 'shikkha_comments_open', 10, 2 );

/**
 * 4. Password-protected posts keep their template but hide the loop content.
 *    (Small detail that templates often forget.)
 */
function shikkha_hide_protected_excerpt( string $excerpt ): string {
	if ( post_password_required() ) {
		return esc_html__( 'This entry is password protected.', 'shikkha' );
	}
	return $excerpt;
}
add_filter( 'the_excerpt', 'shikkha_hide_protected_excerpt' );
