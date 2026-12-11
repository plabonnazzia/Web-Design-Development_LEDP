<?php
/**
 * Throwaway WXR writer for project 06. Emits the demo board (jobs, applications,
 * pages, notes) in WordPress eXtended RSS 1.2 so the real importer can read it.
 */
require_once __DIR__ . '/wp-load.php';

header( 'Content-Type: text/xml; charset=UTF-8' );

function cdata( $s ) {
	return '<![CDATA[' . str_replace( ']]>', ']]]]><![CDATA[>', (string) $s ) . ']]>';
}

$deadlines = array(
	'warehouse-supervisor'        => '2027-01-05',
	'web-design-intern'           => '2027-01-12',
	'sales-executive-fmcg'        => '2027-01-19',
	'accounts-officer'            => '2027-01-26',
	'merchandiser-knitwear'       => '2027-02-02',
	'front-end-developer-vue'     => '2027-02-09',
	'data-entry-operator'         => '2027-02-16',
	'junior-php-developer'        => '2027-02-23',
	'content-writer-contract'     => '2027-03-02',
	'backend-developer-node'      => '2027-03-09',
	'ielts-instructor'            => '2027-03-16',
	'staff-nurse-night-shift'     => '2027-03-23',
	'customer-support-bengali-english' => '2027-03-30',
	'graphic-designer'            => '2026-11-30',
	'marketing-officer-pending-review' => '2027-02-28',
);

echo '<?xml version="1.0" encoding="UTF-8" ?>' . "\n";
?>
<!--
  Demo content for project 06 (Kajkhoj). Every company, salary and reference
  number below is invented. Import with Tools -> Import -> WordPress.

  Closing dates are fixed dates in this file. The board hides a job once its
  closing date has passed, so if you import this after March 2027 the board
  will look empty until you edit the "_kajkhoj_deadline" fields.
-->
<rss version="2.0"
	xmlns:excerpt="http://wordpress.org/export/1.2/excerpt/"
	xmlns:content="http://purl.org/rss/1.0/modules/content/"
	xmlns:wfw="http://wellformedweb.org/CommentAPI/"
	xmlns:dc="http://purl.org/dc/elements/1.1/"
	xmlns:wp="http://wordpress.org/export/1.2/">
<channel>
	<title>Kajkhoj — demo content</title>
	<link>http://example.test</link>
	<description>A fictional job board for the Kajkhoj theme demo.</description>
	<pubDate>Thu, 10 Dec 2026 09:00:00 +0000</pubDate>
	<language>en-GB</language>
	<wp:wxr_version>1.2</wp:wxr_version>
	<wp:base_site_url>http://example.test</wp:base_site_url>
	<wp:base_blog_url>http://example.test</wp:base_blog_url>
	<wp:author>
		<wp:author_id>1</wp:author_id>
		<wp:author_login><![CDATA[admin]]></wp:author_login>
		<wp:author_email><![CDATA[admin@example.com]]></wp:author_email>
		<wp:author_display_name><![CDATA[Demo Admin]]></wp:author_display_name>
		<wp:author_first_name><![CDATA[]]></wp:author_first_name>
		<wp:author_last_name><![CDATA[]]></wp:author_last_name>
	</wp:author>
<?php
// Terms.
foreach ( array( 'kajkhoj_category', 'kajkhoj_location', 'kajkhoj_type' ) as $tax ) {
	$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false ) );

	foreach ( $terms as $term ) {
		echo "\t<wp:term>\n";
		echo "\t\t<wp:term_id>" . (int) $term->term_id . "</wp:term_id>\n";
		echo "\t\t<wp:term_taxonomy>{$tax}</wp:term_taxonomy>\n";
		echo "\t\t<wp:term_slug>" . kj6_attr( $term->slug ) . "</wp:term_slug>\n";
		echo "\t\t<wp:term_parent>" . kj6_attr( $term->parent ? get_term( $term->parent )->slug : '' ) . "</wp:term_parent>\n";
		echo "\t\t<wp:term_name>" . kj6_attr( $term->name ) . "</wp:term_name>\n";
		echo "\t</wp:term>\n";
	}
}

function kj6_attr( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES | ENT_XML1, 'UTF-8' );
}

