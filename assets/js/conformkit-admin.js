/* ACSD - Campul de URL apare doar la "pagina proprie". */
( function () {
	'use strict';

	var radios = document.querySelectorAll( '[data-conformkit-target]' );
	var field  = document.getElementById( 'conformkit-custom-url' );
	if ( ! field || ! radios.length ) {
		return;
	}

	function sync() {
		var custom   = document.querySelector( '[data-conformkit-target][value="custom"]' );
		field.hidden = ! ( custom && custom.checked );
	}

	for ( var i = 0, n = radios.length; i < n; i++ ) {
		radios[ i ].addEventListener( 'change', sync );
	}

	sync();
} )();

/* ACSD - Alegerea pictogramei ANPC SAL din Media Library. */
( function () {
	'use strict';

	var choose  = document.getElementById( 'conformkit-anpc-choose' );
	var clear   = document.getElementById( 'conformkit-anpc-clear' );
	var input   = document.getElementById( 'conformkit-anpc-image' );
	var preview = document.getElementById( 'conformkit-anpc-preview' );
	var frame;
	if ( ! choose || ! input || ! window.wp || ! window.wp.media ) {
		return;
	}

	function picked() {
		var item              = frame.state().get( 'selection' ).first().toJSON();
		input.value           = item.id;
		preview.src           = item.url;
		preview.style.display = '';
		clear.hidden          = false;
	}

	function open() {
		if ( ! frame ) {
			frame = window.wp.media(
				{
					title: choose.getAttribute( 'data-title' ),
					library: { type: 'image' },
					multiple: false,
				}
			);
			frame.on( 'select', picked );
		}
		frame.open();
	}

	function reset() {
		input.value           = '';
		preview.style.display = 'none';
		clear.hidden          = true;
	}

	choose.addEventListener( 'click', open );
	clear.addEventListener( 'click', reset );
} )();
