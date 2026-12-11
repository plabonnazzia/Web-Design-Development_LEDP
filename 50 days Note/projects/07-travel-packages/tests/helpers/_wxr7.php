<?php
/** Throwaway WXR writer for project 07. */
require_once __DIR__ . '/wp-load.php';
header( 'Content-Type: text/xml; charset=UTF-8' );

function cdata( $s ) {
	return '<![CDATA[' . str_replace( ']]>', ']]]]><![CDATA[>', (string) $s ) . ']]>';
}
function attr7( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES | ENT_XML1, 'UTF-8' );
}

echo '<?xml version="1.0" encoding="UTF-8" ?>' . "\n";
?>
<!--
  Demo content for project 07 (Ghuraghuri). Every tour, price, date and seat
  count below is invented. Import with Tools -> Import -> WordPress.

  Departure dates are fixed dates in this file. A date in the past is dropped by
  the plugin on save, so if you import this after January 2027 some calendars
  will be empty — edit the departure field on the tour.
-->
<rss version="2.0"
	xmlns:excerpt="http://wordpress.org/export/1.2/excerpt/"
	xmlns:content="http://purl.org/rss/1.0/modules/content/"
	xmlns:wfw="http://wellformedweb.org/CommentAPI/"
	xmlns:dc="http://purl.org/dc/elements/1.1/"
	xmlns:wp="http://wordpress.org/export/1.2/">
<channel>
	<title>Ghuraghuri — demo content</title>
	<link>http://example.test</link>
	<description>A fictional tour operator for the Ghuraghuri theme demo.</description>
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
foreach ( array( 'ghuraghuri_region', 'ghuraghuri_style' ) as $tax ) {
	foreach ( get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false ) ) as $term ) {
		echo "\t<wp:term>\n";
		echo "\t\t<wp:term_id>" . (int) $term->term_id . "</wp:term_id>\n";
		echo "\t\t<wp:term_taxonomy>{$tax}</wp:term_taxonomy>\n";
		echo "\t\t<wp:term_slug>" . attr7( $term->slug ) . "</wp:term_slug>\n";
		echo "\t\t<wp:term_parent>" . attr7( $term->parent ? get_term( $term->parent )->slug : '' ) . "</wp:term_parent>\n";
		echo "\t\t<wp:term_name>" . attr7( $term->name ) . "</wp:term_name>\n";
		echo "\t</wp:term>\n";
	}
}

function emit7( WP_Post $post, array $taxes ) {
	?>
	<item>
		<title><?php echo cdata( $post->post_title ); ?></title>
		<link><?php echo attr7( get_permalink( $post ) ); ?></link>
		<pubDate><?php echo attr7( mysql2date( 'D, d M Y H:i:s +0000', $post->post_date_gmt, false ) ); ?></pubDate>
		<dc:creator><![CDATA[admin]]></dc:creator>
		<guid isPermaLink="false"><?php echo attr7( 'http://example.test/?p=' . $post->ID ); ?></guid>
		<description></description>
		<content:encoded><?php echo cdata( $post->post_content ); ?></content:encoded>
		<excerpt:encoded><?php echo cdata( $post->post_excerpt ); ?></excerpt:encoded>
		<wp:post_id><?php echo (int) $post->ID; ?></wp:post_id>
		<wp:post_date><?php echo cdata( $post->post_date ); ?></wp:post_date>
		<wp:post_date_gmt><?php echo cdata( $post->post_date_gmt ); ?></wp:post_date_gmt>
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
			echo "\t\t<category domain=\"" . attr7( $tax ) . "\" nicename=\"" . attr7( $t->slug ) . "\">" . cdata( $t->name ) . "</category>\n";
		}
	}

	foreach ( get_post_meta( $post->ID ) as $key => $values ) {
		if ( '_edit_lock' === $key || '_edit_last' === $key ) {
			continue;
		}

		echo "\t\t<wp:postmeta>\n\t\t\t<wp:meta_key>" . cdata( $key ) . "</wp:meta_key>\n\t\t\t<wp:meta_value>" . cdata( $values[0] ) . "</wp:meta_value>\n\t\t</wp:postmeta>\n";
	}
	?>
	</item>
	<?php
}

foreach ( get_posts( array( 'post_type' => 'ghuraghuri_package', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'date', 'order' => 'DESC' ) ) as $tour ) {
	emit7( $tour, array( 'ghuraghuri_region', 'ghuraghuri_style' ) );
}

foreach ( array( 'page' => array( 'home', 'about', 'notes' ), 'post' => array( 'why-we-cap-groups-at-sixteen', 'what-a-deposit-actually-holds' ) ) as $type => $slugs ) {
	foreach ( get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'numberposts' => -1 ) ) as $p ) {
		if ( ! in_array( $p->post_name, $slugs, true ) ) {
			continue;
		}

		emit7( $p, 'post' === $type ? array( 'category' ) : array() );
	}
}
?>
</channel>
</rss>
