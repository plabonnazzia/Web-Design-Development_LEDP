<?php
require_once __DIR__ . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
$what = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : 'status';
if ( 'off' === $what ) { deactivate_plugins( 'ghuraghuri-core/ghuraghuri-core.php' ); }
if ( 'on' === $what ) { activate_plugin( 'ghuraghuri-core/ghuraghuri-core.php' ); }
echo wp_json_encode( array( 'active' => is_plugin_active( 'ghuraghuri-core/ghuraghuri-core.php' ) ) );