function emit_item( WP_Post $post, array $taxes, array $meta_override = array(), array $skip_meta = array() ) {
	$date     = $post->post_date;
	$date_gmt = $post->post_date_gmt;
	?>
	<item>
		<title><?php echo cdata( $post->post_title ); ?></title>
		<link><?php echo kj6_attr( get_permalink( $post ) ); ?></link>
		<pubDate><?php echo kj6_attr( mysql2date( 'D, d M Y H:i:s +0000', $date_gmt, false ) ); ?></pubDate>
		<dc:creator><![CDATA[admin]]></dc:creator>
		<guid isPermaLink="false"><?php echo kj6_attr( 'http://example.test/?p=' . $post->ID ); ?></guid>
		<description></description>
		<content:encoded><?php echo cdata( $post->post_content ); ?></content:encoded>
		<excerpt:encoded><?php echo cdata( $post->post_excerpt ); ?></excerpt:encoded>
		<wp:post_id><?php echo (int) $post->ID; ?></wp:post_id>
		<wp:post_date><?php echo cdata( $date ); ?></wp:post_date>
		<wp:post_date_gmt><?php echo cdata( $date_gmt ); ?></wp:post_date_gmt>
		<wp:post_modified><?php echo cdata( $post->post_modified ); ?></wp:post_modified>
		<wp:post_modified_gmt><?php echo cdata( $post->post_modified_gmt ); ?></wp:post_modified_gmt>
		<wp:comment_status><![CDATA[<?php echo $post->comment_status; ?>]]></wp:comment_status>
		<wp:ping_status><![CDATA[<?php echo $post->ping_status; ?>]]></wp:ping_status>
		<wp:post_name><![CDATA[<?php echo $post->post_name; ?>]]></wp:post_name>
		<wp:status><![CDATA[<?php echo $post->post_status; ?>]]></wp:status>
		<wp:post_parent><?php echo (int) $post->post_parent; ?></wp:post_parent>
		<wp:menu_order><?php echo (int) $post->menu_order; ?></wp:menu_order>
		<wp:post_type><![CDATA[<?php echo $post->post_type; ?>]]></wp:post_type>
		<wp:post_password><![CDATA[]]></wp:post_password>
		<wp:is_sticky>0</wp:is_sticky>
<?php
	foreach ( $taxes as $tax ) {
		$terms = get_the_terms( $post->ID, $tax );

		if ( ! is_array( $terms ) ) {
			continue;
		}

		foreach ( $terms as $t ) {
			echo "\t\t<category domain=\"" . kj6_attr( $tax ) . "\" nicename=\"" . kj6_attr( $t->slug ) . "\">" . cdata( $t->name ) . "</category>\n";
		}
	}

	$all = get_post_meta( $post->ID );

	foreach ( $all as $key => $values ) {
		if ( in_array( $key, $skip_meta, true ) || '_edit_lock' === $key || '_edit_last' === $key ) {
			continue;
		}

		$value = $values[0];

		if ( isset( $meta_override[ $key ] ) ) {
			$value = $meta_override[ $key ];
		}

		echo "\t\t<wp:postmeta>\n";
		echo "\t\t\t<wp:meta_key>" . cdata( $key ) . "</wp:meta_key>\n";
		echo "\t\t\t<wp:meta_value>" . cdata( $value ) . "</wp:meta_value>\n";
		echo "\t\t</wp:postmeta>\n";
	}
	?>
	</item>
	<?php
}

// Jobs.
$jobs = get_posts( array( 'post_type' => 'kajkhoj_job', 'post_status' => 'any', 'numberposts' => -1, 'orderby' => 'date', 'order' => 'DESC' ) );

foreach ( $jobs as $job ) {
	$override = array();

	if ( isset( $deadlines[ $job->post_name ] ) ) {
		$override['_kajkhoj_deadline'] = $deadlines[ $job->post_name ];
	}

	emit_item( $job, array( 'kajkhoj_category', 'kajkhoj_location', 'kajkhoj_type' ), $override, array( '_kajkhoj_expired_at', '_kajkhoj_moderated_at', '_kajkhoj_submitted_from' ) );
}

// Applications.
$apps = get_posts( array( 'post_type' => 'kajkhoj_application', 'post_status' => 'any', 'numberposts' => -1 ) );

foreach ( $apps as $app ) {
	emit_item( $app, array(), array(), array() );
}

// Pages and notes.
foreach ( array( 'page' => array( 'home', 'post-a-job', 'about', 'notes' ), 'post' => null ) as $type => $slugs ) {
	$posts = get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'numberposts' => -1 ) );

	foreach ( $posts as $p ) {
		if ( 'page' === $type && ! in_array( $p->post_name, $slugs, true ) ) {
			continue;
		}

		if ( 'post' === $type && ! in_array( $p->post_name, array( 'how-a-listing-expires', 'why-there-is-no-cv-upload' ), true ) ) {
			continue;
		}

		emit_item( $p, array( 'category' ), array(), array() );
	}
}
?>
</channel>
</rss>
