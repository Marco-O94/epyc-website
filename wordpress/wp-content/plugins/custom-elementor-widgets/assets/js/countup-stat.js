/* Count-Up Stat — Elementor frontend handler. Handle: cew-countup-stat (dep: elementor-frontend).
 * Runs on the front end AND in the editor. The hook suffix MUST equal get_name(). */
( function () {
	'use strict';

	var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	// Group digits with the locale separator passed from PHP (data-separator), so the
	// animated value matches the server-rendered value exactly. '' = no grouping.
	function format( value, sepChar ) {
		var s = String( Math.round( value ) );
		return sepChar ? s.replace( /\B(?=(\d{3})+(?!\d))/g, sepChar ) : s;
	}

	function animate( el ) {
		var target   = parseInt( el.getAttribute( 'data-target' ), 10 ) || 0;
		var duration = parseInt( el.getAttribute( 'data-duration' ), 10 ) || 2000;
		var sepChar  = el.getAttribute( 'data-separator' ) || '';

		var start = null;

		function step( timestamp ) {
			if ( null === start ) { start = timestamp; }
			var progress = Math.min( ( timestamp - start ) / duration, 1 );
			// easeOutCubic — fast start, gentle landing.
			var eased = 1 - Math.pow( 1 - progress, 3 );
			el.textContent = format( target * eased, sepChar );
			if ( progress < 1 ) {
				window.requestAnimationFrame( step );
			} else {
				el.textContent = format( target, sepChar ); // exact final value
			}
		}

		window.requestAnimationFrame( step );
	}

	function initCountupStat( $scope ) {
		var el = $scope[0].querySelector( '.cew-countup-stat__value' );
		// No element, or markup without the data-target attribute: leave the server-rendered text as-is.
		if ( ! el || null === el.getAttribute( 'data-target' ) ) { return; }

		var target  = parseInt( el.getAttribute( 'data-target' ), 10 ) || 0;
		var sepChar = el.getAttribute( 'data-separator' ) || '';

		// In the editor, or when the user prefers reduced motion, show the final value
		// immediately instead of animating (and re-animating on every edit).
		var inEditor = window.elementorFrontend && elementorFrontend.isEditMode && elementorFrontend.isEditMode();
		if ( inEditor || reduceMotion || ! ( 'IntersectionObserver' in window ) ) {
			el.textContent = format( target, sepChar );
			return;
		}

		var observer = new IntersectionObserver( function ( entries, obs ) {
			entries.forEach( function ( entry ) {
				if ( entry.isIntersecting ) {
					animate( el );
					obs.unobserve( entry.target ); // count once
				}
			} );
		}, { threshold: 0.4 } );

		observer.observe( el );
	}

	jQuery( window ).on( 'elementor/frontend/init', function () {
		elementorFrontend.hooks.addAction( 'frontend/element_ready/cew-countup-stat.default', initCountupStat );
	} );
} )();
