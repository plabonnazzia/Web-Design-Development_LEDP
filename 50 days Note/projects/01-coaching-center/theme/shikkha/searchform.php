<?php
/**
 * Search form.
 *
 * @package Shikkha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shikkha_search_id = 'shikkha-search-' . wp_unique_id();
?>
<form role="search" method="get" class="search-form"
		action="<?php echo esc_url( home_url( '/' ) ); ?>">

	<label class="screen-reader-text" for="<?php echo esc_attr( $shikkha_search_id ); ?>">
		<?php esc_html_e( 'Search this site', 'shikkha' ); ?>
	</label>

	<div class="input-group">
		<input type="search"
				id="<?php echo esc_attr( $shikkha_search_id ); ?>"
				class="form-control search-field"
				name="s"
				value="<?php echo esc_attr( get_search_query() ); ?>"
				placeholder="<?php esc_attr_e( 'Search courses, notices…', 'shikkha' ); ?>"
				autocomplete="off">

		<button class="btn btn-primary" type="submit">
			<?php esc_html_e( 'Search', 'shikkha' ); ?>
		</button>
	</div>
</form>
