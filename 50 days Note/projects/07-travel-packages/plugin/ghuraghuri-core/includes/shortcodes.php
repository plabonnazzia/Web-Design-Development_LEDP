<?php
/**
 * [ghuraghuri_filters], [ghuraghuri_tours], [ghuraghuri_itinerary],
 * [ghuraghuri_departures], [ghuraghuri_includes].
 *
 * @package Ghuraghuri_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** [ghuraghuri_filters] */
function ghuraghuri_shortcode_filters( $atts ): string {
	$atts = shortcode_atts(
		array( 'title' => '' ),
		$atts,
		'ghuraghuri_filters'
	);

	$filters   = ghuraghuri_read_filters();
	$regions   = ghuraghuri_regions();
	$styles    = ghuraghuri_styles();
	$durations = ghuraghuri_duration_bands();
	$base      = get_post_type_archive_link( 'ghuraghuri_package' );

	$months = array();

	foreach ( get_posts(
		array(
			'post_type'   => 'ghuraghuri_package',
			'post_status' => 'publish',
			'numberposts' => -1,
			'fields'      => 'ids',
		)
	) as $package_id ) {
		foreach ( ghuraghuri_get_departures( (int) $package_id ) as $row ) {
			$months[ substr( $row['date'], 0, 7 ) ] = true;
		}
	}

	ksort( $months );

	ob_start();
	?>
	<div class="tour-filters">
		<?php if ( '' !== $atts['title'] ) : ?>
			<h2 class="tour-filters__title"><?php echo esc_html( $atts['title'] ); ?></h2>
		<?php endif; ?>

		<form class="tour-filters__form" method="get" action="<?php echo esc_url( $base ? $base : home_url( '/tours/' ) ); ?>" role="search">
			<p class="field field--wide">
				<label for="gh_q"><?php esc_html_e( 'Where to?', 'ghuraghuri-core' ); ?></label>
				<input type="search" id="gh_q" name="q" value="<?php echo esc_attr( $filters['keyword'] ); ?>" placeholder="<?php esc_attr_e( 'Sundarbans, haor, tea…', 'ghuraghuri-core' ); ?>">
			</p>

			<p class="field">
				<label for="gh_region"><?php esc_html_e( 'Region', 'ghuraghuri-core' ); ?></label>
				<select id="gh_region" name="region">
					<option value=""><?php esc_html_e( 'Anywhere', 'ghuraghuri-core' ); ?></option>
					<?php foreach ( $regions as $term ) : ?>
						<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $filters['region'], $term->slug ); ?>><?php echo esc_html( $term->name ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>

			<p class="field">
				<label for="gh_style"><?php esc_html_e( 'Trip style', 'ghuraghuri-core' ); ?></label>
				<select id="gh_style" name="style">
					<option value=""><?php esc_html_e( 'Anything', 'ghuraghuri-core' ); ?></option>
					<?php foreach ( $styles as $term ) : ?>
						<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $filters['style'], $term->slug ); ?>><?php echo esc_html( $term->name ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>

			<p class="field">
				<label for="gh_duration"><?php esc_html_e( 'How long', 'ghuraghuri-core' ); ?></label>
				<select id="gh_duration" name="duration">
					<option value=""><?php esc_html_e( 'Any length', 'ghuraghuri-core' ); ?></option>
					<?php foreach ( $durations as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $filters['duration'], $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>

			<p class="field">
				<label for="gh_month"><?php esc_html_e( 'Departing in', 'ghuraghuri-core' ); ?></label>
				<select id="gh_month" name="month">
					<option value=""><?php esc_html_e( 'Any month', 'ghuraghuri-core' ); ?></option>
					<?php foreach ( array_keys( $months ) as $month ) : ?>
						<option value="<?php echo esc_attr( $month ); ?>" <?php selected( $filters['month'], $month ); ?>><?php echo esc_html( wp_date( 'F Y', strtotime( $month . '-15' ) ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>

			<p class="field">
				<label for="gh_max_price"><?php esc_html_e( 'Up to (৳ per adult)', 'ghuraghuri-core' ); ?></label>
				<input type="number" min="0" step="1000" id="gh_max_price" name="max_price" value="<?php echo esc_attr( $filters['max_price'] ? (string) $filters['max_price'] : '' ); ?>" placeholder="25000">
			</p>

			<p class="field">
				<label for="gh_sort"><?php esc_html_e( 'Sort', 'ghuraghuri-core' ); ?></label>
				<select id="gh_sort" name="sort">
					<?php foreach ( ghuraghuri_sort_options() as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $filters['sort'], $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>

			<p class="tour-filters__actions">
				<button type="submit" class="btn btn--primary btn--sm"><?php esc_html_e( 'Show tours', 'ghuraghuri-core' ); ?></button>
				<?php if ( ghuraghuri_filters_active( $filters ) ) : ?>
					<a class="tour-filters__reset" href="<?php echo esc_url( $base ? $base : home_url( '/tours/' ) ); ?>"><?php esc_html_e( 'Clear', 'ghuraghuri-core' ); ?></a>
				<?php endif; ?>
			</p>
		</form>
	</div>
	<?php

	return (string) ob_get_clean();
}
add_shortcode( 'ghuraghuri_filters', 'ghuraghuri_shortcode_filters' );

/** [ghuraghuri_tours count="9" featured="1" region="" style="" columns="3"] */
function ghuraghuri_shortcode_tours( $atts ): string {
	$atts = shortcode_atts(
		array(
			'count'    => '9',
			'featured' => '',
			'region'   => '',
			'style'    => '',
			'columns'  => '3',
		),
		$atts,
		'ghuraghuri_tours'
	);

	$in_board = is_post_type_archive( 'ghuraghuri_package' ) || is_tax( array( 'ghuraghuri_region', 'ghuraghuri_style' ) );

	if ( $in_board ) {
		global $wp_query;
		$query = $wp_query;
	} else {
		$filters = ghuraghuri_read_filters();

		foreach ( array( 'region', 'style' ) as $key ) {
			if ( '' !== $atts[ $key ] && '' === $filters[ $key ] ) {
				$filters[ $key ] = $atts[ $key ];
			}
		}

		$extra = array(
			'posts_per_page' => max( 1, min( 24, absint( $atts['count'] ) ) ),
			'paged'          => 1,
		);

		if ( '1' === (string) $atts['featured'] ) {
			$extra['meta_query'] = array(
				'relation' => 'AND',
				array(
					'key'     => '_ghuraghuri_featured',
					'value'   => '1',
					'compare' => '=',
				),
			);
		}

		$query = new WP_Query( ghuraghuri_query_args( $filters, $extra ) );
	}

	$columns = in_array( (int) $atts['columns'], array( 1, 2, 3 ), true ) ? (int) $atts['columns'] : 3;

	ob_start();

	if ( ! $query->have_posts() ) {
		?>
		<div class="notice">
			<p><?php esc_html_e( 'No tours match that. Try a different month — the haor is best in winter and the hills in the monsoon.', 'ghuraghuri-core' ); ?></p>
		</div>
		<?php

		if ( ! $in_board ) {
			wp_reset_postdata();
		}

		return (string) ob_get_clean();
	}

	echo '<div class="tour-grid tour-grid--cols-' . esc_attr( (string) $columns ) . '">';

	while ( $query->have_posts() ) {
		$query->the_post();
		get_template_part( 'template-parts/content', 'package' );
	}

	echo '</div>';

	if ( ! $in_board ) {
		wp_reset_postdata();
	}

	return (string) ob_get_clean();
}
add_shortcode( 'ghuraghuri_tours', 'ghuraghuri_shortcode_tours' );

/** [ghuraghuri_itinerary] — the day-by-day list. */
function ghuraghuri_shortcode_itinerary( $atts ): string {
	$atts = shortcode_atts( array( 'package' => '' ), $atts, 'ghuraghuri_itinerary' );

	$package_id = '' !== $atts['package'] ? (int) $atts['package'] : (int) get_the_ID();
	$rows       = $package_id ? ghuraghuri_get_itinerary( $package_id ) : array();

	if ( ! $rows ) {
		return '';
	}

	ob_start();
	?>
	<ol class="itinerary">
		<?php foreach ( $rows as $row ) : ?>
			<li class="itinerary__stop">
				<span class="itinerary__day"><?php echo esc_html( sprintf( /* translators: %d: day number. */ __( 'Day %d', 'ghuraghuri-core' ), (int) $row['day'] ) ); ?></span>
				<h3 class="itinerary__title"><?php echo esc_html( $row['title'] ); ?></h3>
				<?php if ( '' !== $row['detail'] ) : ?>
					<p class="itinerary__detail"><?php echo esc_html( $row['detail'] ); ?></p>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ol>
	<?php

	return (string) ob_get_clean();
}
add_shortcode( 'ghuraghuri_itinerary', 'ghuraghuri_shortcode_itinerary' );

/** [ghuraghuri_departures] — the calendar. */
function ghuraghuri_shortcode_departures( $atts ): string {
	$atts = shortcode_atts(
		array(
			'package' => '',
			'limit'   => '8',
		),
		$atts,
		'ghuraghuri_departures'
	);

	$package_id = '' !== $atts['package'] ? (int) $atts['package'] : (int) get_the_ID();
	$rows       = $package_id ? ghuraghuri_get_departures( $package_id ) : array();
	$limit      = max( 1, min( 24, absint( $atts['limit'] ) ) );

	if ( ! $rows ) {
		return '<p class="tour-dates__empty">' . esc_html__( 'No dates open. Ask the office.', 'ghuraghuri-core' ) . '</p>';
	}

	$base = (int) ghuraghuri_fact( $package_id, 'base_price' );
	$link = get_permalink( $package_id );

	ob_start();
	?>
	<table class="tour-dates">
		<caption class="screen-reader-text"><?php esc_html_e( 'Departure dates and seats', 'ghuraghuri-core' ); ?></caption>
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'Date', 'ghuraghuri-core' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Seats', 'ghuraghuri-core' ); ?></th>
				<th scope="col"><?php esc_html_e( 'From', 'ghuraghuri-core' ); ?></th>
				<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Action', 'ghuraghuri-core' ); ?></span></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( array_slice( $rows, 0, $limit ) as $row ) : ?>
				<tr>
					<td><?php echo esc_html( ghuraghuri_date( $row['date'] ) ); ?></td>
					<td>
						<?php
						if ( $row['seats'] > 0 ) {
							printf(
								/* translators: %d: seats. */
								esc_html( _n( '%d seat', '%d seats', (int) $row['seats'], 'ghuraghuri-core' ) ),
								(int) $row['seats']
							);
						} else {
							esc_html_e( 'Full', 'ghuraghuri-core' );
						}
						?>
					</td>
					<td><?php echo esc_html( ghuraghuri_money( $base + (int) $row['delta'] ) ); ?></td>
					<td>
						<?php if ( $row['seats'] > 0 ) : ?>
							<a class="tour-dates__pick" href="<?php echo esc_url( add_query_arg( 'date', $row['date'], $link ? $link : '' ) . '#quote' ); ?>"><?php esc_html_e( 'Quote this date', 'ghuraghuri-core' ); ?></a>
						<?php else : ?>
							<span aria-hidden="true">—</span>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php

	return (string) ob_get_clean();
}
add_shortcode( 'ghuraghuri_departures', 'ghuraghuri_shortcode_departures' );

/** [ghuraghuri_includes] — the two lists side by side. */
function ghuraghuri_shortcode_includes( $atts ): string {
	$atts = shortcode_atts( array( 'package' => '' ), $atts, 'ghuraghuri_includes' );

	$package_id = '' !== $atts['package'] ? (int) $atts['package'] : (int) get_the_ID();
	$lists      = $package_id ? ghuraghuri_get_lists( $package_id ) : array(
		'includes' => array(),
		'excludes' => array(),
	);

	if ( ! $lists['includes'] && ! $lists['excludes'] ) {
		return '';
	}

	ob_start();
	?>
	<div class="included">
		<?php if ( $lists['includes'] ) : ?>
			<div class="included__col">
				<h3 class="included__title"><?php esc_html_e( 'Included', 'ghuraghuri-core' ); ?></h3>
				<ul class="included__list">
					<?php foreach ( $lists['includes'] as $item ) : ?>
						<li><?php echo esc_html( $item ); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>

		<?php if ( $lists['excludes'] ) : ?>
			<div class="included__col">
				<h3 class="included__title"><?php esc_html_e( 'Not included', 'ghuraghuri-core' ); ?></h3>
				<ul class="included__list included__list--no">
					<?php foreach ( $lists['excludes'] as $item ) : ?>
						<li><?php echo esc_html( $item ); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
	</div>
	<?php

	return (string) ob_get_clean();
}
add_shortcode( 'ghuraghuri_includes', 'ghuraghuri_shortcode_includes' );
