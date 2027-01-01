/**
 * ParaAtlas order management admin interactions.
 * - Adds data-label attributes so the phone card layout can show field names.
 * - Asks confirmation before destructive workflow actions (cancel/return).
 */
( function () {
	'use strict';

	function addColumnLabels() {
		var table = document.querySelector( '.wc-orders-list-table' );
		if ( ! table ) {
			return;
		}

		var labels = {};
		var headers = table.querySelectorAll( 'thead th' );

		headers.forEach( function ( th ) {
			var match = th.className.match( /column-([a-z0-9_]+)/i );
			if ( ! match ) {
				return;
			}

			var clone = th.cloneNode( true );
			clone.querySelectorAll( '.sorting-indicators, .screen-reader-text' ).forEach( function ( el ) {
				el.remove();
			} );

			var label = clone.textContent.replace( /\s+/g, ' ' ).trim();
			if ( label ) {
				labels[ match[ 1 ] ] = label;
			}
		} );

		table.querySelectorAll( 'tbody tr' ).forEach( function ( row ) {
			row.querySelectorAll( 'td' ).forEach( function ( cell ) {
				var match = cell.className.match( /column-([a-z0-9_]+)/i );
				if ( ! match || ! labels[ match[ 1 ] ] ) {
					return;
				}

				cell.setAttribute( 'data-label', labels[ match[ 1 ] ] );
			} );
		} );
	}

	function bindConfirmations() {
		document.addEventListener( 'click', function ( event ) {
			var link = event.target.closest( '.pa-quick-btn[data-confirm]' );
			if ( ! link ) {
				return;
			}

			if ( ! window.confirm( link.getAttribute( 'data-confirm' ) ) ) {
				event.preventDefault();
				event.stopPropagation();
			}
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			addColumnLabels();
			bindConfirmations();
		} );
	} else {
		addColumnLabels();
		bindConfirmations();
	}
} )();
