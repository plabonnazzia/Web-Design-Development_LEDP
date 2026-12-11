<?php
require_once __DIR__ . '/wp-load.php';
header( 'Content-Type: application/json' );

$out = array( 'found' => false );

if ( isset( $_GET['title'] ) ) {
	$title = sanitize_text_field( wp_unslash( $_GET['title'] ) );
	$posts = get_posts(
		array(
			'post_type'   => 'kajkhoj_job',
			'post_status' => 'any',
			'title'       => $title,
			'numberposts' => 1,
		)
	);

	if ( $posts ) {
		$id = $posts[0]->ID;
		$out = array(
			'found'     => true,
			'id'        => $id,
			'status'    => get_post_status( $id ),
			'min'       => (string) get_post_meta( $id, '_kajkhoj_salary_min', true ),
			'max'       => (string) get_post_meta( $id, '_kajkhoj_salary_max', true ),
			'reference' => (string) get_post_meta( $id, '_kajkhoj_reference', true ),
			'source'    => (string) get_post_meta( $id, '_kajkhoj_submitted_from', true ),
			'deadline'  => (string) get_post_meta( $id, '_kajkhoj_deadline', true ),
		);
	}
}

if ( isset( $_GET['email'] ) ) {
	$email = sanitize_text_field( wp_unslash( $_GET['email'] ) );
	$posts = get_posts(
		array(
			'post_type'   => 'kajkhoj_application',
			'post_status' => 'any',
			'numberposts' => 1,
			'meta_key'    => '_kajkhoj_email',
			'meta_value'  => $email,
		)
	);
	$out['found'] = (bool) $posts;
	if ( $posts ) {
		$out['state'] = (string) get_post_meta( $posts[0]->ID, '_kajkhoj_state', true );
	}
}

echo wp_json_encode( $out );
