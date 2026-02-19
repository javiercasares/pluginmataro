/* Fishing Log — Admin JS */
/* global fishingLogAdmin */
( function () {
	'use strict';

	var catchIndex = ( window.fishingLogAdmin && window.fishingLogAdmin.catchCount )
		? parseInt( window.fishingLogAdmin.catchCount, 10 )
		: 0;

	var addBtn     = document.getElementById( 'fishing-log-add-catch' );
	var catchBody  = document.getElementById( 'fishing-log-catches-body' );
	var tmpl       = document.getElementById( 'fishing-log-catch-template' );

	/**
	 * Replace all occurrences of __INDEX__ in a string.
	 *
	 * @param {string} str   Source string.
	 * @param {number} index Replacement value.
	 * @return {string}
	 */
	function replaceIndex( str, index ) {
		return str.replace( /__INDEX__/g, String( index ) );
	}

	if ( addBtn && catchBody && tmpl ) {
		addBtn.addEventListener( 'click', function () {
			var clone = tmpl.content.cloneNode( true );

			clone.querySelectorAll( '[name]' ).forEach( function ( el ) {
				el.name = replaceIndex( el.name, catchIndex );
			} );

			clone.querySelectorAll( '[id]' ).forEach( function ( el ) {
				el.id = replaceIndex( el.id, catchIndex );
			} );

			clone.querySelectorAll( '[for]' ).forEach( function ( el ) {
				el.htmlFor = replaceIndex( el.htmlFor, catchIndex );
			} );

			catchBody.appendChild( clone );
			catchIndex++;
		} );

		// Event delegation for remove buttons.
		catchBody.addEventListener( 'click', function ( e ) {
			if ( e.target && e.target.classList.contains( 'fishing-log-remove-catch' ) ) {
				e.target.closest( 'tr' ).remove();
			}
		} );
	}

	// Confirm on delete links.
	document.querySelectorAll( '.fishing-log-confirm-delete' ).forEach( function ( el ) {
		el.addEventListener( 'click', function ( e ) {
			if ( ! window.confirm( el.dataset.confirm || 'Are you sure?' ) ) {
				e.preventDefault();
			}
		} );
	} );
}() );
