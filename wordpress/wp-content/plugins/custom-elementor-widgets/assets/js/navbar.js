/* EPYC Navbar (cew-navbar) frontend handler.
 * Adds .scrolled past 40px, toggles the mobile drawer via the burger, and closes the
 * drawer on link click. Runs inside the Elementor editor too. A SINGLE shared scroll
 * listener updates every bound navbar (re-querying live nodes), so editor re-renders do
 * not accumulate listeners; detached nodes are dropped. Each element binds once. */
( function ( $ ) {
	'use strict';

	var navs        = [];
	var scrollBound = false;

	function updateAll() {
		var scrolled = window.scrollY > 40;
		for ( var i = navs.length - 1; i >= 0; i-- ) {
			if ( ! navs[ i ].isConnected ) {
				navs.splice( i, 1 ); // editor replaced the node — forget it.
				continue;
			}
			navs[ i ].classList.toggle( 'scrolled', scrolled );
		}
	}

	var handler = function ( $scope ) {
		var scope = $scope[ 0 ] || document;
		var nav   = scope.querySelector( '.cew-navbar' );
		if ( ! nav || nav.dataset.cewBound ) {
			return;
		}
		nav.dataset.cewBound = '1';
		navs.push( nav );
		nav.classList.toggle( 'scrolled', window.scrollY > 40 );

		if ( ! scrollBound ) {
			scrollBound = true;
			window.addEventListener( 'scroll', updateAll, { passive: true } );
		}

		var burger = nav.querySelector( '.cew-navbar__burger' );
		if ( burger ) {
			burger.addEventListener( 'click', function () {
				var open = nav.classList.toggle( 'open' );
				burger.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			} );
		}

		nav.querySelectorAll( '.cew-navbar__links a' ).forEach( function ( a ) {
			a.addEventListener( 'click', function () {
				nav.classList.remove( 'open' );
				if ( burger ) {
					burger.setAttribute( 'aria-expanded', 'false' );
				}
			} );
		} );
	};

	$( window ).on( 'elementor/frontend/init', function () {
		elementorFrontend.hooks.addAction( 'frontend/element_ready/cew-navbar.default', handler );
	} );
}( jQuery ) );
