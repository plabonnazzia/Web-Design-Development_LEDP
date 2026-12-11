<?php
/**
 * Entry meta line.
 *
 * @package Sheba
 */

?>
<p class="entry__meta">
	<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>

	<?php if ( get_the_modified_time( 'Ymd' ) !== get_the_time( 'Ymd' ) ) : ?>
		<span aria-hidden="true">·</span>
		<span>
			<?php
			printf(
				/* translators: %s: updated date. */
				esc_html__( 'updated %s', 'sheba' ),
				esc_html( get_the_modified_date() )
			);
			?>
		</span>
	<?php endif; ?>
</p>
