<?php
/**
 * Post types, taxonomies, the expired status, and seed terms.
 *
 * @package Kajkhoj
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Jobs + applications. */
function kajkhoj_register_post_types(): void {
	register_post_type(
		'kajkhoj_job',
		array(
			'labels'        => array(
				'name'          => __( 'Jobs', 'kajkhoj' ),
				'singular_name' => __( 'Job', 'kajkhoj' ),
				'add_new_item'  => __( 'Add job', 'kajkhoj' ),
				'edit_item'     => __( 'Edit job', 'kajkhoj' ),
				'search_items'  => __( 'Search jobs', 'kajkhoj' ),
				'not_found'     => __( 'No jobs yet.', 'kajkhoj' ),
				'archives'      => __( 'Jobs', 'kajkhoj' ),
				'menu_name'     => __( 'Kajkhoj', 'kajkhoj' ),
			),
			'public'        => true,
			'has_archive'   => 'jobs',
			'rewrite'       => array(
				'slug'       => 'job',
				'with_front' => false,
			),
			'menu_icon'     => 'dashicons-businessperson',
			'menu_position' => 22,
			'supports'      => array( 'title', 'editor', 'excerpt', 'revisions' ),
			'show_in_rest'  => true,
			'taxonomies'    => array( 'kajkhoj_category', 'kajkhoj_location', 'kajkhoj_type' ),
		)
	);

	register_post_type(
		'kajkhoj_application',
		array(
			'labels'              => array(
				'name'          => __( 'Applications', 'kajkhoj' ),
				'singular_name' => __( 'Application', 'kajkhoj' ),
				'menu_name'     => __( 'Applications', 'kajkhoj' ),
			),
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => 'edit.php?post_type=kajkhoj_job',
			'exclude_from_search' => true,
			'publicly_queryable'  => false,
			'supports'            => array( 'title', 'editor' ),
			'capabilities'        => array(
				'create_posts' => 'do_not_allow',
			),
			'map_meta_cap'        => true,
		)
	);
}
add_action( 'init', 'kajkhoj_register_post_types' );

/** Category (hierarchical), location, employment type. */
function kajkhoj_register_taxonomies(): void {
	register_taxonomy(
		'kajkhoj_category',
		array( 'kajkhoj_job' ),
		array(
			'labels'            => array(
				'name'          => __( 'Job categories', 'kajkhoj' ),
				'singular_name' => __( 'Job category', 'kajkhoj' ),
			),
			'public'            => true,
			'hierarchical'      => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'job-category' ),
			'show_in_rest'      => true,
		)
	);

	register_taxonomy(
		'kajkhoj_location',
		array( 'kajkhoj_job' ),
		array(
			'labels'            => array(
				'name'          => __( 'Locations', 'kajkhoj' ),
				'singular_name' => __( 'Location', 'kajkhoj' ),
			),
			'public'            => true,
			'hierarchical'      => false,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'location' ),
			'show_in_rest'      => true,
		)
	);

	register_taxonomy(
		'kajkhoj_type',
		array( 'kajkhoj_job' ),
		array(
			'labels'            => array(
				'name'          => __( 'Employment types', 'kajkhoj' ),
				'singular_name' => __( 'Employment type', 'kajkhoj' ),
			),
			'public'            => true,
			'hierarchical'      => false,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'employment' ),
			'show_in_rest'      => true,
		)
	);
}
add_action( 'init', 'kajkhoj_register_taxonomies' );

/**
 * A real post status for a closed job.
 *
 * Why not just trash a dead job? Because "expired" is information: an applicant
 * who bookmarked the URL should see "this closed on 3 March", not a 404, and the
 * employer's history stays intact.
 */
function kajkhoj_register_statuses(): void {
	register_post_status(
		'kajkhoj_expired',
		array(
			'label'                     => _x( 'Expired', 'post status', 'kajkhoj' ),
			'public'                    => true,
			'internal'                  => false,
			'protected'                 => true,
			'exclude_from_search'       => true,
			'show_in_admin_all_list'    => true,
			'show_in_admin_status_list' => true,
			/* translators: %s: count. */
			'label_count'               => _n_noop( 'Expired <span class="count">(%s)</span>', 'Expired <span class="count">(%s)</span>', 'kajkhoj' ),
		)
	);
}
add_action( 'init', 'kajkhoj_register_statuses' );

/** Enough terms that a fresh install is not an empty form. */
function kajkhoj_seed_terms(): void {
	$categories = array(
		'it'         => __( 'IT and software', 'kajkhoj' ),
		'sales'      => __( 'Sales and marketing', 'kajkhoj' ),
		'accounts'   => __( 'Accounts and finance', 'kajkhoj' ),
		'education'  => __( 'Education', 'kajkhoj' ),
		'healthcare' => __( 'Healthcare', 'kajkhoj' ),
		'garments'   => __( 'Garments and textile', 'kajkhoj' ),
	);

	foreach ( $categories as $slug => $name ) {
		if ( ! term_exists( $slug, 'kajkhoj_category' ) ) {
			wp_insert_term( $name, 'kajkhoj_category', array( 'slug' => $slug ) );
		}
	}

	$locations = array(
		'chattogram' => __( 'Chattogram', 'kajkhoj' ),
		'dhaka'      => __( 'Dhaka', 'kajkhoj' ),
		'sylhet'     => __( 'Sylhet', 'kajkhoj' ),
		'remote'     => __( 'Remote', 'kajkhoj' ),
	);

	foreach ( $locations as $slug => $name ) {
		if ( ! term_exists( $slug, 'kajkhoj_location' ) ) {
			wp_insert_term( $name, 'kajkhoj_location', array( 'slug' => $slug ) );
		}
	}

	$types = array(
		'full-time'  => __( 'Full-time', 'kajkhoj' ),
		'part-time'  => __( 'Part-time', 'kajkhoj' ),
		'contract'   => __( 'Contract', 'kajkhoj' ),
		'internship' => __( 'Internship', 'kajkhoj' ),
	);

	foreach ( $types as $slug => $name ) {
		if ( ! term_exists( $slug, 'kajkhoj_type' ) ) {
			wp_insert_term( $name, 'kajkhoj_type', array( 'slug' => $slug ) );
		}
	}
}

/** Employment types in the order a job board lists them. */
function kajkhoj_employment_types(): array {
	$terms = get_terms(
		array(
			'taxonomy'   => 'kajkhoj_type',
			'hide_empty' => false,
		)
	);

	return is_wp_error( $terms ) ? array() : $terms;
}

/** Statuses an application can be in, as meta on the application post. */
function kajkhoj_application_states(): array {
	return array(
		'new'         => __( 'New', 'kajkhoj' ),
		'shortlisted' => __( 'Shortlisted', 'kajkhoj' ),
		'rejected'    => __( 'Rejected', 'kajkhoj' ),
	);
}
