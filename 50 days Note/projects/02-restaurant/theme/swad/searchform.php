<?php
/**
 * Search form. The label is visible-for-screen-readers only, but it exists —
 * a placeholder is not a label.
 *
 * @package Swad
 */

$swad_unique = wp_unique_id( 'search-form-' );
?>

<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="<?php echo esc_attr( $swad_unique ); ?>">
		<?php esc_html_e( 'Search this site', 'swad' ); ?>
	</label>

	<input type="search"
		id="<?php echo esc_attr( $swad_unique ); ?>"
		class="search-form__field"
		name="s"
		value="<?php echo esc_attr( get_search_query() ); ?>"
		placeholder="<?php esc_attr_e( 'Search dishes, news…', 'swad' ); ?>"
		required>

	<button type="submit" class="btn btn--primary btn--sm search-form__submit">
		<?php esc_html_e( 'Search', 'swad' ); ?>
	</button>
</form>
