<?php
require_once __DIR__ . '/wp-load.php';

// Remove the duplicate filter bar I pasted into the home page.
$home = get_page_by_path( 'home' );
if ( $home ) {
	wp_update_post( array(
		'ID' => $home->ID,
		'post_content' => "<!-- wp:paragraph --><p>Kajkhoj lists jobs across Chattogram, Dhaka, Sylhet and remote-first teams. Filter by category, location, employment type or a minimum salary — every result set has its own URL, so you can bookmark it or send it to a friend.</p><!-- /wp:paragraph -->\n[kajkhoj_filters title=\"Filter the board\"]\n[kajkhoj_jobs count=\"6\"]",
	) );
}

$today = current_time( 'Y-m-d' );

$jobs = array(
	array( 'Junior PHP Developer', 'Karnaphuli Softworks', 'it', 'chattogram', 'full-time', 28000, 38000, '2 years', 2, '1', 'publish', 12,
		"<p>We build billing tools for small logistics firms. You will work on a PHP 8 codebase, write WordPress plugins, and pair with a senior on code review three days a week.</p>\n<h3>You will</h3>\n<ul><li>Ship features to a live product every fortnight.</li><li>Write SQL that survives a 200k-row table.</li><li>Read other people's code before writing your own.</li></ul>\n<h3>You need</h3>\n<ul><li>PHP, HTML, CSS and enough JavaScript to fix a form.</li><li>Git, and the habit of a small commit.</li></ul>" ),
	array( 'Front-end Developer (Vue)', 'Pahartali Digital', 'it', 'chattogram', 'full-time', 40000, 55000, '3 years', 1, '1', 'publish', 9,
		"<p>A product team of eight looking for someone who cares about accessibility as much as animation.</p>\n<ul><li>Vue 3 + Vite.</li><li>Design tokens handed over in Figma.</li><li>WCAG 2.2 AA is the bar, not the aspiration.</li></ul>" ),
	array( 'Accounts Officer', 'Chattogram Steel Mills', 'accounts', 'chattogram', 'full-time', 22000, 26000, '1 year', 1, '', 'publish', 5,
		"<p>Receivables, bank reconciliation and monthly statements for a mid-sized manufacturer.</p>\n<p>BBA in accounting preferred; Tally or a similar package required.</p>" ),
	array( 'IELTS Instructor', 'Coastal Language Centre', 'education', 'chattogram', 'part-time', 18000, 24000, '2 years', 3, '', 'publish', 18,
		"<p>Evening batches, four days a week, six students per batch. We supply the material; you supply the patience.</p>" ),
	array( 'Staff Nurse (Night Shift)', 'Chittagong Care Hospital', 'healthcare', 'chattogram', 'full-time', 25000, 32000, '1 year', 4, '', 'publish', 21,
		"<p>Night-shift nursing on a 24-bed medical ward. BSc or Diploma in Nursing with a valid BNC registration.</p>\n<p>Shift allowance on top of the salary band.</p>" ),
	array( 'Merchandiser — Knitwear', 'Karnafuli Apparels', 'garments', 'chattogram', 'full-time', 30000, 45000, '3 years', 2, '', 'publish', 7,
		"<p>Follow up with buyers, sample rooms and the floor. Written English matters more than a perfect CV.</p>" ),
	array( 'Sales Executive (FMCG)', 'Meghna Distribution', 'sales', 'chattogram', 'full-time', 20000, 30000, '0-2 years', 6, '', 'publish', 3,
		"<p>Territory sales across Hathazari and Sitakunda. Motorbike and licence required.</p>" ),
	array( 'Backend Developer — Node', 'Dhaka Fintech Lab', 'it', 'dhaka', 'full-time', 70000, 95000, '4 years', 1, '1', 'publish', 14,
		"<p>Payments infrastructure. Postgres, queues, idempotency, and a lot of thinking about what happens when a request arrives twice.</p>" ),
	array( 'Customer Support (Bengali + English)', 'Sylhet Cloud', 'it', 'sylhet', 'full-time', 24000, 30000, '1 year', 2, '1', 'publish', 25,
		"<p>Answer tickets for a hosting company. Clear writing in both languages is the whole job.</p>" ),
	array( 'Data Entry Operator', 'Remote Books BD', 'accounts', 'remote', 'part-time', 12000, 16000, '0-1 years', 3, '1', 'publish', 10,
		"<p>Twenty hours a week from anywhere, invoices into a ledger. Accuracy over speed.</p>" ),
	array( 'Web Design Intern', 'Kajkhoj Studio', 'it', 'chattogram', 'internship', 8000, 10000, 'none', 2, '1', 'publish', 2,
		"<p>Three months, three real projects, one mentor. You will do the boring parts too — that is the job.</p>" ),
	array( 'Content Writer (Contract)', 'Bay of Bengal Media', 'it', 'remote', 'contract', 0, 0, '2 years', 1, '1', 'publish', 30,
		"<p>Per-article contract, 1,200–1,800 words, technology and education. Rate agreed per piece; the salary field is deliberately left empty.</p>" ),
	// Closing today — should show "0 days" / soon, not yet expired.
	array( 'Warehouse Supervisor', 'Port City Logistics', 'garments', 'chattogram', 'full-time', 26000, 34000, '2 years', 1, '', 'publish', 0,
		"<p>Closes today. Night-shift supervision of a container yard crew.</p>" ),
	// Already past its closing date.
	array( 'Graphic Designer', 'Agora Print House', 'it', 'chattogram', 'part-time', 15000, 20000, '1 year', 1, '', 'publish', -6,
		"<p>This listing closed last week. It stays reachable so old links still explain themselves.</p>" ),
);

