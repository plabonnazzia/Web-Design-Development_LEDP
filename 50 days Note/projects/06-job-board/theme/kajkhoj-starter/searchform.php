<?php
/**
 * Search form.
 *
 * @package Kajkhoj_Starter
 */

$uid = wp_unique_id( 'kj-search-' );
?>
<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="<?php echo esc_attr( $uid ); ?>"><?php esc_html_e( 'Search', 'kajkhoj-starter' ); ?></label>
	<input type="search" id="<?php echo esc_attr( $uid ); ?>" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Search jobs and notes…', 'kajkhoj-starter' ); ?>" required>
	<button type="submit" class="btn btn--primary btn--sm"><?php esc_html_e( 'Search', 'kajkhoj-starter' ); ?></button>
</form>
