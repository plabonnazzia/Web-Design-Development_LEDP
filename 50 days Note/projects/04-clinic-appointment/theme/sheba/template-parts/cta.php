<?php
/**
 * Booking call to action, used at the foot of pages.
 *
 * @package Sheba
 */

$sheba_heading = isset( $args['heading'] ) ? $args['heading'] : __( 'Ready to book?', 'sheba' );
$sheba_body    = isset( $args['text'] ) ? $args['text'] : __( 'Pick a doctor, pick a free slot, keep the reference. One patient per slot.', 'sheba' );
?>
<section class="cta">
	<div class="wrap cta__inner">
		<div class="cta__text">
			<h2 class="cta__title"><?php echo esc_html( $sheba_heading ); ?></h2>
			<p class="cta__body"><?php echo esc_html( $sheba_body ); ?></p>
		</div>

		<p class="cta__actions">
			<a class="btn btn--light" href="<?php echo esc_url( home_url( '/#book' ) ); ?>"><?php esc_html_e( 'Book online', 'sheba' ); ?></a>
			<?php sheba_phone_link( 'btn btn--outline-light', false ); ?>
		</p>
	</div>
</section>
