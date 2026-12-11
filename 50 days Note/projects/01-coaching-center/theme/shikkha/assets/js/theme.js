/* =====================================================================
   Shikkha theme JS
   1) dark-mode toggle (the no-flash boot runs inline in <head>)
   2) sticky-header shadow
   3) mark the current nav item on the front page for in-page anchors
   Vanilla JS only — no jQuery dependency.
   ===================================================================== */

( function () {
	'use strict';

	var STORAGE_KEY = 'shikkha.theme';
	var root = document.documentElement;
	var toggle = document.getElementById( 'theme-toggle' );

	/* ---------- 1. Dark mode ---------- */

	function currentMode() {
		return root.getAttribute( 'data-theme' ) === 'dark' ? 'dark' : 'light';
	}

	function labelFor( mode ) {
		// The button's action, not its state — screen readers announce this
		return mode === 'dark'
			? ( toggle.getAttribute( 'data-light-label' ) || 'Switch to light theme' )
			: ( toggle.getAttribute( 'data-dark-label' ) || 'Switch to dark theme' );
	}

	function applyMode( mode, persist ) {
		root.setAttribute( 'data-theme', mode );

		if ( toggle ) {
			toggle.setAttribute( 'aria-pressed', mode === 'dark' ? 'true' : 'false' );
			toggle.setAttribute( 'aria-label', labelFor( mode ) );
		}

		if ( persist ) {
			try {
				window.localStorage.setItem( STORAGE_KEY, mode );
			} catch ( e ) {
				// Private mode / storage disabled: the choice simply does not persist.
			}
		}
	}

	if ( toggle ) {
		applyMode( currentMode(), false );

		toggle.addEventListener( 'click', function () {
			applyMode( currentMode() === 'dark' ? 'light' : 'dark', true );
		} );
	}

	/* Follow the OS while the visitor has not chosen explicitly */
	if ( window.matchMedia ) {
		var media = window.matchMedia( '(prefers-color-scheme: dark)' );

		var onSystemChange = function ( event ) {
			var stored = null;
			try {
				stored = window.localStorage.getItem( STORAGE_KEY );
			} catch ( e ) {
				stored = null;
			}

			if ( ! stored ) {
				applyMode( event.matches ? 'dark' : 'light', false );
			}
		};

		if ( typeof media.addEventListener === 'function' ) {
			media.addEventListener( 'change', onSystemChange );
		}
	}

	/* ---------- 2. Header shadow ---------- */

	var header = document.querySelector( '.site-header' );

	if ( header ) {
		var syncHeader = function () {
			header.classList.toggle( 'is-scrolled', window.scrollY > 8 );
		};

		syncHeader();
		window.addEventListener( 'scroll', syncHeader, { passive: true } );
	}

	/* ---------- 3. Nothing else ---------- */

	if ( window.console && window.console.debug ) {
		window.console.debug( '[shikkha] theme ready, mode =', currentMode() );
	}
}() );
