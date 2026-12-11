<?php
/**
 * Doctor card: portrait, department, chamber days, next free slot.
 *
 * @package Sheba
 */

$sheba_id    = get_the_ID();
$sheba_desig = (string) get_post_meta( $sheba_id, '_sheba_designation', true );
$sheba_fee   = (int) get_post_meta( $sheba_id, '_sheba_fee', true );
$sheba_terms = get_the_terms( $sheba_id, 'sheba_department' );
$sheba_next  = function_exists( 'sheba_core_next_free' ) ? sheba_core_next_free( $sheba_id ) : null;
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'card card--doctor' ); ?>>
	<a class="card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( has_post_thumbnail() ) : ?>
			<?php the_post_thumbnail( 'sheba-portrait', array( 'loading' => 'lazy' ) ); ?>
		<?php else : ?>
			<span class="card__placeholder"><?php esc_html_e( 'Doctor photo (demo)', 'sheba' ); ?></span>
		<?php endif; ?>
	</a>

	<div class="card__body">
		<?php if ( is_array( $sheba_terms ) && $sheba_terms ) : ?>
			<p class="card__eyebrow"><?php echo esc_html( $sheba_terms[0]->name ); ?></p>
		<?php endif; ?>

		<h3 class="card__title">
			<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
		</h3>

		<?php if ( '' !== $sheba_desig ) : ?>
			<p class="card__role"><?php echo esc_html( $sheba_desig ); ?></p>
		<?php endif; ?>

		<dl class="mini-facts">
			<div class="mini-facts__row">
				<dt><?php esc_html_e( 'Days', 'sheba' ); ?></dt>
				<dd><?php echo esc_html( function_exists( 'sheba_doctor_days_line' ) ? sheba_doctor_days_line( $sheba_id ) : '' ); ?></dd>
			</div>
			<div class="mini-facts__row">
				<dt><?php esc_html_e( 'Hours', 'sheba' ); ?></dt>
				<dd><?php echo esc_html( function_exists( 'sheba_doctor_hours_line' ) ? sheba_doctor_hours_line( $sheba_id ) : '' ); ?></dd>
			</div>
			<?php if ( $sheba_fee > 0 ) : ?>
				<div class="mini-facts__row">
					<dt><?php esc_html_e( 'Fee', 'sheba' ); ?></dt>
					<dd><?php echo esc_html( '৳' . number_format_i18n( $sheba_fee ) ); ?></dd>
				</div>
			<?php endif; ?>
		</dl>

		<p class="card__slot">
			<?php if ( $sheba_next ) : ?>
				<span class="pill pill--free"><?php esc_html_e( 'Next free', 'sheba' ); ?></span>
				<span class="card__slot-when">
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: date, 2: time. */
							__( '%1$s at %2$s', 'sheba' ),
							wp_date( 'D j M', strtotime( $sheba_next['date'] ) ),
							sheba_core_format_time( $sheba_next['time'] )
						)
					);
					?>
				</span>
			<?php else : ?>
				<span class="pill pill--full"><?php esc_html_e( 'Fully booked', 'sheba' ); ?></span>
			<?php endif; ?>
		</p>

		<a class="link-arrow" href="<?php the_permalink(); ?>"><?php esc_html_e( 'Profile and slots', 'sheba' ); ?></a>
	</div>
</article>
