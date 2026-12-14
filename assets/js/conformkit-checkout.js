/* ACSD - Checkout pe blocuri: muta reamintirea deasupra textului cu termenii.
	Fara script ramane sub checkout, ca inainte. */
( function () {
	'use strict';

	var note = document.querySelector( '.conformkit-checkout' );
	if ( ! note || typeof MutationObserver !== 'function' ) {
		return;
	}

	function place() {
		var terms = document.querySelector( '.wc-block-checkout__terms' );
		if ( ! terms || ! terms.parentNode ) {
			return false;
		}
		if ( note.nextElementSibling !== terms ) {
			terms.parentNode.insertBefore( note, terms );
		}
		note.classList.add( 'conformkit-checkout--terms' );
		return true;
	}

	place();
	// ACSD - React poate reda termenii mai tarziu sau din nou (alta metoda de plata).
	// ACSD - O singura mutare pe cadru, oricate mutatii vin (Tester #1088).
	var pending = false;
	var raf = window.requestAnimationFrame || function ( cb ) {
		return window.setTimeout( cb, 16 );
	};
	var observer = new MutationObserver( function () {
		if ( pending ) {
			return;
		}
		pending = true;
		raf( function () {
			pending = false;
			if ( ! document.body.contains( note ) ) {
				observer.disconnect();
				return;
			}
			place();
		} );
	} );
	observer.observe( document.body, { childList: true, subtree: true } );
} )();
