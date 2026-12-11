<?php
/**
 * Shortcodes: [basha_search], [basha_listings], [basha_calculator].
 *
 * @package Basha_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * [basha_search] — the filter form. GET only, so every result set is a URL you
 * can send to someone else.
 */
function basha_core_shortcode_search( $atts ): string {
	$atts = shortcode_atts(
		array(
			'title'    => '',
			'compact'  => '0',
			'action'   => '',
			'redirect' => '',
		),
		$atts,
		'basha_search'
	);

	$filters = basha_core_read_filters();
	$areas   = get_terms(
		array(
			'taxonomy'   => 'basha_area',
			'hide_empty' => false,
		)
	);
	$types   = get_terms(
		array(
			'taxonomy'   => 'basha_type',
			'hide_empty' => false,
		)
	);

	$target = '' !== $atts['action'] ? $atts['action'] : get_post_type_archive_link( 'basha_property' );

	if ( '' !== $atts['redirect'] && function_exists( 'basha_core_page_url' ) ) {
		$target = $atts['redirect'];
	}

	$target = $target ? $target : home_url( '/properties/' );

	ob_start();
	?>
	<div class="search-panel<?php echo '1' === $atts['compact'] ? ' search-panel--compact' : ''; ?>">
		<?php if ( '' !== $atts['title'] ) : ?>
			<h2 class="search-panel__title"><?php echo esc_html( $atts['title'] ); ?></h2>
		<?php endif; ?>

		<form class="search-panel__form" method="get" action="<?php echo esc_url( $target ); ?>" role="search">
			<div class="search-panel__row">
				<p class="field">
					<label for="basha-area"><?php esc_html_e( 'Area', 'basha-core' ); ?></label>
					<select name="area" id="basha-area">
						<option value=""><?php esc_html_e( 'Any area', 'basha-core' ); ?></option>
						<?php if ( ! is_wp_error( $areas ) ) : ?>
							<?php foreach ( $areas as $term ) : ?>
								<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $filters['area'], $term->slug ); ?>>
									<?php echo esc_html( $term->name ); ?>
								</option>
							<?php endforeach; ?>
						<?php endif; ?>
					</select>
				</p>

				<p class="field">
					<label for="basha-type"><?php esc_html_e( 'Type', 'basha-core' ); ?></label>
					<select name="type" id="basha-type">
						<option value=""><?php esc_html_e( 'Any type', 'basha-core' ); ?></option>
						<?php if ( ! is_wp_error( $types ) ) : ?>
							<?php foreach ( $types as $term ) : ?>
								<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $filters['type'], $term->slug ); ?>>
									<?php echo esc_html( $term->name ); ?>
								</option>
							<?php endforeach; ?>
						<?php endif; ?>
					</select>
				</p>

				<p class="field">
					<label for="basha-purpose"><?php esc_html_e( 'Purpose', 'basha-core' ); ?></label>
					<select name="purpose" id="basha-purpose">
						<option value=""><?php esc_html_e( 'Buy or rent', 'basha-core' ); ?></option>
						<option value="sale" <?php selected( $filters['purpose'], 'sale' ); ?>><?php esc_html_e( 'For sale', 'basha-core' ); ?></option>
						<option value="rent" <?php selected( $filters['purpose'], 'rent' ); ?>><?php esc_html_e( 'For rent', 'basha-core' ); ?></option>
					</select>
				</p>
			</div>

			<div class="search-panel__row">
				<p class="field">
					<label for="basha-min"><?php esc_html_e( 'Min price (৳)', 'basha-core' ); ?></label>
					<input type="number" min="0" step="100000" name="min_price" id="basha-min"
						value="<?php echo esc_attr( $filters['min_price'] ? (string) $filters['min_price'] : '' ); ?>"
						placeholder="<?php echo esc_attr( (string) basha_core_price_bounds()['min'] ); ?>">
				</p>

				<p class="field">
					<label for="basha-max"><?php esc_html_e( 'Max price (৳)', 'basha-core' ); ?></label>
					<input type="number" min="0" step="100000" name="max_price" id="basha-max"
						value="<?php echo esc_attr( $filters['max_price'] ? (string) $filters['max_price'] : '' ); ?>"
						placeholder="<?php echo esc_attr( (string) basha_core_price_bounds()['max'] ); ?>">
				</p>

				<p class="field">
					<label for="basha-beds"><?php esc_html_e( 'Bedrooms', 'basha-core' ); ?></label>
					<select name="beds" id="basha-beds">
						<option value=""><?php esc_html_e( 'Any', 'basha-core' ); ?></option>
						<?php for ( $i = 1; $i <= 5; $i++ ) : ?>
							<option value="<?php echo esc_attr( (string) $i ); ?>" <?php selected( (int) $filters['beds'], $i ); ?>>
								<?php echo esc_html( sprintf( /* translators: %d: number of bedrooms. */ _n( '%d+ bedroom', '%d+ bedrooms', $i, 'basha-core' ), $i ) ); ?>
							</option>
						<?php endfor; ?>
					</select>
				</p>

				<p class="field">
					<label for="basha-sort"><?php esc_html_e( 'Sort', 'basha-core' ); ?></label>
					<select name="sort" id="basha-sort">
						<?php foreach ( basha_core_sort_options() as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $filters['sort'], $key ); ?>>
								<?php echo esc_html( $label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</p>
			</div>

			<p class="search-panel__actions">
				<button type="submit" class="btn btn--primary"><?php esc_html_e( 'Search properties', 'basha-core' ); ?></button>
				<?php if ( basha_core_filters_active( $filters ) ) : ?>
					<?php // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it ?>
					<a class="search-panel__reset" href="<?php echo esc_url( get_post_type_archive_link( 'basha_property' ) ?: home_url( '/properties/' ) ); ?>">
						<?php esc_html_e( 'Clear filters', 'basha-core' ); ?>
					</a>
				<?php endif; ?>
			</p>
		</form>
	</div>
	<?php

	return (string) ob_get_clean();
}
add_shortcode( 'basha_search', 'basha_core_shortcode_search' );

