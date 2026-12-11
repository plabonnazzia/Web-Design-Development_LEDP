<?php
/** Throwaway test helper for project 03: read the plugin's enquiries table. */
require_once __DIR__ . '/wp-load.php';
header( 'Content-Type: application/json' );

global $wpdb;
$table = folio_core_table();
$email = isset( $_GET['email'] ) ? sanitize_email( wp_unslash( $_GET['email'] ) ) : '';

if ( '' !== $email ) {
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE email = %s ORDER BY id DESC LIMIT 1", $email ), ARRAY_A );
	echo wp_json_encode( $row ? array_merge( array( 'found' => true ), $row ) : array( 'found' => false ) );
	exit;
}

echo wp_json_encode(
	array(
		'rows'      => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ),
		'by_status' => $wpdb->get_results( "SELECT status, COUNT(*) AS n FROM {$table} GROUP BY status", ARRAY_A ),
		'closed'    => function_exists( 'folio_core_enquiries_closed' ) ? (bool) folio_core_enquiries_closed() : null,
	)
);
