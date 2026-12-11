<?php
/**
 * Property card. Used by [basha_listings] and by the archive templates.
 *
 * @package Basha
 */

$basha_id = get_the_ID();
?>
<?php
/*
 * No id attribute on purpose: the same property can appear twice on one page
 * (featured row and "just listed"), and duplicate ids are invalid HTML. The card
 * links to the permalink; nothing needs to anchor to it.
 */
?>
<article class="property-card">
	<a class="property-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( has_post_thumbnail() ) : ?>
			<?php the_post_thumbnail( 'basha-card', array( 'loading' => 'lazy' ) ); ?>
		<?php else : ?>
			<span class="property-card__placeholder"><?php esc_html_e( 'Demo listing', 'basha' ); ?></span>
		<?php endif; ?>
		<?php
		if ( function_exists( 'basha_purpose_badge' ) ) {
			echo wp_kses_post( basha_purpose_badge( $basha_id ) );
		}
		?>
	</a>

	<div class="property-card__body">
		<h3 class="property-card__title">
			<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
		</h3>

		<p class="property-card__facts">
			<?php echo esc_html( function_exists( 'basha_facts_line' ) ? basha_facts_line( $basha_id ) : '' ); ?>
		</p>

		<p class="property-card__price">
			<?php
			$basha_price   = (int) get_post_meta( $basha_id, '_basha_price', true );
			$basha_purpose = (string) get_post_meta( $basha_id, '_basha_purpose', true );

			echo esc_html(
				function_exists( 'basha_core_format_price' )
					? basha_core_format_price( $basha_price, $basha_purpose )
					: '৳' . number_format_i18n( $basha_price )
			);
			?>
		</p>

		<?php
		$basha_area_terms = get_the_terms( $basha_id, 'basha_area' );

		if ( is_array( $basha_area_terms ) && $basha_area_terms ) :
			?>
			<p class="property-card__area">
				<a href="<?php echo esc_url( get_term_link( $basha_area_terms[0] ) ); ?>"><?php echo esc_html( $basha_area_terms[0]->name ); ?></a>
			</p>
		<?php endif; ?>
	</div>
</article>
