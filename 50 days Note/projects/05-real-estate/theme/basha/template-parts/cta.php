<?php
/**
 * Call to action band.
 *
 * @package Basha
 */

$basha_heading = $args['heading'] ?? __( 'Sell or let your property?', 'basha' );
$basha_body    = $args['text'] ?? __( 'The demo agency takes listings in six areas of Chattogram. In a real project this is where the valuation form would go.', 'basha' );
?>
<section class="section section--teal">
	<div class="wrap band">
		<div>
			<h2 class="band__title"><?php echo esc_html( $basha_heading ); ?></h2>
			<p class="band__text"><?php echo esc_html( $basha_body ); ?></p>
		</div>
		<p class="band__actions">
			<a class="btn btn--light" href="<?php echo esc_url( home_url( '/about/' ) ); ?>"><?php esc_html_e( 'About the agency', 'basha' ); ?></a>
			<?php basha_phone_link( 'btn btn--outline-light' ); ?>
		</p>
	</div>
</section>
