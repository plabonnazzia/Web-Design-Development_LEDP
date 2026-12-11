<?php
/**
 * JobPosting structured data.
 *
 * Google can read a job listing out of JSON-LD and show it in the jobs results.
 * The catch is that invented schema is worse than none: if a field is missing the
 * markup must omit it rather than guess, so this builds the object from what the
 * editor actually filled in and skips everything else.
 *
 * @package Kajkhoj
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The JobPosting object for one job, or null when it is not a live job.
 *
 * @return array<string,mixed>|null
 */
function kajkhoj_jobposting_schema( int $job_id ): ?array {
	$job = get_post( $job_id );

	if ( ! $job || 'kajkhoj_job' !== $job->post_type || 'publish' !== $job->post_status || kajkhoj_is_expired( $job_id ) ) {
		return null;
	}

	$company  = (string) get_post_meta( $job_id, '_kajkhoj_company', true );
	$deadline = (string) get_post_meta( $job_id, '_kajkhoj_deadline', true );
	$min      = (int) get_post_meta( $job_id, '_kajkhoj_salary_min', true );
	$max      = (int) get_post_meta( $job_id, '_kajkhoj_salary_max', true );

	if ( '' === $company ) {
		return null;
	}

	$schema = array(
		'@context'           => 'https://schema.org',
		'@type'              => 'JobPosting',
		'title'              => wp_strip_all_tags( get_the_title( $job_id ) ),
		'description'        => wp_strip_all_tags( $job->post_content ),
		'datePosted'         => get_the_date( 'Y-m-d', $job_id ),
		'hiringOrganization' => array(
			'@type' => 'Organization',
			'name'  => $company,
		),
		'jobLocation'        => array(
			'@type'   => 'Place',
			'address' => array(
				'@type'           => 'PostalAddress',
				'addressLocality' => kajkhoj_primary_term_name( $job_id, 'kajkhoj_location', __( 'Chattogram', 'kajkhoj' ) ),
				'addressCountry'  => 'BD',
			),
		),
	);

	if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $deadline ) ) {
		$schema['validThrough'] = $deadline . 'T23:59:59+06:00';
	}

	$types = array(
		'full-time'  => 'FULL_TIME',
		'part-time'  => 'PART_TIME',
		'contract'   => 'CONTRACTOR',
		'internship' => 'INTERN',
	);

	$type_name = kajkhoj_primary_term_slug( $job_id, 'kajkhoj_type' );

	if ( '' !== $type_name && isset( $types[ $type_name ] ) ) {
		$schema['employmentType'] = $types[ $type_name ];
	}

	if ( $min > 0 || $max > 0 ) {
		$value = array(
			'@type'    => 'QuantitativeValue',
			'unitText' => 'MONTH',
		);

		if ( $min > 0 ) {
			$value['minValue'] = $min;
		}

		if ( $max > 0 ) {
			$value['maxValue'] = $max;
		}

		if ( ! isset( $value['minValue'] ) ) {
			$value['value'] = $max;
		}

		$schema['baseSalary'] = array(
			'@type'    => 'MonetaryAmount',
			'currency' => 'BDT',
			'value'    => $value,
		);
	}

	/**
	 * Filter the JobPosting object before it is printed.
	 *
	 * @param array<string,mixed> $schema  The schema array.
	 * @param int                 $job_id  The job.
	 */
	return apply_filters( 'kajkhoj_jobposting_schema', $schema, $job_id );
}

/** First term's name in a taxonomy, with a fallback. */
function kajkhoj_primary_term_name( int $post_id, string $taxonomy, string $fallback = '' ): string {
	$terms = get_the_terms( $post_id, $taxonomy );

	return ( is_array( $terms ) && $terms ) ? $terms[0]->name : $fallback;
}

/** First term's slug in a taxonomy, or ''. */
function kajkhoj_primary_term_slug( int $post_id, string $taxonomy ): string {
	$terms = get_the_terms( $post_id, $taxonomy );

	return ( is_array( $terms ) && $terms ) ? $terms[0]->slug : '';
}

/** Print the script tag on a single job. */
function kajkhoj_print_schema(): void {
	if ( ! is_singular( 'kajkhoj_job' ) ) {
		return;
	}

	$schema = kajkhoj_jobposting_schema( (int) get_queried_object_id() );

	if ( ! $schema ) {
		return;
	}

	printf(
		'<script type="application/ld+json">%s</script>' . "\n",
		wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE )
	);
}
add_action( 'wp_head', 'kajkhoj_print_schema', 20 );
