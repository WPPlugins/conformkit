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
