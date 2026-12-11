<?php
/**
 * Nothing found.
 *
 * @package Kajkhoj_Starter
 */

?>
<div class="notice">
	<h2 class="notice__title"><?php esc_html_e( 'Nothing here', 'kajkhoj-starter' ); ?></h2>
	<p>
		<?php esc_html_e( 'No results. If you were looking for a job, try the board without filters — or post one yourself.', 'kajkhoj-starter' ); ?>
	</p>
	<p>
		<a class="btn btn--primary btn--sm" href="<?php echo esc_url( kajkhoj_starter_board_url() ); ?>"><?php esc_html_e( 'Browse jobs', 'kajkhoj-starter' ); ?></a>
	</p>
</div>
