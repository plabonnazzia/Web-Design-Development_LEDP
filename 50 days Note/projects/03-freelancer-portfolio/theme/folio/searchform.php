<?php
/**
 * Search form.
 *
 * @package Folio
 */

$folio_uid = wp_unique_id( 'folio-search-' );
?>

<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="<?php echo esc_attr( $folio_uid ); ?>">
		<?php esc_html_e( 'Search this site', 'folio' ); ?>
	</label>
	<input type="search" id="<?php echo esc_attr( $folio_uid ); ?>" class="search-form__field"
		name="s" value="<?php echo esc_attr( get_search_query() ); ?>"
		placeholder="<?php esc_attr_e( 'Search projects and posts…', 'folio' ); ?>" required>
	<button type="submit" class="btn btn--accent btn--sm"><?php esc_html_e( 'Search', 'folio' ); ?></button>
</form>
