<?php
require_once __DIR__ . '/wp-load.php';
$out = array(
	'jobs' => array(),
	'apps' => array(),
	'pages' => array(),
	'posts' => array(),
	'terms' => array(),
);
foreach ( array( 'publish', 'pending', 'draft', 'kajkhoj_expired' ) as $st ) {
	$c = wp_count_posts( 'kajkhoj_job' );
	$out['jobs'][ $st ] = isset( $c->$st ) ? (int) $c->$st : 0;
}
$c = wp_count_posts( 'kajkhoj_application' );
$out['apps'] = array( 'pending' => (int) $c->pending, 'private' => (int) $c->private );
$out['pages'] = count( get_posts( array( 'post_type' => 'page', 'post_status' => 'any', 'numberposts' => -1 ) ) );
$out['posts'] = count( get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'numberposts' => -1 ) ) );
foreach ( array( 'kajkhoj_category', 'kajkhoj_location', 'kajkhoj_type' ) as $t ) {
	$out['terms'][ $t ] = wp_count_terms( array( 'taxonomy' => $t, 'hide_empty' => false ) );
}
$out['front'] = get_option( 'page_on_front' ) ? get_the_title( (int) get_option( 'page_on_front' ) ) : '(none)';
echo wp_json_encode( $out, JSON_PRETTY_PRINT );
