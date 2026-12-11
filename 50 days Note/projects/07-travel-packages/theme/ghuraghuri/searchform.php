<?php
/**
 * Search form.
 *
 * @package Ghuraghuri
 */

$uid = wp_unique_id( 'gh-search-' );
?>
<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="<?php echo esc_attr( $uid ); ?>"><?php esc_html_e( 'Search', 'ghuraghuri' ); ?></label>
	<input type="search" id="<?php echo esc_attr( $uid ); ?>" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Search tours and notes…', 'ghuraghuri' ); ?>" required>
	<button type="submit" class="btn btn--primary btn--sm"><?php esc_html_e( 'Search', 'ghuraghuri' ); ?></button>
</form>
