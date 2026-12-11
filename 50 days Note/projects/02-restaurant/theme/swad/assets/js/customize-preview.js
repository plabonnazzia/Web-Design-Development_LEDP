/**
 * Customizer live preview for the two hero fields.
 *
 * postMessage transport means the Customizer sends a partial update and this
 * file applies it — no full page reload while the client types.
 *
 * @package Swad
 */
( function ( $ ) {
	'use strict';

	wp.customize( 'swad_hero_title', function ( value ) {
		value.bind( function ( to ) {
			const target = document.querySelector( '.hero__title' );

			if ( target ) {
				target.textContent = to || '';
			}
		} );
	} );

	wp.customize( 'swad_hero_text', function ( value ) {
		value.bind( function ( to ) {
			const target = document.querySelector( '.hero__text' );

			if ( target ) {
				target.textContent = to || '';
			}
		} );
	} );
}( jQuery ) );
