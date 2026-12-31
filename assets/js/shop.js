( function () {
	'use strict';

	/**
	 * Center the active category pill inside the horizontal scroller.
	 */
	function centerActivePill() {
		var pills = document.querySelector( '.pa-shop-pills' );
		if ( ! pills ) {
			return;
		}

		var active = pills.querySelector( '.pa-shop-pill.is-active' );
		if ( ! active ) {
			return;
		}

		var maxScroll = Math.max( 0, pills.scrollWidth - pills.clientWidth );
		if ( maxScroll === 0 ) {
			return;
		}

		var pillsRect = pills.getBoundingClientRect();
		var activeRect = active.getBoundingClientRect();
		var target = pills.scrollLeft + ( activeRect.left - pillsRect.left ) - ( pillsRect.width - activeRect.width ) / 2;

		pills.scrollLeft = Math.max( 0, Math.min( target, maxScroll ) );
	}

	function init() {
		centerActivePill();
		window.requestAnimationFrame( centerActivePill );

		if ( document.fonts && document.fonts.ready ) {
			document.fonts.ready.then( centerActivePill );
		}

		window.addEventListener( 'load', centerActivePill );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
