<?php
/**
 * Search form.
 *
 * @package Sheba
 */

$sheba_uid = wp_unique_id( 'sheba-search-' );
?>

<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="<?php echo esc_attr( $sheba_uid ); ?>">
		<?php esc_html_e( 'Search this site', 'sheba' ); ?>
	</label>
	<input type="search" id="<?php echo esc_attr( $sheba_uid ); ?>" class="search-form__field"
		name="s" value="<?php echo esc_attr( get_search_query() ); ?>"
		placeholder="<?php esc_attr_e( 'Search doctors and notes…', 'sheba' ); ?>" required>
	<button type="submit" class="btn btn--primary btn--sm"><?php esc_html_e( 'Search', 'sheba' ); ?></button>
</form>