/**
 * [basha_listings area="" type="" purpose="" count="9" featured="0"]
 *
 * On the archive the query string wins over the shortcode attributes, so a
 * filtered URL always shows what the URL says.
 */
function basha_core_shortcode_listings( $atts ): string {
	$atts = shortcode_atts(
		array(
			'area'     => '',
			'type'     => '',
			'purpose'  => '',
			'count'    => '9',
			'featured' => '0',
			'columns'  => '3',
			'paged'    => '1',
		),
		$atts,
		'basha_listings'
	);

	$in_loop = is_post_type_archive( 'basha_property' ) || is_tax( array( 'basha_area', 'basha_type' ) );

	if ( $in_loop ) {
		// Reuse the main query: pagination and the archive title stay correct.
		global $wp_query;
		$query = $wp_query;
	} else {
		$filters = basha_core_read_filters();

		foreach ( array( 'area', 'type', 'purpose' ) as $key ) {
			if ( '' !== $atts[ $key ] && '' === $filters[ $key ] ) {
				$filters[ $key ] = $atts[ $key ];
			}
		}

		$extra = array(
			'posts_per_page' => max( 1, min( 24, absint( $atts['count'] ) ) ),
			'paged'          => max( 1, absint( $atts['paged'] ) ),
		);

		if ( '1' === $atts['featured'] ) {
			$extra['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'key'   => '_basha_featured',
					'value' => '1',
				),
			);
		}

		$query = new WP_Query( basha_core_query_args( $filters, $extra ) );
	}

	$columns = in_array( (int) $atts['columns'], array( 2, 3, 4 ), true ) ? (int) $atts['columns'] : 3;

	ob_start();

	if ( ! $query->have_posts() ) {
		?>
		<div class="notice">
			<p><?php esc_html_e( 'No properties match those filters. Try widening the price range or clearing the area.', 'basha-core' ); ?></p>
		</div>
		<?php

		if ( ! $in_loop ) {
			wp_reset_postdata();
		}

		return (string) ob_get_clean();
	}

	echo '<div class="property-grid property-grid--cols-' . esc_attr( (string) $columns ) . '">';

	while ( $query->have_posts() ) {
		$query->the_post();
		get_template_part( 'template-parts/card', 'property' );
	}

	echo '</div>';

	if ( ! $in_loop ) {
		wp_reset_postdata();
	}

	return (string) ob_get_clean();
}
add_shortcode( 'basha_listings', 'basha_core_shortcode_listings' );

