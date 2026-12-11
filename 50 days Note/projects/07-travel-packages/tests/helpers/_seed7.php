<?php
require_once __DIR__ . '/wp-load.php';

$today = current_time( 'Y-m-d' );

$tours = array(
	array(
		'Sundarbans Three Nights by Launch', 'sundarbans', array( 'wildlife', 'cruise' ), 4, 3, 18500, 30, 60, 6000, 2, 16, '1',
		"Four days down the Passur and the Bhola, sleeping on a wooden launch. Kotka, Kochikhali, and a morning spent looking at a mudbank until a deer walks across it.",
		"Day 1 | Dhaka to Mongla | Overnight bus, breakfast at the launch ghat, board at nine.\nDay 2 | Kotka | Three hours down the Passur; afternoon walk to the Jamtala watchtower.\nDay 3 | Kochikhali | Early boat to Kochikhali, forest walk with an armed guard, evening on the deck.\nDay 4 | Back to Khulna | Morning at the Karamjal breeding centre, bus home after lunch.",
		"2027-01-08 | 12 | 0\n2027-02-05 | 12 | 0\n2027-06-20 | 10 | -1200",
		"Launch with twin cabins and a generator that is off after ten\nAll meals from breakfast on day one\nForest permit and armed guard\nLife jackets that fit children",
		"Bus or train to Khulna\nAny alcohol\nTips for the boat crew",
	),
	array(
		'Srimangal Tea Trail', 'tea-country', array( 'culture' ), 3, 2, 9500, 30, 50, 4500, 2, 14, '',
		"Three days between the tea estates: a garden at first light, a seven-layer tea, and a walk through Lawachara looking for hoolock gibbons.",
		"Day 1 | Srimangal | Train from Dhaka, tea tasting at a garden bungalow, dinner at the club.\nDay 2 | Lawachara | Morning walk in the forest, afternoon at a pineapple farm.\nDay 3 | Madhabpur Lake | Sunrise on the lake, back to Dhaka by evening.",
		"2027-01-22 | 14 | 0\n2027-04-05 | 0 | 0",
		"Guesthouse for two nights\nAll meals\nForest guide and entry fees",
		"Train fare\nBicycles, if you want one",
	),
	array(
		'Sajek Ridge Walk', 'hill-tracts', array( 'trek' ), 4, 3, 14200, 25, 55, 5000, 2, 10, '1',
		"Four days on the ridges above the Sajek valley, walking between three para villages and sleeping in two of them.",
		"Day 1 | Khagrachari to Dighinala | Bus, then a jeep up the hill road.\nDay 2 | Ridge to Konglak | Six hours of walking, lunch at a jhiri.\nDay 3 | Ruilui Para | Dawn above the cloud line, afternoon with a weaving family.\nDay 4 | Down | Jeep to Khagrachari, bus home.",
		"2027-01-15 | 10 | 800\n2027-02-12 | 10 | 0",
		"Jeep transfers\nThree nights in para homestays\nA guide who lives on the ridge\nBreakfast and dinner",
		"Lunch on the road\nPorter, if you want one",
	),
	array(
		'Saint Martin Island Slow Week', 'coastal', array( 'cruise' ), 7, 6, 26500, 30, 60, 9000, 2, 16, '',
		"A week on the last island: the boat down the Naf, six nights in the same cottage, and nothing on the itinerary that starts before eight.",
		"Day 1 | Teknaf | Bus from Chattogram, overnight in Teknaf.\nDay 2 | Crossing | Morning ship to the island, afternoon on the west beach.\nDay 3 | North beach | Walk to the fishermen's end, sunset at the coconut grove.\nDay 4 | Chera Dwip | Boat to the southern spit, snorkelling if the water is clear.\nDay 5 | Free | Nothing scheduled. That is the point.\nDay 6 | Free | As above.\nDay 7 | Home | Afternoon ship back and the bus north.",
		"2027-01-10 | 16 | 0\n2027-03-14 | 16 | 0",
		"Six nights in a cottage with a fan and a veranda\nShip tickets both ways\nBreakfast every day\nTwo boat trips",
		"Bus to Teknaf\nLunch and dinner\nSnorkelling gear",
	),
	array(
		'Tanguar Haor Winter Cruise', 'haor', array( 'cruise', 'photography' ), 3, 2, 11500, 30, 65, 5000, 2, 20, '1',
		"Two nights on the water in Sunamganj: the watchtower at Tanguar, the Jadukata at sunrise, and a boatman who knows where the fish eagles nest.",
		"Day 1 | Sunamganj | Bus overnight, board at the ghat, lunch on the water.\nDay 2 | Tanguar Haor | Watchtower, then the Jadukata river for sunset.\nDay 3 | Back | Morning market at Tahirpur, bus home.",
		"2027-01-09 | 20 | 0\n2027-12-20 | 20 | 1500",
		"Two nights on the boat, twin bedding\nAll meals cooked on board\nLife jackets and a dinghy",
		"Bus to Sunamganj\nCamera fees at the watchtower",
	),
	array(
		'Bandarban Cultural Circuit', 'hill-tracts', array( 'culture' ), 5, 4, 16800, 25, 50, 6000, 2, 12, '',
		"Five days through Bandarban town, Milonchori and Chimbuk, with two nights in a Marma village and a day at Nilgiri.",
		"Day 1 | Bandarban | Bus from Chattogram, evening at the Golden Temple.\nDay 2 | Chimbuk | Jeep up, tea at the army post, night in a village.\nDay 3 | Nilgiri | Sunrise above the clouds, afternoon with a bamboo weaver.\nDay 4 | Milonchori | Walk down to the falls, return in the evening.\nDay 5 | Home | Morning at the market, bus back.",
		"2027-02-18 | 12 | 0",
		"Four nights, two of them in a village house\nJeep hire and permits\nGuide for five days\nBreakfast and dinner",
		"Lunch\nLiquor, which is not sold in the district",
	),
	array(
		"Cox's Bazar Weekend", 'coastal', array( 'culture' ), 2, 1, 6800, 40, 50, 3000, 2, 24, '',
		"Two days, one night, and a hotel room that actually faces the water. Himchari in the morning, a fish dinner on the beach at night.",
		"Day 1 | Cox's Bazar | Bus from Chattogram, check in, Himchari for sunset.\nDay 2 | Beach and back | Morning swim, noon bus home.",
		"2027-01-16 | 24 | 0\n2027-01-30 | 6 | 500",
		"One night in a sea-view room\nBreakfast\nA guide for the Himchari trip",
		"Bus fare\nEverything else you eat",
	),
	array(
		'Haor Photography Camp', 'haor', array( 'photography' ), 4, 3, 15900, 30, 55, 5500, 2, 8, '',
		"Four days built around light: two sunrises at the watchtower, one at the Jadukata, and a night on the water for stars.",
		"Day 1 | Sunamganj | Overnight bus, board, evening on the deck.\nDay 2 | Watchtower | Sunrise from the tower, midday class on the boat.\nDay 3 | Jadukata | Pre-dawn start, then the river's sandbanks.\nDay 4 | Back | Market, bus, home.",
		"2027-01-03 | 8 | -500",
		"Three nights on the boat\nAll meals\nA photographer who will look at your pictures",
		"Bus\nTripod, which you should bring",
	),
);

