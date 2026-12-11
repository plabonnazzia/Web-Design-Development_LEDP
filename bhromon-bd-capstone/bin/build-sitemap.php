<?php

/**
 * Write public/sitemap.xml for one domain.
 *
 * A sitemap has to contain absolute URLs, and this project deliberately does not

 * know where it will be deployed, so the base URL is an argument rather than a
 * guess:
 *
 *   php bin/build-sitemap.php --base=https://your-domain.example
 *
 * Published tours only — a draft is not in the sitemap, exactly as it is not on
 * the public site. The file it writes is ignored by git, because it belongs to
 * whichever domain the site is running on.
 */

declare( strict_types=1 );

require dirname( __DIR__ ) . '/src/bootstrap.php';

if ( PHP_SAPI !== 'cli' ) {
	http_response_code( 404 );
	exit;
}

$options = getopt( '', array( 'base:', 'help' ) );

if ( isset( $options['help'] ) || ! isset( $options['base'] ) ) {
	echo "Usage: php bin/build-sitemap.php --base=https://your-domain.example\n";
	exit( isset( $options['help'] ) ? 0 : 1 );
}

$base = trim( (string) $options['base'] );

if ( ! preg_match( '#^https?://[^/\s]+#', $base ) ) {
	echo "That base URL is not an http:// or https:// URL, so nothing was written.\n";
	exit( 1 );
}

$xml  = Seo::sitemap( $base );
$path = BHROMON_ROOT . '/public/sitemap.xml';

if ( false === file_put_contents( $path, $xml ) ) {
	echo "Could not write public/sitemap.xml. Check the permissions.\n";
	exit( 1 );
}

$count = count( Seo::sitemapEntries( $base ) );
echo 'Wrote public/sitemap.xml with ' . $count . ' URLs for ' . rtrim( $base, '/' ) . '.' . PHP_EOL;
echo 'robots.txt does not point at it yet: add a Sitemap: line to public/robots.txt once the domain is final.' . PHP_EOL;
