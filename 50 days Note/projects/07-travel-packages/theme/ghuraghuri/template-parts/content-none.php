<?php
/**
 * Nothing found.
 *
 * @package Ghuraghuri
 */

?>
<div class="notice">
	<h2 class="notice__title"><?php esc_html_e( 'Nothing on the calendar', 'ghuraghuri' ); ?></h2>
	<p><?php esc_html_e( 'No tours match that. Try a different month, or clear the filters and browse everything.', 'ghuraghuri' ); ?></p>
	<p><a class="btn btn--primary btn--sm" href="<?php echo esc_url( ghuraghuri_tours_url() ); ?>"><?php esc_html_e( 'All tours', 'ghuraghuri' ); ?></a></p>
</div>
