<?php

/**
 * Structural accessibility checks on rendered HTML.
 *
 *   php tests/a11y-check.php page1.html page2.html ...
 *
 * This is not an accessibility audit. It cannot see whether a page looks right,
 * whether the colour contrast is enough, or whether a screen reader reads the
 * page in a sensible order — that needs a browser and a person. It checks the
 * things that can be decided from the markup alone, and which are the things that
 * are usually missing:
 *
 *   - one <h1>, and an html[lang];
 *   - a skip link and a <main id="main">;
 *   - every image has an alt attribute (empty is fine for decoration);
 *   - every form control has a label, or an aria-label, or is a hidden/submit;
 *   - every link has text or an aria-label;
 *   - every <button> says what type it is;
 *   - no duplicate id, and no inline event handler (the CSP would refuse it);
 *   - tables have a caption.
 */

declare( strict_types=1 );

$files = array_slice( $argv, 1 );
if ( array() === $files ) {
	fwrite( STDERR, "Usage: php tests/a11y-check.php page.html [page2.html ...]\n" );
	exit( 2 );
}

$pass = 0;
$fail = 0;

function report( string $file, bool $ok, string $message, int &$pass, int &$fail ): void {
	if ( $ok ) {
		$pass++;
		echo '  PASS  ' . $file . ': ' . $message . PHP_EOL;
		return;
	}

	$fail++;
	echo '  FAIL  ' . $file . ': ' . $message . PHP_EOL;
}

foreach ( $files as $file ) {
	$name = basename( $file );
	$html = is_file( $file ) ? (string) file_get_contents( $file ) : '';

	if ( '' === trim( $html ) ) {
		report( $name, false, 'the page is empty', $pass, $fail );
		continue;
	}

	$dom  = new DOMDocument();
	$prev = libxml_use_internal_errors( true );
	$dom->loadHTML( $html, LIBXML_NOWARNING | LIBXML_NOERROR );
	libxml_clear_errors();
	libxml_use_internal_errors( $prev );

	$xpath = new DOMXPath( $dom );

	// --- document skeleton -------------------------------------------------
	$htmlNode = $xpath->query( '//html' )->item( 0 );
	report( $name, null !== $htmlNode && '' !== trim( (string) $htmlNode->getAttribute( 'lang' ) ), 'html has a lang attribute', $pass, $fail );

	report( $name, 1 === $xpath->query( '//h1' )->length, 'exactly one h1 (' . $xpath->query( '//h1' )->length . ')', $pass, $fail );

	$main = $xpath->query( '//main[@id="main"]' )->item( 0 );
	report( $name, null !== $main, 'there is a <main id="main">', $pass, $fail );

	$skip = $xpath->query( '//a[@href="#main"]' )->item( 0 );
	report( $name, null !== $skip, 'there is a skip link to it', $pass, $fail );

	// --- images -------------------------------------------------------------
	$imagesWithoutAlt = 0;
	foreach ( $xpath->query( '//img' ) as $img ) {
		if ( ! $img instanceof DOMElement || ! $img->hasAttribute( 'alt' ) ) {
			$imagesWithoutAlt++;
		}
	}
	report( $name, 0 === $imagesWithoutAlt, 'every image has an alt attribute (' . $imagesWithoutAlt . ' without)', $pass, $fail );

	// --- form controls ------------------------------------------------------
	$unlabelled    = array();
	$labelledFor   = array();
	foreach ( $xpath->query( '//label[@for]' ) as $label ) {
		if ( $label instanceof DOMElement ) {
			$labelledFor[ $label->getAttribute( 'for' ) ] = true;
		}
	}

	foreach ( $xpath->query( '//input|//select|//textarea' ) as $control ) {
		if ( ! $control instanceof DOMElement ) {
			continue;
		}

		$type = strtolower( $control->getAttribute( 'type' ) );
		if ( 'hidden' === $type ) {
			continue;
		}

		$id      = $control->getAttribute( 'id' );
		$hasAria = $control->hasAttribute( 'aria-label' ) || $control->hasAttribute( 'aria-labelledby' );
		$wrapped = false;
		for ( $parent = $control->parentNode; $parent instanceof DOMElement; $parent = $parent->parentNode ) {
			if ( 'label' === strtolower( $parent->tagName ) ) {
				$wrapped = true;
				break;
			}
		}

		if ( ! $hasAria && ! $wrapped && ( '' === $id || ! isset( $labelledFor[ $id ] ) ) ) {
			$unlabelled[] = $control->tagName . ( '' === $id ? ' (no id)' : '#' . $id );
		}
	}
	report( $name, array() === $unlabelled, 'every form control has a label (' . implode( ', ', $unlabelled ) . ')', $pass, $fail );

	// --- links and buttons --------------------------------------------------
	$nameless = array();
	foreach ( $xpath->query( '//a[@href]' ) as $link ) {
		if ( ! $link instanceof DOMElement ) {
			continue;
		}
		// A link that is hidden from the accessibility tree (aria-hidden with
		// tabindex="-1" on a card image) is a second way to reach the same page.
		// It needs no name, because nobody is told about it.
		if ( 'true' === strtolower( $link->getAttribute( 'aria-hidden' ) ) ) {
			continue;
		}
		$text = trim( preg_replace( '/\s+/u', ' ', $link->textContent ) ?? '' );
		if ( '' === $text && ! $link->hasAttribute( 'aria-label' ) && ! $link->hasAttribute( 'title' ) ) {
			$nameless[] = $link->getAttribute( 'href' );
		}
	}
	report( $name, array() === $nameless, 'every link has a name (' . implode( ', ', $nameless ) . ')', $pass, $fail );

	$untypedButtons = 0;
	foreach ( $xpath->query( '//button' ) as $button ) {
		if ( $button instanceof DOMElement && ! $button->hasAttribute( 'type' ) ) {
			$untypedButtons++;
		}
	}
	report( $name, 0 === $untypedButtons, 'every button declares its type (' . $untypedButtons . ' without)', $pass, $fail );

	// --- ids and inline script ---------------------------------------------
	$ids   = array();
	$dupes = array();
	foreach ( $xpath->query( '//*[@id]' ) as $node ) {
		if ( ! $node instanceof DOMElement ) {
			continue;
		}
		$id = $node->getAttribute( 'id' );
		if ( isset( $ids[ $id ] ) ) {
			$dupes[] = $id;
		}
		$ids[ $id ] = true;
	}
	report( $name, array() === $dupes, 'no duplicate id (' . implode( ', ', array_unique( $dupes ) ) . ')', $pass, $fail );

	$inlineHandlers = $xpath->query( '//*[@onclick or @onsubmit or @onchange or @onload]' )->length;
	report( $name, 0 === $inlineHandlers, 'no inline event handlers (' . $inlineHandlers . ')', $pass, $fail );

	// --- tables -------------------------------------------------------------
	$bareTables = 0;
	foreach ( $xpath->query( '//table' ) as $table ) {
		if ( $table instanceof DOMElement && 0 === $xpath->query( 'caption', $table )->length ) {
			$bareTables++;
		}
	}
	report( $name, 0 === $bareTables, 'every table has a caption (' . $bareTables . ' without)', $pass, $fail );
}

echo PHP_EOL . '== ' . $pass . ' passed, ' . $fail . ' failed ==' . PHP_EOL;
exit( $fail > 0 ? 1 : 0 );
