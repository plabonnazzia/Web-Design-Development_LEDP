<?php
/**
 * A job card, in a list.
 *
 * @package Kajkhoj_Starter
 */

$kj_id      = get_the_ID();
$kj_closed  = function_exists( 'kajkhoj_is_expired' ) && ( kajkhoj_is_expired( $kj_id ) || 'kajkhoj_expired' === get_post_status( $kj_id ) );
$kj_company = (string) get_post_meta( $kj_id, '_kajkhoj_company', true );
$kj_locs    = get_the_terms( $kj_id, 'kajkhoj_location' );
$kj_types   = get_the_terms( $kj_id, 'kajkhoj_type' );
$kj_remote  = '1' === (string) get_post_meta( $kj_id, '_kajkhoj_remote', true );
?>
<article id="job-<?php echo esc_attr( (string) $kj_id ); ?>" <?php post_class( 'job-card' . ( $kj_closed ? ' job-card--closed' : '' ) ); ?>>
	<div class="job-card__main">
		<h2 class="job-card__title">
			<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
		</h2>

		<p class="job-card__org">
			<?php if ( '' !== $kj_company ) : ?>
				<strong><?php echo esc_html( $kj_company ); ?></strong>
			<?php endif; ?>

			<?php if ( is_array( $kj_locs ) && $kj_locs ) : ?>
				<span class="job-card__loc"><?php echo esc_html( $kj_locs[0]->name ); ?></span>
			<?php endif; ?>

			<?php if ( $kj_remote ) : ?>
				<span class="job-card__loc"><?php esc_html_e( 'Remote-friendly', 'kajkhoj-starter' ); ?></span>
			<?php endif; ?>
		</p>

		<p class="job-card__snippet"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( get_the_excerpt() ), 28 ) ); ?></p>

		<p class="job-card__tags">
			<?php if ( is_array( $kj_types ) && $kj_types ) : ?>
				<span class="tag"><?php echo esc_html( $kj_types[0]->name ); ?></span>
			<?php endif; ?>

			<?php if ( function_exists( 'kajkhoj_salary_line' ) ) : ?>
				<span class="job-card__pay"><?php echo esc_html( kajkhoj_salary_line( $kj_id ) ); ?></span>
			<?php endif; ?>
		</p>
	</div>

	<div class="job-card__aside">
		<?php if ( $kj_closed ) : ?>
			<span class="badge badge--closed"><?php esc_html_e( 'Closed', 'kajkhoj-starter' ); ?></span>
		<?php else : ?>
			<?php if ( function_exists( 'kajkhoj_days_left' ) ) : ?>
				<?php $kj_left = kajkhoj_days_left( $kj_id ); ?>
				<?php if ( null !== $kj_left ) : ?>
					<span class="badge badge--<?php echo esc_attr( $kj_left <= 3 ? 'soon' : 'open' ); ?>">
						<?php
						printf(
							/* translators: %d: days left. */
							esc_html( _n( '%d day left', '%d days left', $kj_left, 'kajkhoj-starter' ) ),
							esc_html( (string) $kj_left )
						);
						?>
					</span>
				<?php endif; ?>
			<?php endif; ?>
		<?php endif; ?>

		<p class="job-card__deadline"><?php echo esc_html( function_exists( 'kajkhoj_deadline_line' ) ? kajkhoj_deadline_line( $kj_id ) : '' ); ?></p>
	</div>
</article>
