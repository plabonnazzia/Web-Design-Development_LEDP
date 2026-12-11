<?php
/** Throwaway test helper for project 01: read the plugin's custom table. */
require_once __DIR__ . '/wp-load.php';
header( 'Content-Type: application/json' );

global $wpdb;
$table = shikkha_core_table();

$ref = isset( $_GET['ref'] ) ? sanitize_text_field( wp_unslash( $_GET['ref'] ) ) : '';

if ( '' !== $ref ) {
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE reference = %s LIMIT 1", $ref ), ARRAY_A );
	echo wp_json_encode( $row ? array_merge( array( 'found' => true ), $row ) : array( 'found' => false ) );
	exit;
}

$counts = $wpdb->get_results( "SELECT status, COUNT(*) AS n FROM {$table} GROUP BY status", ARRAY_A );
echo wp_json_encode(
	array(
		'rows'     => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ),
		'statuses' => $counts,
	)
);
