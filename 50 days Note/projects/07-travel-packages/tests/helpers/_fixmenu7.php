<?php
require_once __DIR__ . '/wp-load.php';
$menus = wp_get_nav_menus();
if ( $menus ) {
	set_theme_mod( 'nav_menu_locations', array( 'primary' => $menus[0]->term_id ) );
	echo wp_json_encode( array( 'menu' => $menus[0]->term_id, 'items' => $menus[0]->count ) );
} else {
	echo 'no menus';
}