$made = array();

foreach ( $tours as $t ) {
	list( $title, $region, $styles, $days, $nights, $base, $deposit, $child, $single, $min, $max, $featured, $summary, $itinerary, $dates, $includes, $excludes ) = $t;

	$existing = get_page_by_path( sanitize_title( $title ), OBJECT, 'ghuraghuri_package' );

	if ( $existing ) {
		wp_delete_post( $existing->ID, true );
	}

	$id = wp_insert_post(
		array(
			'post_type'    => 'ghuraghuri_package',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_excerpt' => $summary,
			'post_content' => '<p>' . $summary . '</p><p>This description is demo copy. The itinerary, the calendar and the price are real fields — edit them under Tours.</p>',
			'post_date'    => gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - ( count( $made ) * 3600 * 5 ) ),
		),
		true
	);

	if ( is_wp_error( $id ) ) {
		echo "FAIL $title: " . $id->get_error_message() . "\n";
		continue;
	}

	wp_set_object_terms( $id, $region, 'ghuraghuri_region' );
	wp_set_object_terms( $id, $styles, 'ghuraghuri_style' );

	update_post_meta( $id, '_ghuraghuri_days', $days );
	update_post_meta( $id, '_ghuraghuri_nights', $nights );
	update_post_meta( $id, '_ghuraghuri_base_price', $base );
	update_post_meta( $id, '_ghuraghuri_deposit_pct', $deposit );
	update_post_meta( $id, '_ghuraghuri_child_pct', $child );
	update_post_meta( $id, '_ghuraghuri_single_supplement', $single );
	update_post_meta( $id, '_ghuraghuri_min_group', $min );
	update_post_meta( $id, '_ghuraghuri_max_group', $max );
	update_post_meta( $id, '_ghuraghuri_starts_city', 'Chattogram' );
	update_post_meta( $id, '_ghuraghuri_summary', $summary );
	update_post_meta( $id, '_ghuraghuri_featured', $featured );
	update_post_meta( $id, '_ghuraghuri_itinerary', ghuraghuri_itinerary_to_text( ghuraghuri_parse_itinerary( $itinerary )['rows'] ) );
	update_post_meta( $id, '_ghuraghuri_departures', ghuraghuri_departures_to_text( ghuraghuri_parse_departures( $dates )['rows'] ) );
	update_post_meta( $id, '_ghuraghuri_includes', $includes );
	update_post_meta( $id, '_ghuraghuri_excludes', $excludes );

	$made[] = array( $id, $title );
	echo "tour $id  $title\n";
}

