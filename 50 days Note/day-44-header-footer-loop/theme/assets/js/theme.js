/* =====================================================================
   Shikkha theme JS — day 44.
   1) dark-mode toggle (the no-flash part runs inline in <head>)
   2) sticky-header shadow on scroll
   No jQuery needed; Bootstrap's bundle is already loaded separately.
   ===================================================================== */

( function () {
	'use strict';

	var STORAGE_KEY = 'shikkha.theme';
	var root = document.documentElement;
	var toggle = document.getElementById( 'theme-toggle' );

	/* ---------- 1. Dark mode toggle ---------- */

	function currentMode() {
		return root.getAttribute( 'data-theme' ) === 'dark' ? 'dark' : 'light';
	}

	function applyMode( mode ) {
		root.setAttribute( 'data-theme', mode );

		if ( ! toggle ) {
			return;
		}

		// aria-pressed describes the toggle's state; the label describes the action
		var goingDark = mode !== 'dark';
		toggle.setAttribute( 'aria-pressed', mode === 'dark' ? 'true' : 'false' );
		toggle.setAttribute(
			'aria-label',
			goingDark ? 'Switch to dark theme' : 'Switch to light theme'
		);

		try {
			window.localStorage.setItem( STORAGE_KEY, mode );
		} catch ( e ) {
			// Private mode: the choice simply does not persist. Not an error.
		}
	}

	if ( toggle ) {
		// Sync the button with whatever the inline script decided before paint
		applyMode( currentMode() );

		toggle.addEventListener( 'click', function () {
			applyMode( currentMode() === 'dark' ? 'light' : 'dark' );
		} );
	}

	/* Follow the OS preference while the visitor has not chosen explicitly */
	if ( window.matchMedia ) {
		var query = window.matchMedia( '(prefers-color-scheme: dark)' );
		var onChange = function ( event ) {
			var stored = null;
			try {
				stored = window.localStorage.getItem( STORAGE_KEY );
			} catch ( e ) {
				stored = null;
			}
			if ( ! stored ) {
				applyMode( event.matches ? 'dark' : 'light' );
			}
		};

		if ( typeof query.addEventListener === 'function' ) {
			query.addEventListener( 'change', onChange );
		}
	}

	/* ---------- 2. Sticky header shadow ---------- */

	var header = document.querySelector( '.site-header' );

	if ( header ) {
		var updateHeader = function () {
			header.classList.toggle( 'is-scrolled', window.scrollY > 8 );
		};

		updateHeader();
		window.addEventListener( 'scroll', updateHeader, { passive: true } );
	}
}() );
