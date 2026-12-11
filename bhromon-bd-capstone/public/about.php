<?php

/**
 * About. Everything on this page is a statement about what the project is, and
 * what it is not — that is the point of the page.
 */

declare( strict_types=1 );

require dirname( __DIR__ ) . '/src/bootstrap.php';

render_page( 'pages/about', array(), 'About this project', 'What this site is, what it is not, and how it was built.' );
