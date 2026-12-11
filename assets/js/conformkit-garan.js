/* ACSD - Eticheta GARAN intreaga intr-un panou lateral. Fara biblioteci.
	Fara script (sau fara <dialog>) linkul deschide imaginea etichetei. */
( function () {
	'use strict';

	if ( typeof HTMLDialogElement !== 'function' ) {
		return;
	}
	var opener = null;

	document.addEventListener( 'click', function ( e ) {
		var link = e.target && e.target.closest ? e.target.closest( '[data-conformkit-garan]' ) : null;
		if ( link ) {
			var panel = document.getElementById( link.getAttribute( 'data-conformkit-garan' ) );
			if ( ! panel || typeof panel.showModal !== 'function' ) {
				return;
			}
			e.preventDefault();
			var img = panel.querySelector( '[data-conformkit-garan-src]' );
			// ACSD - Imaginea mare se cere abia la prima deschidere.
			if ( img && ! img.getAttribute( 'src' ) ) {
				img.setAttribute( 'src', img.getAttribute( 'data-conformkit-garan-src' ) );
			}
			opener = link;
			panel.showModal();
			return;
		}
		var target = e.target;
		if ( target && target.classList && target.classList.contains( 'conformkit-garan-panel' ) ) {
			target.close(); // ACSD - Clic pe fundal.
		} else if ( target && target.closest && target.closest( '[data-conformkit-garan-close]' ) ) {
			target.closest( 'dialog' ).close();
		}
	} );

	document.addEventListener( 'close', function ( e ) {
		if ( e.target && e.target.classList && e.target.classList.contains( 'conformkit-garan-panel' ) && opener ) {
			opener.focus(); // ACSD - Focusul se intoarce pe banda.
			opener = null;
		}
	}, true );
} )();
