/* ACSD - Butonul „Printează formularul”: arată doar modelul la printare. Fără biblioteci. */
( function () {
	'use strict';

	var buttons = document.querySelectorAll( '[data-conformkit-print]' );
	for ( var i = 0, n = buttons.length; i < n; i++ ) {
		buttons[ i ].hidden = false;
	}

	document.addEventListener(
		'click',
		function ( e ) {
			var button = e.target && e.target.closest ? e.target.closest( '[data-conformkit-print]' ) : null;
			if ( ! button ) {
				return;
			}
			var root = document.documentElement;
			root.classList.add( 'conformkit-printing' );
			window.print();
			root.classList.remove( 'conformkit-printing' );
		}
	);
} )();