// A draft that must stay out of every public query, and a tour with no calendar.
$draft = wp_insert_post(
	array(
		'post_type'    => 'ghuraghuri_package',
		'post_status'  => 'draft',
		'post_title'   => 'Rangamati Long Weekend (draft)',
		'post_content' => '<p>Not published yet.</p>',
	)
);
update_post_meta( $draft, '_ghuraghuri_base_price', 9000 );
echo "draft $draft\n";

$nodates = wp_insert_post(
	array(
		'post_type'    => 'ghuraghuri_package',
		'post_status'  => 'publish',
		'post_title'   => 'Nijhum Dwip Expedition (no dates yet)',
		'post_excerpt' => 'Waiting for the coast guard permit before we open any dates.',
		'post_content' => '<p>Permits pending. No departure dates are open, so the quote form says so.</p>',
	)
);
wp_set_object_terms( $nodates, 'coastal', 'ghuraghuri_region' );
update_post_meta( $nodates, '_ghuraghuri_days', 5 );
update_post_meta( $nodates, '_ghuraghuri_nights', 4 );
update_post_meta( $nodates, '_ghuraghuri_base_price', 21000 );
update_post_meta( $nodates, '_ghuraghuri_summary', 'Waiting for the coast guard permit.' );
update_post_meta( $nodates, '_ghuraghuri_departures', '' );
update_post_meta( $nodates, '_ghuraghuri_itinerary', '' );
echo "nodates $nodates\n";

// Two notes.
foreach ( array( 'Why we cap groups at sixteen', 'What a deposit actually holds' ) as $i => $title ) {
	wp_insert_post(
		array(
			'post_type'    => 'post',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_content' => '<p>A short note about how this demo operator works, written so a reader can tell what is code and what is decoration.</p>',
			'post_date'    => gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - ( ( $i + 1 ) * 86400 ) ),
		)
	);
}

echo "\npublished tours: " . count( $made ) . "\n";
