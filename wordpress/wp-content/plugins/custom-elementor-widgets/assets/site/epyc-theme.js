/* EPYC scroll-reveal. Adds .in to .epyc-reveal elements as they enter the viewport
   (IntersectionObserver, with a no-JS / no-IO fallback). Enqueued site-wide by the plugin.
   - Respects prefers-reduced-motion (reveals everything immediately, no transition).
   - Bails early when there is nothing to reveal (no observer, no timer).
   - Editor-aware: inside the Elementor editor it reveals immediately and re-reveals nodes
     Elementor injects after load, so .epyc-reveal widgets are never stuck invisible. */
( function () {
	'use strict';

	function reveal( el ) {
		el.classList.add( 'in' );
	}

	function revealWithin( root ) {
		if ( ! root ) {
			return;
		}
		if ( root.classList && root.classList.contains( 'epyc-reveal' ) ) {
			reveal( root );
		}
		if ( root.querySelectorAll ) {
			root.querySelectorAll( '.epyc-reveal' ).forEach( reveal );
		}
	}

	function prefersReducedMotion() {
		return window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	}

	function init() {
		var els = [].slice.call( document.querySelectorAll( '.epyc-reveal' ) );
		if ( ! els.length || prefersReducedMotion() ) {
			els.forEach( reveal ); // reduced-motion: show now, skip the animation entirely.
			return;
		}

		if ( 'IntersectionObserver' in window ) {
			var io = new IntersectionObserver( function ( entries ) {
				entries.forEach( function ( entry ) {
					if ( entry.isIntersecting ) {
						reveal( entry.target );
						io.unobserve( entry.target );
					}
				} );
			}, { threshold: 0.1, rootMargin: '0px 0px -6% 0px' } );

			els.forEach( function ( el ) {
				var rect = el.getBoundingClientRect();
				if ( rect.top < ( window.innerHeight || 0 ) ) {
					reveal( el );
				} else {
					io.observe( el );
				}
			} );
		} else {
			els.forEach( reveal );
		}

		// Safety net: anything still hidden after 4s gets revealed.
		setTimeout( function () {
			document.querySelectorAll( '.epyc-reveal:not(.in)' ).forEach( reveal );
		}, 4000 );
	}

	if ( 'loading' !== document.readyState ) {
		init();
	} else {
		document.addEventListener( 'DOMContentLoaded', init );
	}

	// Elementor editor: the preview re-renders widgets after load, so the run-once observer
	// above would leave freshly-injected .epyc-reveal nodes at opacity:0. Reveal them.
	if ( window.jQuery ) {
		window.jQuery( window ).on( 'elementor/frontend/init', function () {
			if ( window.elementorFrontend && elementorFrontend.isEditMode && elementorFrontend.isEditMode() ) {
				revealWithin( document.body );
				elementorFrontend.hooks.addAction( 'frontend/element_ready/global', function ( $scope ) {
					revealWithin( $scope && $scope[ 0 ] );
				} );
			}
		} );
	}
}() );