/**
 * [basha_calculator] — price per sq ft and a monthly instalment.
 *
 * The arithmetic is done in PHP on purpose: a calculator you can check without
 * JavaScript is a calculator that still works when JavaScript does not.
 */
function basha_core_shortcode_calculator( $atts ): string {
	$atts = shortcode_atts(
		array( 'title' => __( 'Budget check', 'basha-core' ) ),
		$atts,
		'basha_calculator'
	);

	// phpcs:disable WordPress.Security.NonceVerification -- read-only calculator.
	$price = isset( $_GET['calc_price'] ) ? absint( wp_unslash( $_GET['calc_price'] ) ) : 0;
	$size  = isset( $_GET['calc_size'] ) ? absint( wp_unslash( $_GET['calc_size'] ) ) : 0;
	$down  = isset( $_GET['calc_down'] ) ? absint( wp_unslash( $_GET['calc_down'] ) ) : 20;
	$years = isset( $_GET['calc_years'] ) ? absint( wp_unslash( $_GET['calc_years'] ) ) : 15;
	$rate  = isset( $_GET['calc_rate'] ) ? (float) wp_unslash( $_GET['calc_rate'] ) : 9.0;
	$done  = isset( $_GET['calc'] ) && '1' === $_GET['calc'];
	// phpcs:enable

	$down     = max( 0, min( 90, $down ) );
	$years    = max( 1, min( 30, $years ) );
	$rate     = max( 0.0, min( 30.0, $rate ) );
	$result   = ( $done && $price > 0 ) ? basha_core_loan_math( $price, $down, $years, $rate ) : null;
	$per_sqft = ( $done && $price > 0 && $size > 0 ) ? round( $price / $size, 2 ) : 0.0;

	ob_start();
	?>
	<div class="calculator">
		<h2 class="calculator__title"><?php echo esc_html( $atts['title'] ); ?></h2>
		<p class="calculator__intro">
			<?php esc_html_e( 'Written for a demo listing: enter a price and size, and the page tells you the price per square foot and a rough monthly instalment. Nothing is saved and no bank is involved.', 'basha-core' ); ?>
		</p>

		<?php // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it ?>
		<form method="get" action="<?php echo esc_url( get_permalink() ?: home_url( '/' ) ); ?>#calc" class="calculator__form">
			<input type="hidden" name="calc" value="1">

			<div class="calculator__row">
				<p class="field">
					<label for="calc_price_display"><?php esc_html_e( 'Property price (৳)', 'basha-core' ); ?></label>
					<input type="number" name="calc_price" id="calc_price" min="0" step="100000" required
						value="<?php echo esc_attr( $price ? (string) $price : '8000000' ); ?>">
				</p>

				<p class="field">
					<label for="calc_size"><?php esc_html_e( 'Size (sq ft)', 'basha-core' ); ?></label>
					<input type="number" name="calc_size" id="calc_size" min="0" step="10"
						value="<?php echo esc_attr( $size ? (string) $size : '1200' ); ?>">
				</p>
			</div>

			<div class="calculator__row">
				<p class="field">
					<label for="calc_down"><?php esc_html_e( 'Down payment (%)', 'basha-core' ); ?></label>
					<input type="number" name="calc_down" id="calc_down" min="0" max="90" step="5" value="<?php echo esc_attr( (string) $down ); ?>">
				</p>

				<p class="field">
					<label for="calc_years"><?php esc_html_e( 'Years', 'basha-core' ); ?></label>
					<input type="number" name="calc_years" id="calc_years" min="1" max="30" step="1" value="<?php echo esc_attr( (string) $years ); ?>">
				</p>

				<p class="field">
					<label for="calc_rate"><?php esc_html_e( 'Interest rate (%)', 'basha-core' ); ?></label>
					<input type="number" name="calc_rate" id="calc_rate" min="0" max="30" step="0.1" value="<?php echo esc_attr( (string) $rate ); ?>">
				</p>
			</div>

			<p class="calculator__actions">
				<button type="submit" class="btn btn--primary"><?php esc_html_e( 'Calculate', 'basha-core' ); ?></button>
			</p>
		</form>

		<?php if ( $result ) : ?>
			<div class="calculator__result" id="calc" role="status">
				<dl class="calculator__figures">
					<div>
						<dt><?php esc_html_e( 'Down payment', 'basha-core' ); ?></dt>
						<dd><?php echo esc_html( '৳' . number_format_i18n( $result['down'] ) ); ?></dd>
					</div>
					<div>
						<dt><?php esc_html_e( 'Loan amount', 'basha-core' ); ?></dt>
						<dd><?php echo esc_html( '৳' . number_format_i18n( $result['loan'] ) ); ?></dd>
					</div>
					<div>
						<dt><?php esc_html_e( 'Monthly instalment', 'basha-core' ); ?></dt>
						<dd class="calculator__hero"><?php echo esc_html( '৳' . number_format_i18n( $result['monthly'] ) ); ?></dd>
					</div>
					<div>
						<dt><?php esc_html_e( 'Total paid over the term', 'basha-core' ); ?></dt>
						<dd><?php echo esc_html( '৳' . number_format_i18n( $result['total'] ) ); ?></dd>
					</div>
					<?php if ( $per_sqft > 0 ) : ?>
						<div>
							<dt><?php esc_html_e( 'Price per sq ft', 'basha-core' ); ?></dt>
							<dd><?php echo esc_html( '৳' . number_format_i18n( $per_sqft, 2 ) ); ?></dd>
						</div>
					<?php endif; ?>
				</dl>
				<p class="calculator__note">
					<?php esc_html_e( 'Rough arithmetic only — no bank, no fees, no insurance, no tax. Do not make a decision on it.', 'basha-core' ); ?>
				</p>
			</div>
		<?php elseif ( $done ) : ?>
			<div class="notice" role="alert">
				<p><?php esc_html_e( 'Enter a price to calculate.', 'basha-core' ); ?></p>
			</div>
		<?php endif; ?>
	</div>
	<?php

	return (string) ob_get_clean();
}
add_shortcode( 'basha_calculator', 'basha_core_shortcode_calculator' );

/**
 * Reducing-balance instalment.
 *
 * @return array{down:int,loan:int,monthly:int,total:int,months:int}
 */
function basha_core_loan_math( int $price, int $down_percent, int $years, float $rate ): array {
	$down   = (int) round( $price * ( $down_percent / 100 ) );
	$loan   = max( 0, $price - $down );
	$months = $years * 12;

	if ( $loan <= 0 || $months <= 0 ) {
		return array(
			'down'    => $down,
			'loan'    => $loan,
			'monthly' => 0,
			'total'   => $down,
			'months'  => $months,
		);
	}

	$monthly_rate = ( $rate / 100 ) / 12;

	if ( $monthly_rate <= 0.0 ) {
		$monthly = (int) round( $loan / $months );
	} else {
		$factor  = pow( 1 + $monthly_rate, $months );
		$monthly = (int) round( $loan * $monthly_rate * $factor / ( $factor - 1 ) );
	}

	return array(
		'down'    => $down,
		'loan'    => $loan,
		'monthly' => $monthly,
		'total'   => $down + ( $monthly * $months ),
		'months'  => $months,
	);
}
