<?php
/**
 * Search form.
 *
 * @package Basha
 */

$basha_uid = wp_unique_id( 'basha-search-' );
?>
<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="<?php echo esc_attr( $basha_uid ); ?>"><?php esc_html_e( 'Search notes', 'basha' ); ?></label>
	<input type="search" id="<?php echo esc_attr( $basha_uid ); ?>" class="search-form__field" name="s"
		value="<?php echo esc_attr( get_search_query() ); ?>"
		placeholder="<?php esc_attr_e( 'Search notes…', 'basha' ); ?>" required>
	<button type="submit" class="btn btn--primary btn--sm"><?php esc_html_e( 'Search', 'basha' ); ?></button>
</form>
