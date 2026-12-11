<?php

/**
 * The 404 page, served by the built-in server through `-t public` only if PHP
 * routes there — with `php -S` a missing file falls through to index.php, so
 * index.php also answers unknown paths with this page and a 404 status.
 */

declare( strict_types=1 );

require dirname( __DIR__ ) . '/src/bootstrap.php';

http_response_code( 404 );
render_page( 'pages/404', array(), 'Page not found', 'There is no page at that address.' );
