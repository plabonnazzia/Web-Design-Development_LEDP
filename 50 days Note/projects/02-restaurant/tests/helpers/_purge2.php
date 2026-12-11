<?php
/** Throwaway test helper for project 02: delete reservations the harness made. */
require_once __DIR__ . '/wp-load.php';
header( 'Content-Type: application/json' );

global $wpdb;
$table   = swad_core_table();
$deleted = (int) $wpdb->query( "DELETE FROM {$table} WHERE email LIKE '%@test.example'" );
echo wp_json_encode( array( 'deleted' => $deleted, 'remaining' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ) ) );
