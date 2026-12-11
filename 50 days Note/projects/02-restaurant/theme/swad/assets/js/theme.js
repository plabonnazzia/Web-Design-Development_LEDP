/**
 * Swad — front-end behaviour.
 *
 * 63 lines of vanilla JS, no jQuery, no build step. Everything degrades: with
 * JavaScript off the navigation is a visible list of links, the hours are
 * printed, and the booking form posts normally.
 *
 * @package Swad
 */
( function () {
	'use strict';

	/* ---------------------------------------------------------------- nav -- */
	const toggle = document.querySelector( '[data-nav-toggle]' );
	const nav = document.querySelector( '[data-nav]' );

	if ( toggle && nav ) {
		const setOpen = ( open ) => {
			toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			nav.classList.toggle( 'is-open', open );
		};

		toggle.addEventListener( 'click', () => {
			setOpen( toggle.getAttribute( 'aria-expanded' ) !== 'true' );
		} );

		// Escape closes and returns focus to the button — the expectation for
		// any disclosure widget.
		document.addEventListener( 'keydown', ( event ) => {
			if ( 'Escape' === event.key && toggle.getAttribute( 'aria-expanded' ) === 'true' ) {
				setOpen( false );
				toggle.focus();
			}
		} );

		// Clicking a link inside the mobile menu closes it.
		nav.addEventListener( 'click', ( event ) => {
			if ( event.target.closest( 'a' ) ) {
				setOpen( false );
			}
		} );

		// Resizing up to desktop must not leave the menu in a half-open state.
		window.matchMedia( '(min-width: 900px)' ).addEventListener( 'change', ( event ) => {
			if ( event.matches ) {
				setOpen( false );
			}
		} );
	}

	/* ------------------------------------------------------- header shadow -- */
	const header = document.querySelector( '.site-header' );

	if ( header ) {
		let ticking = false;

		const update = () => {
			header.classList.toggle( 'is-scrolled', window.scrollY > 8 );
			ticking = false;
		};

		window.addEventListener(
			'scroll',
			() => {
				if ( ! ticking ) {
					window.requestAnimationFrame( update );
					ticking = true;
				}
			},
			{ passive: true }
		);

		update();
	}

	/* -------------------------------------------------- capacity read-out -- */
	/**
	 * The booking form shows the party-size select; when the guest changes the
	 * date or time we could ask the server how many covers are left. That would
	 * need a REST route, and this theme deliberately ships none — the server
	 * re-checks capacity on submit anyway (see swad_core_validate_booking()).
	 * The comment stays so the next developer knows it was a choice, not an
	 * oversight.
	 */

	/* ----------------------------------------------------------- date min -- */
	const dateInput = document.querySelector( '#swad_booking_date' );

	if ( dateInput ) {
		// If the page sat open past midnight, the min date is stale. Fix it.
		const today = new Date();
		const iso = [
			today.getFullYear(),
			String( today.getMonth() + 1 ).padStart( 2, '0' ),
			String( today.getDate() ).padStart( 2, '0' ),
		].join( '-' );

		if ( dateInput.min && dateInput.min < iso ) {
			dateInput.min = iso;

			if ( dateInput.value < iso ) {
				dateInput.value = iso;
			}
		}
	}
}() );
