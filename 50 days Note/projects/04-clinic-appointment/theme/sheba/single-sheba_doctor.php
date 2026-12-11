<?php
/**
 * A doctor's profile: photo, facts, chamber days and a booking shortcut.
 *
 * @package Sheba
 */

get_header();

while ( have_posts() ) :
	the_post();

	$sheba_id    = get_the_ID();
	$sheba_desig = (string) get_post_meta( $sheba_id, '_sheba_designation', true );
	$sheba_fee   = (int) get_post_meta( $sheba_id, '_sheba_fee', true );
	$sheba_terms = get_the_terms( $sheba_id, 'sheba_department' );
	$sheba_next  = function_exists( 'sheba_core_next_free' ) ? sheba_core_next_free( $sheba_id ) : null;
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'doctor' ); ?>>
		<div class="wrap doctor__grid">
			<div class="doctor__photo">
				<?php if ( has_post_thumbnail() ) : ?>
					<?php the_post_thumbnail( 'sheba-portrait', array( 'fetchpriority' => 'high' ) ); ?>
				<?php else : ?>
					<div class="doctor__photo-placeholder" aria-hidden="true">
						<span><?php esc_html_e( 'No photo', 'sheba' ); ?></span>
					</div>
				<?php endif; ?>
			</div>

			<div class="doctor__body">
				<nav class="crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'sheba' ); ?>">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'sheba' ); ?></a>
					<span aria-hidden="true">/</span>
					<?php // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it ?>
					<a href="<?php echo esc_url( get_post_type_archive_link( 'sheba_doctor' ) ?: home_url( '/doctors/' ) ); ?>">
						<?php esc_html_e( 'Doctors', 'sheba' ); ?>
					</a>
				</nav>

				<?php if ( is_array( $sheba_terms ) && $sheba_terms ) : ?>
					<p class="doctor__dept"><?php echo esc_html( $sheba_terms[0]->name ); ?></p>
				<?php endif; ?>

				<h1 class="doctor__name"><?php the_title(); ?></h1>

				<?php if ( '' !== $sheba_desig ) : ?>
					<p class="doctor__designation"><?php echo esc_html( $sheba_desig ); ?></p>
				<?php endif; ?>

				<dl class="facts">
					<?php if ( function_exists( 'sheba_core_doctor_days' ) ) : ?>
						<div class="facts__row">
							<dt><?php esc_html_e( 'Clinic days', 'sheba' ); ?></dt>
							<dd><?php echo esc_html( sheba_doctor_days_line( $sheba_id ) ); ?></dd>
						</div>
						<div class="facts__row">
							<dt><?php esc_html_e( 'Hours', 'sheba' ); ?></dt>
							<dd><?php echo esc_html( sheba_doctor_hours_line( $sheba_id ) ); ?></dd>
						</div>
					<?php endif; ?>

					<?php if ( $sheba_fee > 0 ) : ?>
						<div class="facts__row">
							<dt><?php esc_html_e( 'Fee', 'sheba' ); ?></dt>
							<dd><?php echo esc_html( '৳' . number_format_i18n( $sheba_fee ) ); ?></dd>
						</div>
					<?php endif; ?>

					<?php if ( $sheba_next ) : ?>
						<div class="facts__row">
							<dt><?php esc_html_e( 'Next free', 'sheba' ); ?></dt>
							<dd>
								<?php
								echo esc_html(
									sprintf(
										/* translators: 1: date, 2: time. */
										__( '%1$s at %2$s', 'sheba' ),
										wp_date( 'j M Y', strtotime( $sheba_next['date'] ) ),
										sheba_core_format_time( $sheba_next['time'] )
									)
								);
								?>
							</dd>
						</div>
					<?php endif; ?>
				</dl>

				<div class="prose">
					<?php the_content(); ?>
				</div>

				<p class="doctor__actions">
					<a class="btn btn--primary" href="<?php echo esc_url( add_query_arg( 'doctor', $sheba_id, home_url( '/#book' ) ) ); ?>">
						<?php esc_html_e( 'Book with this doctor', 'sheba' ); ?>
					</a>
					<a class="btn btn--ghost" href="<?php echo esc_url( home_url( '/#book' ) ); ?>">
						<?php esc_html_e( 'See all slots', 'sheba' ); ?>
					</a>
				</p>
			</div>
		</div>
	</article>

	<?php
	// Other doctors in the same department.
	$sheba_ids = ( is_array( $sheba_terms ) && $sheba_terms ) ? wp_list_pluck( $sheba_terms, 'term_id' ) : array();

	if ( $sheba_ids && function_exists( 'sheba_core_slots' ) ) {
		$sheba_more = new WP_Query(
			array(
				'post_type'      => 'sheba_doctor',
				'posts_per_page' => 3,
				'post__not_in'   => array( $sheba_id ),
				'no_found_rows'  => true,
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'taxonomy' => 'sheba_department',
						'field'    => 'term_id',
						'terms'    => $sheba_ids,
					),
				),
			)
		);

		if ( $sheba_more->have_posts() ) {
			echo '<section class="section section--tight"><div class="wrap">';
			echo '<h2 class="section__title">' . esc_html__( 'Also in this department', 'sheba' ) . '</h2>';
			echo '<div class="card-grid">';

			while ( $sheba_more->have_posts() ) {
				$sheba_more->the_post();
				get_template_part( 'template-parts/content', 'doctor' );
			}

			echo '</div></div></section>';
			wp_reset_postdata();
		}
	}
endwhile;

get_footer();
