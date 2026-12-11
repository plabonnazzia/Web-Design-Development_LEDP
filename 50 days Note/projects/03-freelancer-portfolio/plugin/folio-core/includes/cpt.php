<?php
/**
 * CPT: portfolio project (a case study).
 *
 * The archive is the work index. Each project is a case study page: brief,
 * what I did, the outcome. That is content, so it is a CPT — and it is the
 * reason this plugin is not just a form handler.
 *
 * @package FolioCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the project CPT. */
function folio_core_register_cpt(): void {
	register_post_type(
		'folio_project',
		array(
			'labels'             => array(
				'name'               => _x( 'Projects', 'post type general name', 'folio-core' ),
				'singular_name'      => _x( 'Project', 'post type singular name', 'folio-core' ),
				'menu_name'          => _x( 'Portfolio', 'admin menu', 'folio-core' ),
				'add_new'            => __( 'Add project', 'folio-core' ),
				'add_new_item'       => __( 'Add new project', 'folio-core' ),
				'edit_item'          => __( 'Edit project', 'folio-core' ),
				'new_item'           => __( 'New project', 'folio-core' ),
				'view_item'          => __( 'View project', 'folio-core' ),
				'search_items'       => __( 'Search projects', 'folio-core' ),
				'not_found'          => __( 'No projects yet.', 'folio-core' ),
				'not_found_in_trash' => __( 'No projects in the bin.', 'folio-core' ),
				'all_items'          => __( 'All projects', 'folio-core' ),
				'archives'           => __( 'Work', 'folio-core' ),
				'featured_image'     => __( 'Project cover', 'folio-core' ),
			),
			'public'             => true,
			'has_archive'        => 'work',
			'rewrite'            => array(
				'slug'       => 'work',
				'with_front' => false,
			),
			'menu_icon'          => 'dashicons-portfolio',
			'menu_position'      => 21,
			'supports'           => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'page-attributes' ),
			'taxonomies'         => array( 'folio_skill' ),
			'show_in_rest'       => true,
			'rest_base'          => 'projects',
			'publicly_queryable' => true,
		)
	);
}
add_action( 'init', 'folio_core_register_cpt' );

/** Admin columns: cover, client, year — what you scan a portfolio list for. */
function folio_core_project_columns( array $columns ): array {
	$new = array();

	foreach ( $columns as $key => $label ) {
		if ( 'title' === $key ) {
			$new['folio_cover'] = __( 'Cover', 'folio-core' );
		}

		$new[ $key ] = $label;

		if ( 'title' === $key ) {
			$new['folio_client'] = __( 'Client', 'folio-core' );
			$new['folio_year']   = __( 'Year', 'folio-core' );
		}
	}

	return $new;
}
add_filter( 'manage_folio_project_posts_columns', 'folio_core_project_columns' );

/** Fill the columns. */
function folio_core_project_column_content( string $column, int $post_id ): void {
	switch ( $column ) {
		case 'folio_cover':
			echo has_post_thumbnail( $post_id )
				? get_the_post_thumbnail(
					$post_id,
					array( 64, 48 ),
					array(
						'style' => 'width:64px;height:48px;object-fit:cover;border-radius:3px;',
						'alt'   => '',
					)
				)
				: '<span aria-hidden="true">—</span>';
			break;

		case 'folio_client':
			$client = (string) get_post_meta( $post_id, '_folio_client', true );
			echo '' !== $client ? esc_html( $client ) : '<span aria-hidden="true">—</span>';
			break;

		case 'folio_year':
			$year = (string) get_post_meta( $post_id, '_folio_year', true );
			echo '' !== $year ? esc_html( $year ) : '<span aria-hidden="true">—</span>';
			break;
	}
}
add_action( 'manage_folio_project_posts_custom_column', 'folio_core_project_column_content', 10, 2 );
