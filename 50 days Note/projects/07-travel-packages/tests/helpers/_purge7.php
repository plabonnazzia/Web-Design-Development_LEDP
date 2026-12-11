<?php
require_once __DIR__ . '/wp-load.php';

$out = array( 'bookings' => 0 );

// Bookings made by the harness.
// 'any' skips statuses registered with exclude_from_search, which the two
// booking statuses are — so every status is listed explicitly.
$statuses = array( 'pending', 'draft', 'publish', 'ghuraghuri_confirmed', 'ghuraghuri_cancelled' );

foreach ( get_posts( array( 'post_type' => 'ghuraghuri_booking', 'post_status' => $statuses, 'numberposts' => -1 ) ) as $b ) {
	$mail = (string) get_post_meta( $b->ID, '_ghuraghuri_email', true );

	if ( false !== strpos( $mail, '@test.example' ) ) {
		wp_delete_post( $b->ID, true );
		$out['bookings']++;
	}
}

// Restore the calendars and the one price the harness edits.
$tour = get_page_by_path( 'sundarbans-three-nights-by-launch', OBJECT, 'ghuraghuri_package' );

if ( $tour ) {
	update_post_meta( $tour->ID, '_ghuraghuri_departures', "2027-01-08 | 12 | 0\n2027-02-05 | 12 | 0\n2027-06-20 | 10 | -1200" );
	update_post_meta( $tour->ID, '_ghuraghuri_base_price', 18500 );
	update_post_meta( $tour->ID, '_ghuraghuri_itinerary', "Day 1 | Dhaka to Mongla | Overnight bus, breakfast at the launch ghat, board at nine.\nDay 2 | Kotka | Three hours down the Passur; afternoon walk to the Jamtala watchtower.\nDay 3 | Kochikhali | Early boat to Kochikhali, forest walk with an armed guard, evening on the deck.\nDay 4 | Back to Khulna | Morning at the Karamjal breeding centre, bus home after lunch." );
	delete_transient( 'ghuraghuri_notices_' . get_current_user_id() );
}

$cox = get_page_by_path( 'coxs-bazar-weekend', OBJECT, 'ghuraghuri_package' );

if ( $cox ) {
	update_post_meta( $cox->ID, '_ghuraghuri_departures', "2027-01-16 | 24 | 0\n2027-01-30 | 6 | 500" );
}

global $wpdb;
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_ghuraghuri_%' OR option_name LIKE '_transient_timeout_ghuraghuri_%'" );

echo wp_json_encode( $out );
