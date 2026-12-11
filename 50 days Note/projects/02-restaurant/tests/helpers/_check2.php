<?php
/** Throwaway test helper for project 02: read the plugin's reservations table. */
require_once __DIR__ . '/wp-load.php';
header( 'Content-Type: application/json' );

global $wpdb;
$table = swad_core_table();
$code  = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : '';

if ( '' !== $code ) {
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE code = %s LIMIT 1", $code ), ARRAY_A );
	echo wp_json_encode( $row ? array_merge( array( 'found' => true ), $row ) : array( 'found' => false ) );
	exit;
}

$by_status = $wpdb->get_results( "SELECT status, COUNT(*) AS n FROM {$table} GROUP BY status", ARRAY_A );
echo wp_json_encode(
	array(
		'rows'      => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ),
		'by_status' => $by_status,
		'capacity'  => swad_core_slot_capacity_total(),
		'max_party' => swad_core_max_party(),
	)
);
