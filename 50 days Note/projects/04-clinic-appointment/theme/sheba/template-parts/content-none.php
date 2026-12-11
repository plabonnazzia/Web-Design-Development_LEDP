<?php
/**
 * Empty result.
 *
 * @package Sheba
 */

?>
<div class="empty">
	<h2 class="empty__title"><?php esc_html_e( 'Nothing matched', 'sheba' ); ?></h2>
	<p class="empty__text">
		<?php esc_html_e( 'Try a department name, a doctor, or a broader phrase. Search looks at doctors and health notes.', 'sheba' ); ?>
	</p>
	<div class="empty__form"><?php get_search_form(); ?></div>
</div>
