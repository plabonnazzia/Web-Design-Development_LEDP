<?php
/**
 * [kajkhoj_filters], [kajkhoj_jobs].
 *
 * @package Kajkhoj
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** [kajkhoj_filters] — GET form; every result set is a shareable URL. */
function kajkhoj_shortcode_filters( $atts ): string {
	$atts = shortcode_atts(
		array( 'title' => '' ),
		$atts,
		'kajkhoj_filters'
	);

	$filters    = kajkhoj_read_filters();
	$categories = get_terms(
		array(
			'taxonomy'   => 'kajkhoj_category',
			'hide_empty' => false,
		)
	);
	$locations  = get_terms(
		array(
			'taxonomy'   => 'kajkhoj_location',
			'hide_empty' => false,
		)
	);
	$types      = kajkhoj_employment_types();
	$base       = get_post_type_archive_link( 'kajkhoj_job' );

	ob_start();
	?>
	<div class="job-filters">
		<?php if ( '' !== $atts['title'] ) : ?>
			<h2 class="job-filters__title"><?php echo esc_html( $atts['title'] ); ?></h2>
		<?php endif; ?>

		<form class="job-filters__form" method="get" action="<?php echo esc_url( $base ? $base : home_url( '/jobs/' ) ); ?>" role="search">
			<p class="field field--wide">
				<label for="kj_q"><?php esc_html_e( 'Keyword', 'kajkhoj' ); ?></label>
				<input type="search" id="kj_q" name="q" value="<?php echo esc_attr( $filters['keyword'] ); ?>" placeholder="<?php esc_attr_e( 'Job title or company…', 'kajkhoj' ); ?>">
			</p>

			<p class="field">
				<label for="kj_cat"><?php esc_html_e( 'Category', 'kajkhoj' ); ?></label>
				<select id="kj_cat" name="category">
					<option value=""><?php esc_html_e( 'Any', 'kajkhoj' ); ?></option>
					<?php if ( ! is_wp_error( $categories ) ) : ?>
						<?php foreach ( $categories as $term ) : ?>
							<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $filters['category'], $term->slug ); ?>><?php echo esc_html( $term->name ); ?></option>
						<?php endforeach; ?>
					<?php endif; ?>
				</select>
			</p>

			<p class="field">
				<label for="kj_loc"><?php esc_html_e( 'Location', 'kajkhoj' ); ?></label>
				<select id="kj_loc" name="location">
					<option value=""><?php esc_html_e( 'Any', 'kajkhoj' ); ?></option>
					<?php if ( ! is_wp_error( $locations ) ) : ?>
						<?php foreach ( $locations as $term ) : ?>
							<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $filters['location'], $term->slug ); ?>><?php echo esc_html( $term->name ); ?></option>
						<?php endforeach; ?>
					<?php endif; ?>
				</select>
			</p>

			<p class="field">
				<label for="kj_type"><?php esc_html_e( 'Type', 'kajkhoj' ); ?></label>
				<select id="kj_type" name="type">
					<option value=""><?php esc_html_e( 'Any', 'kajkhoj' ); ?></option>
					<?php foreach ( $types as $term ) : ?>
						<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $filters['type'], $term->slug ); ?>><?php echo esc_html( $term->name ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>

			<p class="field">
				<label for="kj_min_salary"><?php esc_html_e( 'Min salary (৳/month)', 'kajkhoj' ); ?></label>
				<input type="number" min="0" step="1000" id="kj_min_salary" name="min_salary" value="<?php echo esc_attr( $filters['min_salary'] ? (string) $filters['min_salary'] : '' ); ?>" placeholder="20000">
			</p>

			<p class="field">
				<label for="kj_sort"><?php esc_html_e( 'Sort', 'kajkhoj' ); ?></label>
				<select id="kj_sort" name="sort">
					<?php foreach ( kajkhoj_sort_options() as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $filters['sort'], $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>

			<p class="job-filters__actions">
				<button type="submit" class="btn btn--primary btn--sm"><?php esc_html_e( 'Filter jobs', 'kajkhoj' ); ?></button>
				<?php if ( kajkhoj_filters_active( $filters ) ) : ?>
					<a class="job-filters__reset" href="<?php echo esc_url( $base ? $base : home_url( '/jobs/' ) ); ?>"><?php esc_html_e( 'Clear', 'kajkhoj' ); ?></a>
				<?php endif; ?>
			</p>
		</form>
	</div>
	<?php

	return (string) ob_get_clean();
}
add_shortcode( 'kajkhoj_filters', 'kajkhoj_shortcode_filters' );

/** [kajkhoj_jobs count="10" category="" location="" columns="1"] */
function kajkhoj_shortcode_jobs( $atts ): string {
	$atts = shortcode_atts(
		array(
			'count'    => '10',
			'category' => '',
			'location' => '',
			'type'     => '',
			'columns'  => '1',
			'paged'    => '1',
		),
		$atts,
		'kajkhoj_jobs'
	);

	$in_board = is_post_type_archive( 'kajkhoj_job' ) || is_tax( array( 'kajkhoj_category', 'kajkhoj_location', 'kajkhoj_type' ) );

	if ( $in_board ) {
		global $wp_query;
		$query = $wp_query;
	} else {
		$filters = kajkhoj_read_filters();

		foreach ( array( 'category', 'location', 'type' ) as $key ) {
			if ( '' !== $atts[ $key ] && '' === $filters[ $key ] ) {
				$filters[ $key ] = $atts[ $key ];
			}
		}

		$query = new WP_Query(
			kajkhoj_query_args(
				$filters,
				array(
					'posts_per_page' => max( 1, min( 30, absint( $atts['count'] ) ) ),
					'paged'          => max( 1, absint( $atts['paged'] ) ),
				)
			)
		);
	}

	$columns = in_array( (int) $atts['columns'], array( 1, 2 ), true ) ? (int) $atts['columns'] : 1;

	ob_start();

	if ( ! $query->have_posts() ) {
		?>
		<div class="notice">
			<p><?php esc_html_e( 'No jobs match those filters. Try a wider salary or a different location.', 'kajkhoj' ); ?></p>
		</div>
		<?php

		if ( ! $in_board ) {
			wp_reset_postdata();
		}

		return (string) ob_get_clean();
	}

	echo '<div class="job-list job-list--cols-' . esc_attr( (string) $columns ) . '">';

	while ( $query->have_posts() ) {
		$query->the_post();
		get_template_part( 'template-parts/content', 'job' );
	}

	echo '</div>';

	if ( ! $in_board ) {
		wp_reset_postdata();
	}

	return (string) ob_get_clean();
}
add_shortcode( 'kajkhoj_jobs', 'kajkhoj_shortcode_jobs' );
