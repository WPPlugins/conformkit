/* ACSD - Popup pentru anuntul de garantie. Fara biblioteci, fara jQuery.
	Linkul ramane link: daca scriptul nu ruleaza, navigheaza ca inainte. */
( function () {
	'use strict';

	var dialog = document.getElementById( 'conformkit-dialog' );
	if ( ! dialog || typeof dialog.showModal !== 'function' ) {
		return; // ACSD - Browser fara <dialog>: ramane navigarea normala.
	}

	var image  = dialog.querySelector( '[data-conformkit-image]' );
	var opener = null;

	function load() {
		// ACSD - Imaginea se cere abia la prima deschidere, nu la incarcarea paginii.
		if ( image && ! image.getAttribute( 'src' ) ) {
			image.setAttribute( 'src', image.getAttribute( 'data-conformkit-image' ) );
		}
	}

	// ACSD - Clicul se prinde pe document: checkout-ul clasic înlocuiește linkul prin AJAX.
	document.addEventListener(
		'click',
		function ( e ) {
			var trigger = e.target && e.target.closest ? e.target.closest( '[data-conformkit-popup]' ) : null;
			if ( ! trigger ) {
				return;
			}
			e.preventDefault();
			opener = trigger;
			load();
			if ( ! dialog.open ) {
				dialog.showModal();
			}
		}
	);

	dialog.addEventListener(
		'close',
		function () {
			// ACSD - Focusul se intoarce de unde a plecat.
			if ( opener && typeof opener.focus === 'function' ) {
				opener.focus();
			}
			opener = null;
		}
	);

	// ACSD - Clic pe fundal inchide.
	dialog.addEventListener(
		'click',
		function ( e ) {
			if ( e.target === dialog ) {
				dialog.close();
			}
		}
	);

	var closer = dialog.querySelector( '[data-conformkit-close]' );
	if ( closer ) {
		closer.addEventListener(
			'click',
			function () {
				dialog.close();
			}
		);
	}
} )();