$created = array();

foreach ( $jobs as $j ) {
	list( $title, $company, $cat, $loc, $type, $min, $max, $exp, $vac, $remote, $status, $days, $body ) = $j;

	$existing = get_page_by_path( sanitize_title( $title ), OBJECT, 'kajkhoj_job' );
	if ( $existing ) { wp_delete_post( $existing->ID, true ); }

	$id = wp_insert_post( array(
		'post_type' => 'kajkhoj_job',
		'post_status' => 'publish',
		'post_title' => $title,
		'post_content' => $body,
		'post_excerpt' => wp_trim_words( wp_strip_all_tags( $body ), 30 ),
		'post_date' => gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - ( count( $created ) * 3600 * 6 ) ),
	), true );

	if ( is_wp_error( $id ) ) { echo "FAIL $title: " . $id->get_error_message() . "\n"; continue; }

	wp_set_object_terms( $id, $cat, 'kajkhoj_category' );
	wp_set_object_terms( $id, $loc, 'kajkhoj_location' );
	wp_set_object_terms( $id, $type, 'kajkhoj_type' );

	update_post_meta( $id, '_kajkhoj_company', $company );
	update_post_meta( $id, '_kajkhoj_salary_min', $min );
	update_post_meta( $id, '_kajkhoj_salary_max', $max );
	update_post_meta( $id, '_kajkhoj_deadline', gmdate( 'Y-m-d', current_time( 'timestamp' ) + ( $days * DAY_IN_SECONDS ) ) );
	update_post_meta( $id, '_kajkhoj_apply', 'jobs@' . sanitize_title( $company ) . '.example' );
	update_post_meta( $id, '_kajkhoj_experience', $exp );
	update_post_meta( $id, '_kajkhoj_vacancies', $vac );
	update_post_meta( $id, '_kajkhoj_remote', $remote );
	update_post_meta( $id, '_kajkhoj_reference', kajkhoj_new_reference() );

	$created[] = array( $id, $title, $loc, $type, $cat, $days );
	echo "job $id  $title  ({$days}d)\n";
}

// One job waiting for review, and one already archived as expired by hand.
$pending = wp_insert_post( array(
	'post_type' => 'kajkhoj_job', 'post_status' => 'pending',
	'post_title' => 'Marketing Officer (pending review)',
	'post_content' => '<p>Submitted from the front end and waiting for a moderator. It must not appear on the board.</p>',
) );
update_post_meta( $pending, '_kajkhoj_company', 'Halda Foods' );
update_post_meta( $pending, '_kajkhoj_deadline', gmdate( 'Y-m-d', current_time( 'timestamp' ) + ( 20 * DAY_IN_SECONDS ) ) );
update_post_meta( $pending, '_kajkhoj_salary_min', 24000 );
wp_set_object_terms( $pending, 'sales', 'kajkhoj_category' );
wp_set_object_terms( $pending, 'chattogram', 'kajkhoj_location' );
echo "pending job $pending\n";

// Applications: two new, one shortlisted.
$app_job = $created[0][0];
$apps = array(
	array( 'Nusrat Jahan', 'nusrat@example.com', '01812345678', 'new' ),
	array( 'Tanvir Ahmed', 'tanvir@example.com', '01798765432', 'new' ),
	array( 'Farhana Islam', 'farhana@example.com', '', 'shortlisted' ),
);
foreach ( $apps as $a ) {
	list( $name, $mail, $phone, $state ) = $a;
	$aid = wp_insert_post( array(
		'post_type' => 'kajkhoj_application',
		'post_status' => 'shortlisted' === $state ? 'private' : 'pending',
		'post_title' => $name . ' — Junior PHP Developer',
		'post_content' => 'I have two years of PHP, one WordPress plugin in production, and I can start in a month.',
	) );
	update_post_meta( $aid, '_kajkhoj_job_id', $app_job );
	update_post_meta( $aid, '_kajkhoj_job_name', 'Junior PHP Developer' );
	update_post_meta( $aid, '_kajkhoj_name', $name );
	update_post_meta( $aid, '_kajkhoj_email', $mail );
	update_post_meta( $aid, '_kajkhoj_phone', $phone );
	update_post_meta( $aid, '_kajkhoj_state', $state );
	update_post_meta( $aid, '_kajkhoj_cv', 'https://example.com/cv/' . sanitize_title( $name ) );
	echo "app $aid $name ($state)\n";
}

// Two blog notes so the Notes page has something.
foreach ( array( 'How a listing expires', 'Why there is no CV upload' ) as $i => $t ) {
	if ( get_page_by_path( sanitize_title( $t ), OBJECT, 'post' ) ) { continue; }
	wp_insert_post( array(
		'post_type' => 'post', 'post_status' => 'publish', 'post_title' => $t,
		'post_content' => '<p>Notes about how this demo board works, written so a reader can tell what is code and what is decoration.</p>',
		'post_date' => gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - ( ( $i + 1 ) * 86400 ) ),
	) );
}

update_option( 'kajkhoj_seed_ids', array_map( fn( $r ) => $r[0], $created ) );
echo "\ntotal published jobs: " . count( $created ) . "\n";
