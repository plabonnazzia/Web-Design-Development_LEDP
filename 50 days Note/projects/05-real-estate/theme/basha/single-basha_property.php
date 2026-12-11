<?php
/**
 * One property: facts, description, viewing form, similar listings.
 *
 * @package Basha
 */

get_header();

while ( have_posts() ) :
	the_post();

	$basha_id      = get_the_ID();
	$basha_price   = (int) get_post_meta( $basha_id, '_basha_price', true );
	$basha_purpose = (string) get_post_meta( $basha_id, '_basha_purpose', true );
	$basha_ref     = (string) get_post_meta( $basha_id, '_basha_reference', true );
	$basha_psf     = function_exists( 'basha_core_price_per_sqft' ) ? basha_core_price_per_sqft( $basha_id ) : 0.0;
	$basha_areas   = get_the_terms( $basha_id, 'basha_area' );
	$basha_types   = get_the_terms( $basha_id, 'basha_type' );
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'property' ); ?>>
		<header class="property__head">
			<div class="wrap">
				<nav class="crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'basha' ); ?>">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'basha' ); ?></a>
					<span aria-hidden="true">/</span>
					<a href="<?php echo esc_url( basha_archive_url() ); ?>"><?php esc_html_e( 'Properties', 'basha' ); ?></a>
					<?php if ( is_array( $basha_areas ) && $basha_areas ) : ?>
						<span aria-hidden="true">/</span>
						<a href="<?php echo esc_url( get_term_link( $basha_areas[0] ) ); ?>"><?php echo esc_html( $basha_areas[0]->name ); ?></a>
					<?php endif; ?>
				</nav>

				<div class="property__titles">
					<div>
						<?php
						if ( function_exists( 'basha_purpose_badge' ) ) {
							echo wp_kses_post( basha_purpose_badge( $basha_id ) );
						}
						?>
						<h1 class="property__title"><?php the_title(); ?></h1>
						<p class="property__facts"><?php echo esc_html( function_exists( 'basha_facts_line' ) ? basha_facts_line( $basha_id ) : '' ); ?></p>
					</div>

					<p class="property__price">
						<?php
						echo esc_html(
							function_exists( 'basha_core_format_price' )
								? basha_core_format_price( $basha_price, $basha_purpose )
								: '৳' . number_format_i18n( $basha_price )
						);
						?>
						<?php if ( $basha_psf > 0 ) : ?>
							<span class="property__psf">
								<?php
								printf(
									/* translators: %s: price per square foot. */
									esc_html__( '৳%s per sq ft', 'basha' ),
									esc_html( number_format_i18n( $basha_psf, 2 ) )
								);
								?>
							</span>
						<?php endif; ?>
					</p>
				</div>
			</div>
		</header>

		<div class="wrap property__body">
			<div class="property__main">
				<?php if ( has_post_thumbnail() ) : ?>
					<figure class="property__media"><?php the_post_thumbnail( 'basha-hero', array( 'fetchpriority' => 'high' ) ); ?></figure>
				<?php else : ?>
					<div class="property__media property__media--empty" role="img" aria-label="<?php esc_attr_e( 'No photo supplied for this demo listing', 'basha' ); ?>">
						<span><?php esc_html_e( 'No photo — demo listing', 'basha' ); ?></span>
					</div>
				<?php endif; ?>

				<div class="prose"><?php the_content(); ?></div>

				<?php if ( shortcode_exists( 'basha_viewing_form' ) ) : ?>
					<?php echo do_shortcode( '[basha_viewing_form]' ); ?>
				<?php endif; ?>
			</div>

			<aside class="property__side">
				<div class="panel">
					<h2 class="panel__title"><?php esc_html_e( 'The facts', 'basha' ); ?></h2>

					<dl class="facts">
						<?php
						$basha_rows = array(
							__( 'Reference', 'basha' ) => $basha_ref,
							__( 'Purpose', 'basha' )   => 'rent' === $basha_purpose ? __( 'For rent', 'basha' ) : __( 'For sale', 'basha' ),
							__( 'Bedrooms', 'basha' )  => (string) get_post_meta( $basha_id, '_basha_beds', true ),
							__( 'Bathrooms', 'basha' ) => (string) get_post_meta( $basha_id, '_basha_baths', true ),
							__( 'Size', 'basha' )      => (int) get_post_meta( $basha_id, '_basha_size', true ) . ' sq ft',
							__( 'Floor', 'basha' )     => (string) get_post_meta( $basha_id, '_basha_floor', true ),
							__( 'Built', 'basha' )     => (string) get_post_meta( $basha_id, '_basha_year', true ),
							__( 'Service / month', 'basha' ) => (int) get_post_meta( $basha_id, '_basha_service', true ) > 0
								? '৳' . number_format_i18n( (int) get_post_meta( $basha_id, '_basha_service', true ) )
								: '',
							__( 'Address', 'basha' )   => (string) get_post_meta( $basha_id, '_basha_address', true ),
						);

						foreach ( $basha_rows as $basha_label => $basha_value ) :
							if ( '' === $basha_value || '0' === $basha_value || ' sq ft' === $basha_value ) {
								continue;
							}
							?>
							<div class="facts__row">
								<dt><?php echo esc_html( $basha_label ); ?></dt>
								<dd><?php echo esc_html( $basha_value ); ?></dd>
							</div>
						<?php endforeach; ?>
					</dl>

					<?php if ( is_array( $basha_types ) && $basha_types ) : ?>
						<p class="panel__tags">
							<?php foreach ( $basha_types as $basha_type ) : ?>
								<a class="tag" href="<?php echo esc_url( get_term_link( $basha_type ) ); ?>"><?php echo esc_html( $basha_type->name ); ?></a>
							<?php endforeach; ?>
						</p>
					<?php endif; ?>

					<p class="panel__actions">
						<a class="btn btn--primary" href="#viewing"><?php esc_html_e( 'Book a viewing', 'basha' ); ?></a>
						<a class="btn btn--ghost" href="#calc"><?php esc_html_e( 'Budget check', 'basha' ); ?></a>
					</p>
				</div>

				<?php if ( shortcode_exists( 'basha_calculator' ) ) : ?>
					<?php echo do_shortcode( '[basha_calculator title="' . esc_attr__( 'Affordability check', 'basha' ) . '"]' ); ?>
				<?php endif; ?>
			</aside>
		</div>
	</article>

	<?php
	$basha_area_ids = ( is_array( $basha_areas ) && $basha_areas ) ? wp_list_pluck( $basha_areas, 'term_id' ) : array();

	if ( $basha_area_ids ) {
		$basha_more = new WP_Query(
			array(
				'post_type'      => 'basha_property',
				'posts_per_page' => 3,
				'post__not_in'   => array( $basha_id ),
				'no_found_rows'  => true,
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'taxonomy' => 'basha_area',
						'field'    => 'term_id',
						'terms'    => $basha_area_ids,
					),
				),
			)
		);

		if ( $basha_more->have_posts() ) {
			echo '<section class="section section--alt"><div class="wrap">';
			echo '<h2 class="section__title">' . esc_html__( 'Also in this area', 'basha' ) . '</h2>';
			echo '<div class="property-grid property-grid--cols-3">';

			while ( $basha_more->have_posts() ) {
				$basha_more->the_post();
				get_template_part( 'template-parts/card', 'property' );
			}

			echo '</div></div></section>';
			wp_reset_postdata();
		}
	}
endwhile;

get_footer();
