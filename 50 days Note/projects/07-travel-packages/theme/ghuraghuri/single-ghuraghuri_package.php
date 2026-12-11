<?php
/**
 * A single tour: fact strip, itinerary, calendar, quote form, fine print.
 *
 * @package Ghuraghuri
 */

get_header();

while ( have_posts() ) :
	the_post();

	$tour_id = get_the_ID();
	$regions = get_the_terms( $tour_id, 'ghuraghuri_region' );
	$styles  = get_the_terms( $tour_id, 'ghuraghuri_style' );
	$next    = function_exists( 'ghuraghuri_next_departure' ) ? ghuraghuri_next_departure( $tour_id ) : '';
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'tour' ); ?>>
		<header class="tour__head">
			<div class="wrap">
				<p class="crumbs">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'ghuraghuri' ); ?></a>
					<span aria-hidden="true">/</span>
					<a href="<?php echo esc_url( ghuraghuri_tours_url() ); ?>"><?php esc_html_e( 'Tours', 'ghuraghuri' ); ?></a>
					<?php if ( is_array( $regions ) && $regions ) : ?>
						<span aria-hidden="true">/</span>
						<a href="<?php echo esc_url( get_term_link( $regions[0] ) ); ?>"><?php echo esc_html( $regions[0]->name ); ?></a>
					<?php endif; ?>
				</p>

				<h1 class="tour__title"><?php the_title(); ?></h1>

				<?php if ( function_exists( 'ghuraghuri_fact' ) ) : ?>
					<p class="tour__summary"><?php echo esc_html( (string) ghuraghuri_fact( $tour_id, 'summary' ) ); ?></p>

					<ul class="tour__facts">
						<li><strong><?php esc_html_e( 'Length', 'ghuraghuri' ); ?></strong> <?php echo esc_html( ghuraghuri_length_line( $tour_id ) ); ?></li>
						<li><strong><?php esc_html_e( 'From', 'ghuraghuri' ); ?></strong> <?php echo esc_html( ghuraghuri_money( ghuraghuri_from_price( $tour_id ) ) ); ?> <?php esc_html_e( 'per adult', 'ghuraghuri' ); ?></li>
						<li><strong><?php esc_html_e( 'Starts', 'ghuraghuri' ); ?></strong> <?php echo esc_html( (string) ghuraghuri_fact( $tour_id, 'starts_city' ) ); ?></li>
						<?php if ( '' !== $next ) : ?>
							<li><strong><?php esc_html_e( 'Next departure', 'ghuraghuri' ); ?></strong> <?php echo esc_html( ghuraghuri_date( $next ) ); ?></li>
						<?php endif; ?>
						<li><strong><?php esc_html_e( 'Group', 'ghuraghuri' ); ?></strong>
							<?php
							printf(
								/* translators: 1: minimum, 2: maximum. */
								esc_html__( '%1$d–%2$d travellers', 'ghuraghuri' ),
								(int) ghuraghuri_fact( $tour_id, 'min_group' ),
								(int) ghuraghuri_fact( $tour_id, 'max_group' )
							);
							?>
						</li>
					</ul>

					<?php if ( is_array( $styles ) && $styles ) : ?>
						<p class="tour__styles">
							<?php foreach ( $styles as $style ) : ?>
								<a class="tag" href="<?php echo esc_url( get_term_link( $style ) ); ?>"><?php echo esc_html( $style->name ); ?></a>
							<?php endforeach; ?>
						</p>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		</header>

		<div class="wrap tour__body">
			<div class="tour__main">
				<div class="prose"><?php the_content(); ?></div>

				<?php if ( function_exists( 'ghuraghuri_get_itinerary' ) && ghuraghuri_get_itinerary( $tour_id ) ) : ?>
					<section class="tour__section">
						<h2 class="tour__section-title"><?php esc_html_e( 'Day by day', 'ghuraghuri' ); ?></h2>
						<?php echo do_shortcode( '[ghuraghuri_itinerary]' ); ?>
					</section>
				<?php endif; ?>

				<?php if ( function_exists( 'ghuraghuri_get_lists' ) ) : ?>
					<section class="tour__section">
						<h2 class="tour__section-title"><?php esc_html_e( 'The money', 'ghuraghuri' ); ?></h2>
						<?php echo do_shortcode( '[ghuraghuri_includes]' ); ?>
					</section>
				<?php endif; ?>
			</div>

			<aside class="tour__side">
				<?php if ( function_exists( 'ghuraghuri_get_departures' ) ) : ?>
					<div class="panel" id="dates">
						<h2 class="panel__title"><?php esc_html_e( 'Departure dates', 'ghuraghuri' ); ?></h2>
						<?php echo do_shortcode( '[ghuraghuri_departures limit="8"]' ); ?>
					</div>
				<?php endif; ?>

				<?php if ( shortcode_exists( 'ghuraghuri_quote' ) ) : ?>
					<?php echo do_shortcode( '[ghuraghuri_quote]' ); ?>
				<?php endif; ?>
			</aside>
		</div>
	</article>
	<?php
endwhile;

get_footer();
